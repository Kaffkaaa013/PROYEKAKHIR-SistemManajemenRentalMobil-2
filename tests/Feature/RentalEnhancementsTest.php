<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\CarReport;
use App\Models\DeliveryZone;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function car(string $plate = 'B 1 AA', int $price = 400000, int $fine = 100000, string $name = 'Innova'): Car
    {
        $category = CarCategory::firstOrCreate(['name' => 'MPV'], ['description' => 'Keluarga']);

        return Car::create([
            'category_id' => $category->id, 'name' => $name, 'brand' => 'Toyota',
            'plate_number' => $plate, 'year' => 2024, 'transmission' => 'automatic',
            'seats' => 7, 'price_per_day' => $price, 'denda_per_hari' => $fine,
            'image' => 'cars/avanza.jpg', 'status' => 'available',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(Car $car, array $extra = []): array
    {
        return array_merge([
            'car_id' => $car->id,
            'service_type' => 'self_drive',
            'start_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'pickup_type' => 'office',
            'payment_method' => 'Transfer Bank',
            'terms_accepted' => '1',
            'late_fee_accepted' => '1',
        ], $extra);
    }

    private function ongoingBooking(User $customer, Car $car, array $override = []): Booking
    {
        return Booking::create(array_merge([
            'user_id' => $customer->id, 'car_id' => $car->id,
            'start_date' => now()->subDays(3), 'end_date' => now()->subDays(1),
            'total_days' => 2, 'total_price' => 800000, 'booking_status' => 'ongoing',
            'deposit_amount' => 300000,
        ], $override));
    }

    // ---------- 1. Metode pengambilan & ongkos antar ----------

    public function test_office_pickup_locks_location_to_office_address_and_zero_fee(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        Setting::set('company_address', 'Jl. Kantor Resmi No. 1');

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'pickup_location' => 'Alamat Palsu', 'delivery_fee' => 1,
        ]))->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame('office', $booking->pickup_type);
        $this->assertSame('Jl. Kantor Resmi No. 1', $booking->pickup_location);
        $this->assertEquals(0, (float) $booking->delivery_fee);
        $this->assertSame('none', $booking->delivery_fee_status);
        $this->assertEquals(2 * 400000, (float) $booking->total_price);
    }

    public function test_jabodetabek_delivery_fee_comes_from_zone_not_from_client(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $zone = DeliveryZone::where('name', 'Kota Bekasi')->firstOrFail();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'pickup_type' => 'delivery', 'delivery_area' => 'jabodetabek', 'delivery_zone_id' => $zone->id,
            'delivery_address' => 'Jl. Ahmad Yani 10, Bekasi', 'delivery_fee' => 1, 'total_price' => 1,
        ]))->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertEquals((float) $zone->fee, (float) $booking->delivery_fee);
        $this->assertSame('fixed', $booking->delivery_fee_status);
        $this->assertSame('Kota Bekasi', $booking->delivery_zone);
        $this->assertEquals(2 * 400000 + (float) $zone->fee, (float) $booking->total_price);
        $this->assertNotNull($booking->payment_deadline);
    }

    public function test_delivery_requires_area_zone_and_address(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, ['pickup_type' => 'delivery']))
            ->assertSessionHasErrors(['delivery_area', 'delivery_address']);

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'pickup_type' => 'delivery', 'delivery_area' => 'jabodetabek', 'delivery_address' => 'Jl. A',
        ]))->assertSessionHasErrors(['delivery_zone_id']);

        $this->assertSame(0, Booking::count());
    }

    public function test_outside_jabodetabek_waits_for_admin_fee_then_customer_can_pay(): void
    {
        Storage::fake('public');
        Setting::set('outside_delivery_mode', 'manual');
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $car = $this->car();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'pickup_type' => 'delivery', 'delivery_area' => 'luar_jabodetabek',
            'delivery_address' => 'Jl. Malioboro 1, Yogyakarta',
        ]))->assertSessionHasNoErrors();

        $booking = Booking::with('payment')->firstOrFail();
        $this->assertSame('pending', $booking->delivery_fee_status);
        $this->assertNull($booking->payment_deadline);
        $this->assertEquals(800000, (float) $booking->total_price);
        $this->assertTrue($admin->notifications()->where('data->title', 'Ongkos Antar Perlu Dikonfirmasi')->exists());

        // Customer belum boleh mengunggah bukti bayar
        $this->actingAs($customer)->post(route('customer.payments.store', $booking), [
            'payment_method' => 'Transfer Bank', 'proof_image' => UploadedFile::fake()->image('b.jpg'),
        ])->assertSessionHas('error');
        $this->assertNull($booking->payment->fresh()->proof_image);

        // Verifikasi pembayaran diblokir selama ongkos belum final
        $this->actingAs($admin)->post(route('admin.payments.verify', $booking->payment))->assertSessionHas('error');
        $this->assertSame('pending', $booking->payment->fresh()->payment_status);

        // Staff tidak boleh menetapkan ongkos
        $this->actingAs($staff)->post(route('admin.rentals.delivery-fee', $booking), ['delivery_fee' => 1])->assertForbidden();

        // Admin menetapkan ongkos
        $this->actingAs($admin)->post(route('admin.rentals.delivery-fee', $booking), ['delivery_fee' => 450000])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->delivery_fee_status);
        $this->assertEquals(450000, (float) $booking->delivery_fee);
        $this->assertEquals(800000 + 450000, (float) $booking->total_price);
        $this->assertNotNull($booking->payment_deadline);
        $this->assertEquals((float) $booking->total_price + (float) $booking->deposit_amount, (float) $booking->payment->amount);

        // Sekarang customer boleh membayar; nominal mencakup deposit
        $this->actingAs($customer)->post(route('customer.payments.store', $booking), [
            'payment_method' => 'Transfer Bank', 'proof_image' => UploadedFile::fake()->image('b.jpg'),
        ])->assertSessionHas('success');
        $this->assertEquals((float) $booking->total_price + (float) $booking->deposit_amount, (float) $booking->payment->fresh()->amount);
    }

    public function test_pending_delivery_fee_booking_is_not_auto_cancelled_and_still_blocks_schedule(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $car = $this->car();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'pickup_type' => 'delivery', 'delivery_area' => 'luar_jabodetabek', 'delivery_address' => 'Jl. Luar Kota',
        ]));

        $this->assertSame(0, Booking::expireOverdue());
        $this->assertSame('pending', Booking::firstOrFail()->booking_status);

        $this->actingAs($other)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHasErrors('start_date');
    }

    // ---------- 2. Denda di form ----------

    public function test_late_fee_agreement_is_required_and_rate_snapshot_is_saved(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 2 AA', 400000, 175000);

        $data = $this->payload($car);
        unset($data['late_fee_accepted']);
        $this->actingAs($customer)->post(route('customer.rentals.store'), $data)->assertSessionHasErrors('late_fee_accepted');
        $this->assertSame(0, Booking::count());

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->assertEquals(175000, (float) $booking->denda_per_hari);
        $this->assertNotNull($booking->late_fee_accepted_at);
    }

    public function test_create_form_shows_per_car_late_fee_and_opens_terms_in_modal(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->car('B 3 AA', 400000, 123000);

        $this->actingAs($customer)->get(route('customer.rentals.create'))
            ->assertOk()
            ->assertSee('data-late-fee="123000"', false)
            ->assertSee('name="late_fee_accepted"', false)
            ->assertSee('id="legalModal"', false)
            ->assertSee('data-legal-open="terms"', false)
            ->assertDontSee('target="_blank"', false);
    }

    // ---------- 4. Pengembalian & denda ----------

    public function test_late_fee_is_per_car_per_day_and_computed_on_server(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $cheap = $this->car('B 4 AA', 300000, 50000, 'Brio');
        $pricey = $this->car('B 5 AA', 900000, 400000, 'Alphard');

        $b1 = $this->ongoingBooking($customer, $cheap, ['end_date' => now()->subDays(3)->addHour()]);
        $b2 = $this->ongoingBooking($customer, $pricey, ['end_date' => now()->subDays(3)->addHour()]);

        // late_fee_per_day / late_fee dari klien harus diabaikan
        foreach ([$b1, $b2] as $b) {
            $this->actingAs($staff)->post(route('admin.rentals.return', $b), [
                'actual_return_date' => now()->format('Y-m-d\TH:i'),
                'condition_description' => 'OK', 'late_fee_per_day' => 1, 'late_fee' => 1,
                'odometer_end' => 1200, 'fuel_level_end' => 'full',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(3, $b1->fresh()->carReturn->late_days);
        $this->assertEquals(3 * 50000, (float) $b1->carReturn->late_fee);
        $this->assertEquals(3 * 400000, (float) $b2->fresh()->carReturn->late_fee);
    }

    public function test_agreed_rate_snapshot_is_used_even_if_car_rate_changes_later(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 6 AA', 300000, 100000);
        $booking = $this->ongoingBooking($customer, $car, ['denda_per_hari' => 100000, 'end_date' => now()->subDay()->addHour()]);
        $car->update(['denda_per_hari' => 999000]);

        $this->actingAs($staff)->post(route('admin.rentals.return', $booking), [
            'actual_return_date' => now()->format('Y-m-d\TH:i'), 'condition_description' => 'OK',
            'odometer_end' => 1200, 'fuel_level_end' => 'full',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(100000, (float) $booking->fresh()->carReturn->late_fee);
    }

    public function test_on_time_return_has_no_late_fee_and_damage_fee_requires_note(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 7 AA');
        $booking = $this->ongoingBooking($customer, $car, ['end_date' => now()->addDay()]);

        $this->actingAs($staff)->post(route('admin.rentals.return', $booking), [
            'actual_return_date' => now()->format('Y-m-d\TH:i'), 'condition_description' => 'Lecet',
            'denda_kerusakan' => 300000,
        ])->assertSessionHasErrors('catatan_kerusakan');
        $this->assertSame('ongoing', $booking->fresh()->booking_status);

        $this->actingAs($staff)->post(route('admin.rentals.return', $booking), [
            'actual_return_date' => now()->format('Y-m-d\TH:i'), 'condition_description' => 'Lecet',
            'denda_kerusakan' => 300000, 'catatan_kerusakan' => 'Bumper belakang lecet 20cm.',
            'odometer_end' => 1200, 'fuel_level_end' => 'full',
            'return_photo' => UploadedFile::fake()->image('ret.jpg'),
        ])->assertSessionHasNoErrors();

        $return = $booking->fresh()->carReturn;
        $this->assertEquals(0, (float) $return->late_fee);
        $this->assertEquals(300000, (float) $return->denda_kerusakan);
        $this->assertSame('Bumper belakang lecet 20cm.', $return->catatan_kerusakan);
        $this->assertEquals(300000, (float) $return->total_fine);
    }

    // ---------- 5. Laporan mobil bermasalah ----------

    public function test_customer_report_sets_maintenance_hides_car_and_notifies_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 8 AA', 400000, 100000, 'Zenix Rahasia');
        $booking = $this->ongoingBooking($customer, $car);

        $this->get(route('cars.index'))->assertSee('Zenix Rahasia');

        // Customer hanya bisa melaporkan mobil pada booking miliknya yang sedang/selesai disewa.
        $this->actingAs($customer)->get(route('customer.rentals.report-issue', $booking))->assertOk();
        $this->actingAs($customer)->post(route('customer.rentals.report-issue.store', $booking), [
            'issue_type' => 'mesin', 'description' => 'Mesin overheat saat dipakai.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('maintenance', $car->fresh()->status);
        $this->assertSame(1, CarReport::open()->count());
        $this->assertSame($customer->id, CarReport::firstOrFail()->reported_by);
        $this->assertSame(1, $admin->notifications()->where('data->title', 'Laporan Masalah Mobil dari Customer')->count());

        // Laporan duplikat ditolak selama masih open.
        $this->actingAs($customer)->post(route('customer.rentals.report-issue.store', $booking), [
            'issue_type' => 'lainnya', 'description' => 'Laporan kedua.',
        ])->assertSessionHas('error');
        $this->assertSame(1, CarReport::open()->count());

        // Tidak tampil & tidak bisa disewa di sisi Customer
        $this->get(route('cars.index'))->assertDontSee('Zenix Rahasia');
        $this->get(route('homepage'))->assertDontSee('Zenix Rahasia');
        $this->get(route('cars.show', $car))->assertNotFound();
        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHasErrors('car_id');

        // Admin melihat di dashboard
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Mesin overheat saat dipakai.');

        // Selesai -> mobil tersedia lagi
        $this->actingAs($admin)->post(route('admin.car-reports.resolve', CarReport::firstOrFail()))->assertSessionHasNoErrors();
        $this->assertSame('available', $car->fresh()->status);
        $this->get(route('cars.index'))->assertSee('Zenix Rahasia');
    }

    public function test_staff_can_report_problem_car_and_admin_gets_notified(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $car = $this->car('B 7 BB', 400000, 100000, 'Mobil Dinas');

        $this->actingAs($staff)->get(route('admin.car-reports.create'))->assertOk();
        $this->actingAs($staff)->post(route('admin.car-reports.store'), [
            'car_id' => $car->id, 'issue_type' => 'servis_berkala', 'description' => 'Sudah 10.000 km, perlu servis berkala.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('maintenance', $car->fresh()->status);
        $this->assertSame(1, CarReport::open()->count());
        $this->assertSame($staff->id, CarReport::firstOrFail()->reported_by);
        $this->assertSame(1, $admin->notifications()->where('data->title', 'Laporan Mobil Bermasalah')->count());
    }

    public function test_only_admin_can_list_and_resolve_reports_and_customer_cannot_report_others_booking(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $report = CarReport::create([
            'car_id' => $car->id, 'reported_by' => $customer->id, 'issue_type' => 'lainnya', 'description' => 'Ban bocor', 'status' => 'open',
        ]);
        $otherBooking = $this->ongoingBooking($other, $car);
        $pendingBooking = Booking::create([
            'user_id' => $customer->id, 'car_id' => $car->id,
            'start_date' => now()->addDays(5), 'end_date' => now()->addDays(7),
            'total_days' => 2, 'total_price' => 800000, 'booking_status' => 'pending',
        ]);

        // Admin saja yang bisa daftar & selesaikan laporan; staff & customer tidak bisa.
        $this->actingAs($staff)->get(route('admin.car-reports.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.car-reports.resolve', $report))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.car-reports.index'))->assertForbidden();

        // Customer tidak bisa melaporkan booking orang lain (IDOR).
        $this->actingAs($customer)->get(route('customer.rentals.report-issue', $otherBooking))->assertForbidden();
        $this->actingAs($customer)->post(route('customer.rentals.report-issue.store', $otherBooking), [
            'issue_type' => 'mesin', 'description' => 'Coba lapor booking orang.',
        ])->assertForbidden();

        // Booking pending belum bisa dilaporkan — harus ongoing/completed.
        $this->actingAs($customer)->get(route('customer.rentals.report-issue', $pendingBooking))
            ->assertRedirect(route('customer.rentals.show', $pendingBooking));
    }

    // ---------- 6. Sinkronisasi & soft delete ----------

    public function test_admin_changes_show_up_immediately_for_customers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $car = $this->car('B 9 AA', 400000, 100000, 'Voxy Live');

        $this->get(route('cars.index'))->assertSee('Voxy Live')->assertSee('400.000');
        $this->actingAs($admin)->put(route('admin.cars.update', $car), [
            'category_id' => $car->category_id, 'name' => 'Voxy Live', 'brand' => 'Toyota', 'plate_number' => 'B 9 AA',
            'year' => 2024, 'transmission' => 'automatic', 'seats' => 7, 'price_per_day' => 555000,
            'denda_per_hari' => 120000, 'status' => 'available',
        ])->assertSessionHasNoErrors();
        $this->get(route('cars.index'))->assertSee('555.000')->assertDontSee('400.000');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'payment_deadline_minutes' => 60, 'driver_fee_per_day' => 150000, 'deposit_amount' => 300000,
            'late_fee_per_day' => 100000, 'outside_delivery_mode' => 'manual', 'outside_delivery_fee' => 250000,
            'company_name' => 'RentCar', 'company_address' => 'Jl. Alamat Terbaru 99', 'company_phone' => '0811-0000',
            'company_email' => 'baru@rentcar.test', 'bank_info' => 'BCA 1',
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('homepage'))->assertSee('Jl. Alamat Terbaru 99')->assertSee('baru@rentcar.test');
        $this->get(route('homepage'))->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', $this->get(route('homepage'))->headers->get('Cache-Control'));
    }

    public function test_car_is_soft_deleted_and_history_still_renders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 10 AA', 400000, 100000, 'Terhapus Lembut');
        $booking = Booking::create([
            'user_id' => $customer->id, 'car_id' => $car->id, 'start_date' => now()->subDays(5), 'end_date' => now()->subDays(3),
            'total_days' => 2, 'total_price' => 800000, 'booking_status' => 'completed',
        ]);

        $this->actingAs($admin)->delete(route('admin.cars.destroy', $car))->assertSessionHas('success');
        $this->assertSoftDeleted('cars', ['id' => $car->id]);
        $this->assertSame($car->id, $booking->fresh()->car->id);

        $this->get(route('cars.index'))->assertDontSee('Terhapus Lembut');
        $this->get(route('cars.show', $car->id))->assertNotFound();
        $this->actingAs($customer)->get(route('customer.rentals.show', $booking))->assertOk()->assertSee('Terhapus Lembut');
        $this->actingAs($admin)->get(route('admin.rentals.show', $booking))->assertOk();
        $this->actingAs($admin)->get(route('admin.rentals.index', ['search' => 'Terhapus']))->assertOk();
    }

    public function test_car_with_active_booking_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        Booking::create([
            'user_id' => $customer->id, 'car_id' => $car->id, 'start_date' => now()->addDay(), 'end_date' => now()->addDays(2),
            'total_days' => 1, 'total_price' => 400000, 'booking_status' => 'confirmed',
        ]);

        $this->actingAs($admin)->delete(route('admin.cars.destroy', $car))->assertSessionHas('error');
        $this->assertNotSoftDeleted('cars', ['id' => $car->id]);
    }

    // ---------- 7. Keamanan & validasi ----------

    public function test_staff_cannot_change_master_prices_settings_or_delete_data(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $booking = Booking::create([
            'user_id' => $customer->id, 'car_id' => $car->id, 'start_date' => now()->addDay(), 'end_date' => now()->addDays(2),
            'total_days' => 1, 'total_price' => 400000, 'booking_status' => 'pending',
        ]);

        $this->actingAs($staff)->put(route('admin.cars.update', $car), ['price_per_day' => 1])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.cars.store'), [])->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.cars.destroy', $car))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.categories.destroy', $car->category_id))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.settings.update'), ['driver_fee_per_day' => 1])->assertForbidden();
        $this->actingAs($staff)->patch(route('admin.bookings.status', $booking), ['booking_status' => 'confirmed'])->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.users.destroy', $customer))->assertForbidden();

        $this->assertEquals(400000, (float) $car->fresh()->price_per_day);
        $this->assertSame('pending', $booking->fresh()->booking_status);
    }

    public function test_admin_status_update_cannot_skip_return_or_confirm_unpaid_delivery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $ongoing = $this->ongoingBooking($customer, $car);
        $awaiting = Booking::create([
            'user_id' => $customer->id, 'car_id' => $car->id, 'start_date' => now()->addDays(10), 'end_date' => now()->addDays(11),
            'total_days' => 1, 'total_price' => 400000, 'booking_status' => 'pending', 'delivery_fee_status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.bookings.status', $ongoing), ['booking_status' => 'completed'])->assertSessionHasErrors('booking_status');
        $this->actingAs($admin)->patch(route('admin.bookings.status', $awaiting), ['booking_status' => 'confirmed'])->assertSessionHas('error');
        $this->assertSame('ongoing', $ongoing->fresh()->booking_status);
        $this->assertSame('pending', $awaiting->fresh()->booking_status);
    }

    public function test_return_date_before_start_and_end_before_start_are_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $booking = $this->ongoingBooking($customer, $car);

        $this->actingAs($staff)->post(route('admin.rentals.return', $booking), [
            'actual_return_date' => now()->subDays(10)->format('Y-m-d\TH:i'), 'condition_description' => 'OK',
        ])->assertSessionHasErrors('actual_return_date');
        $this->assertSame('ongoing', $booking->fresh()->booking_status);

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'start_date' => now()->addDays(3)->format('Y-m-d\TH:i'), 'end_date' => now()->addDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('end_date');
        $this->assertSame(1, Booking::count());
    }

    public function test_double_booking_is_blocked_for_customer_and_admin_but_adjacent_slots_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $c1 = User::factory()->create(['role' => 'customer']);
        $c2 = User::factory()->create(['role' => 'customer']);
        $car = $this->car();

        $this->actingAs($c1)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());

        $this->actingAs($c2)->post(route('customer.rentals.store'), $this->payload($car, [
            'start_date' => now()->addDays(2)->format('Y-m-d\TH:i'), 'end_date' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('start_date');

        $this->actingAs($admin)->post(route('admin.rentals.store'), [
            'user_id' => $c2->id, 'car_id' => $car->id, 'borrower_name' => 'X', 'borrower_phone' => '081',
            'start_date' => now()->addDays(2)->format('Y-m-d\TH:i'), 'end_date' => now()->addDays(4)->format('Y-m-d\TH:i'),
            'payment_method' => 'Tunai', 'payment_status' => 'pending',
        ])->assertSessionHasErrors('start_date');
        $this->assertSame(1, Booking::count());

        // Mulai tepat saat booking pertama berakhir -> boleh
        $this->actingAs($c2)->post(route('customer.rentals.store'), $this->payload($car, [
            'start_date' => now()->addDays(3)->format('Y-m-d\TH:i'), 'end_date' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_totals_are_recalculated_on_server_ignoring_tampered_fields(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car('B 11 AA', 400000, 100000);

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'total_price' => 1, 'total_days' => 99, 'driver_fee' => 0, 'delivery_fee' => 0,
            'denda_per_hari' => 1, 'price_per_day' => 1, 'deposit_amount' => 0,
        ]))->assertSessionHasNoErrors();

        $booking = Booking::with('payment')->firstOrFail();
        $this->assertSame(2, $booking->total_days);
        $this->assertEquals(800000, (float) $booking->total_price);
        $this->assertEquals(100000, (float) $booking->denda_per_hari);
        // Tidak ada uang jaminan secara default.
        $this->assertEquals(0, (float) $booking->deposit_amount);
        $this->assertEquals(800000, (float) $booking->payment->amount);
    }
}

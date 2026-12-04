<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\CarReturn;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessRulesAuditTest extends TestCase
{
    use RefreshDatabase;

    private function car(string $plate = 'B 1 AA'): Car
    {
        $category = CarCategory::firstOrCreate(['name' => 'MPV'], ['description' => 'Keluarga']);

        return Car::create([
            'category_id' => $category->id, 'name' => 'Avanza', 'brand' => 'Toyota', 'plate_number' => $plate,
            'year' => 2024, 'transmission' => 'automatic', 'seats' => 7, 'price_per_day' => 400000,
            'denda_per_hari' => 100000, 'image' => 'cars/avanza.jpg', 'status' => 'available',
        ]);
    }

    private function booking(User $user, Car $car, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'user_id' => $user->id, 'car_id' => $car->id,
            'start_date' => now()->addDays(2), 'end_date' => now()->addDays(4),
            'total_days' => 2, 'total_price' => 800000, 'booking_status' => 'confirmed',
        ], $extra));
    }

    private function payload(Car $car, array $extra = []): array
    {
        return array_merge([
            'car_id' => $car->id, 'service_type' => 'self_drive',
            'start_date' => now()->addDay()->format('Y-m-d\TH:i'), 'end_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'pickup_type' => 'office', 'payment_method' => 'Transfer Bank',
            'terms_accepted' => '1', 'late_fee_accepted' => '1',
        ], $extra);
    }

    public function test_cash_booking_shows_no_transfer_form_and_cannot_upload_proof(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $car = $this->car();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, ['payment_method' => 'Tunai']))
            ->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->actingAs($customer)->get(route('customer.rentals.show', $booking))
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Admin (Bayar Tunai saat Pengambilan Unit)')
            ->assertDontSee('Upload Bukti Transfer');

        $this->actingAs($customer)->post(route('customer.payments.store', $booking), [
            'payment_method' => 'Transfer Bank', 'proof_image' => UploadedFile::fake()->image('b.jpg'),
        ])->assertSessionHas('error');
        $this->assertNull($booking->payment->fresh()->proof_image);
    }

    public function test_transfer_with_proof_hides_upload_form(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $car = $this->car();

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car, [
            'proof_image' => UploadedFile::fake()->image('b.jpg'),
        ]))->assertSessionHasNoErrors();

        $this->actingAs($customer)->get(route('customer.rentals.show', Booking::firstOrFail()))
            ->assertSee('Menunggu Verifikasi Pembayaran oleh Admin')
            ->assertDontSee('Upload Bukti Transfer');
    }

    public function test_cash_flow_confirm_keeps_unpaid_and_handover_marks_verified_and_ongoing(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $car = $this->car();

        $booking = $this->booking($customer, $car, ['booking_status' => 'pending', 'start_date' => now()->addHour(), 'end_date' => now()->addDays(2)]);
        $payment = Payment::create(['booking_id' => $booking->id, 'payment_method' => 'Tunai', 'amount' => 800000, 'payment_status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.payments.verify', $payment))->assertSessionHas('success');
        $this->assertSame('confirmed', $booking->fresh()->booking_status);
        $this->assertSame('pending', $payment->fresh()->payment_status);

        $this->actingAs($admin)->post(route('admin.rentals.handover', $booking), [
            'odometer_start' => 10, 'fuel_level_start' => 'full', 'handover_photo' => UploadedFile::fake()->image('h.jpg'),
        ])->assertSessionHas('success');

        $this->assertSame('ongoing', $booking->fresh()->booking_status);
        $this->assertSame('verified', $payment->fresh()->payment_status);
    }

    public function test_customer_can_open_final_invoice_after_completed(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $booking = $this->booking($customer, $car, ['booking_status' => 'completed']);
        Payment::create(['booking_id' => $booking->id, 'payment_method' => 'Tunai', 'amount' => 800000, 'payment_status' => 'verified']);
        CarReturn::create(['booking_id' => $booking->id, 'late_days' => 1, 'late_fee' => 100000, 'total_fine' => 100000, 'fine_status' => 'unpaid', 'return_status' => 'completed']);

        $this->actingAs($customer)->get(route('customer.rentals.invoice', $booking))
            ->assertOk()->assertSee($booking->fresh()->invoice_number)->assertSee('Denda Keterlambatan');
    }

    public function test_cannot_mark_car_problem_when_ongoing_or_upcoming_booking_exists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        // Customer punya booking completed (boleh lapor), tapi ada booking confirmed mendatang di mobil yang sama.
        $reporterBooking = $this->booking($customer, $car, [
            'booking_status' => 'completed',
            'start_date' => now()->subDays(5), 'end_date' => now()->subDays(3),
        ]);
        $this->booking($other, $car, ['booking_status' => 'confirmed']);

        $this->actingAs($customer)->post(route('customer.rentals.report-issue.store', $reporterBooking), [
            'issue_type' => 'mesin', 'description' => 'Mesin overheat.',
        ])->assertSessionHas('error')->assertSessionHas('blocking_bookings');
        $this->assertSame('available', $car->fresh()->status);

        $this->actingAs($admin)->put(route('admin.cars.update', $car), [
            'category_id' => $car->category_id, 'name' => 'Avanza', 'brand' => 'Toyota', 'plate_number' => $car->plate_number,
            'year' => 2024, 'transmission' => 'automatic', 'seats' => 7, 'price_per_day' => 400000,
            'denda_per_hari' => 100000, 'status' => 'maintenance',
        ])->assertSessionHas('error');
        $this->assertSame('available', $car->fresh()->status);
    }

    public function test_with_driver_requires_available_driver_without_schedule_clash(): void
    {
        $c1 = User::factory()->create(['role' => 'customer', 'phone' => '0811']);
        $c2 = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $car1 = $this->car('B 1 AA');
        $car2 = $this->car('B 2 AA');

        // Tanpa data sopir -> ditolak
        $this->actingAs($c1)->post(route('customer.rentals.store'), $this->payload($car1, ['service_type' => 'with_driver']))
            ->assertSessionHasErrors('service_type');

        Driver::create(['name' => 'Budi', 'phone' => '0811', 'license_number' => 'SIM-1', 'status' => 'available']);

        $this->actingAs($c1)->post(route('customer.rentals.store'), $this->payload($car1, ['service_type' => 'with_driver']))
            ->assertSessionHasNoErrors();
        $this->assertNotNull(Booking::firstOrFail()->driver_id);

        // Sopir satu-satunya bentrok pada mobil lain di rentang yang sama -> ditolak
        $this->actingAs($c2)->post(route('customer.rentals.store'), $this->payload($car2, ['service_type' => 'with_driver']))
            ->assertSessionHasErrors('service_type');
    }

    public function test_overdue_booking_keeps_car_locked_and_dashboard_shows_conflict(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $a = User::factory()->create(['role' => 'customer']);
        $b = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $spare = $this->car('B 9 ZZ');

        $this->booking($a, $car, ['booking_status' => 'ongoing', 'start_date' => now()->subDays(3), 'end_date' => now()->subHours(5)]);
        $next = $this->booking($b, $car, ['booking_status' => 'confirmed', 'start_date' => now()->addHours(3), 'end_date' => now()->addDays(2)]);

        $this->assertTrue(Booking::hasDateConflict($car->id, now()->addHours(1), now()->addHours(2)));
        $this->assertCount(1, Booking::overdueConflicts());

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Konflik Jadwal');

        $this->assertTrue($next->replacementCars()->contains('id', $spare->id));
        $this->actingAs($admin)->post(route('admin.rentals.reassign-car', $next), ['car_id' => $spare->id])->assertSessionHas('success');
        $this->assertSame($spare->id, $next->fresh()->car_id);
    }

    public function test_fine_over_limit_blocks_new_booking_and_small_fine_only_warns(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $car = $this->car();
        $old = $this->booking($customer, $car, ['booking_status' => 'completed', 'start_date' => now()->subDays(9), 'end_date' => now()->subDays(8)]);
        $return = CarReturn::create(['booking_id' => $old->id, 'total_fine' => 600000, 'fine_amount_due' => 600000, 'fine_status' => 'unpaid', 'return_status' => 'completed']);

        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHas('error');
        $this->assertSame(1, Booking::count());

        $return->update(['total_fine' => 200000, 'fine_amount_due' => 200000]);
        $this->actingAs($customer)->post(route('customer.rentals.store'), $this->payload($car))->assertSessionHas('warning');
        $this->assertSame(2, Booking::count());
    }

    public function test_return_date_in_future_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->car();
        $booking = $this->booking($customer, $car, ['booking_status' => 'ongoing', 'start_date' => now()->subDays(2), 'end_date' => now()->subDay(), 'odometer_start' => 10]);

        $this->actingAs($admin)->post(route('admin.rentals.return', $booking), [
            'actual_return_date' => now()->addDays(180)->format('Y-m-d H:i:s'), 'condition_description' => 'ok',
            'odometer_end' => 20, 'fuel_level_end' => 'full',
        ])->assertSessionHasErrors('actual_return_date');
    }

    public function test_report_has_no_deposit_and_print_page_works(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()
            ->assertDontSee('Deposit Dipegang')->assertSee('Cetak / Unduh PDF');
        $this->actingAs($admin)->get(route('admin.reports.print'))->assertOk()->assertSee('Laporan Transaksi');
    }
}

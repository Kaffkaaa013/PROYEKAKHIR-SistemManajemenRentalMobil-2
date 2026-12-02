<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createCar(): Car
    {
        $category = CarCategory::create(['name' => 'MPV', 'slug' => 'mpv-' . uniqid()]);

        return Car::create([
            'category_id' => $category->id,
            'name' => 'Avanza',
            'brand' => 'Toyota',
            'plate_number' => 'B ' . rand(1000, 9999) . ' XY',
            'year' => 2023,
            'transmission' => 'automatic',
            'seats' => 7,
            'price_per_day' => 400000,
            'denda_per_hari' => 100000,
            'status' => 'available',
        ]);
    }

    public function test_blacklisted_customer_cannot_create_booking(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_blacklisted' => true,
            'blacklist_reason' => 'Merusak unit',
        ]);
        $car = $this->createCar();

        $this->actingAs($customer)
            ->post(route('customer.rentals.store'), [
                'car_id' => $car->id,
                'start_date' => now()->addDay()->format('Y-m-d H:i'),
                'end_date' => now()->addDays(2)->format('Y-m-d H:i'),
                'service_type' => 'self_drive',
                'pickup_type' => 'office',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Akun Anda dibatasi karena pelanggaran ketentuan. Hubungi admin.');
    }

    public function test_admin_can_toggle_customer_blacklist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer', 'is_blacklisted' => false]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-blacklist', $customer), [
                'blacklist_reason' => 'Telat berulang',
            ])
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->is_blacklisted);
        $this->assertDatabaseHas('admin_activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.blacklisted',
            'subject_id' => $customer->id,
        ]);
    }

    public function test_activity_log_recorded_when_payment_verified(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->createCar();

        $booking = Booking::create([
            'user_id' => $customer->id,
            'car_id' => $car->id,
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(3),
            'total_days' => 2,
            'total_price' => 800000,
            'deposit_amount' => 300000,
            'deposit_status' => 'unpaid',
            'booking_status' => 'pending',
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'payment_method' => 'Transfer Bank',
            'amount' => 1100000,
            'proof_image' => UploadedFile::fake()->image('proof.jpg')->store('payments', 'public'),
            'payment_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.verify', $payment))
            ->assertRedirect();

        $this->assertDatabaseHas('admin_activity_logs', [
            'user_id' => $admin->id,
            'action' => 'payment.verified',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_admin_can_reschedule_confirmed_booking_and_verified_total_change_is_rejected(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->createCar();

        $booking = Booking::create([
            'user_id' => $customer->id,
            'car_id' => $car->id,
            'start_date' => now()->addDays(2),
            'end_date' => now()->addDays(4),
            'total_days' => 2,
            'total_price' => 800000,
            'deposit_amount' => 300000,
            'deposit_status' => 'unpaid',
            'booking_status' => 'confirmed',
        ]);

        $newStart = now()->addDays(5)->format('Y-m-d H:i');
        $newEnd = now()->addDays(8)->format('Y-m-d H:i');

        $this->actingAs($admin)
            ->post(route('admin.rentals.reschedule', $booking), [
                'start_date' => $newStart,
                'end_date' => $newEnd,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(3, $booking->fresh()->total_days);
        $this->assertEquals(1200000, (float) $booking->fresh()->total_price);
        Notification::assertSentTo($customer, BookingStatusNotification::class);

        // Verified payment + total berubah -> ditolak
        Payment::create([
            'booking_id' => $booking->id,
            'payment_method' => 'Transfer Bank',
            'amount' => 1500000,
            'payment_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.rentals.reschedule', $booking), [
                'start_date' => now()->addDays(10)->format('Y-m-d H:i'),
                'end_date' => now()->addDays(14)->format('Y-m-d H:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_new_booking_generates_invoice_number(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = $this->createCar();

        $booking = Booking::create([
            'user_id' => $customer->id,
            'car_id' => $car->id,
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'total_days' => 1,
            'total_price' => 400000,
            'booking_status' => 'pending',
        ]);

        $this->assertMatchesRegularExpression('/^INV-\d{6}-\d{5}$/', $booking->fresh()->invoice_number);
    }
}

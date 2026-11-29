<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_routes_render_cleanly(): void
    {
        $this->seed();

        $car = Car::first();

        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
        if ($car) {
            $this->get(route('cars.show', $car))->assertStatus(200);
        }
    }

    public function test_admin_routes_render_cleanly(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $car = Car::first();
        $booking = Booking::first();
        $user = User::where('role', 'customer')->first();

        $this->actingAs($admin);

        $routes = [
            route('admin.dashboard'),
            route('admin.cars.index'),
            route('admin.cars.create'),
            route('admin.categories.index'),
            route('admin.rentals.index'),
            route('admin.rentals.create'),
            route('admin.payments.index'),
            route('admin.fines.index'),
            route('admin.reports.index'),
            route('admin.reports.print'),
            route('admin.settings.edit'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('profile.edit'),
        ];

        if ($car) {
            $routes[] = route('admin.cars.edit', $car);
        }
        if ($booking) {
            $routes[] = route('admin.rentals.show', $booking);
        }
        if ($user) {
            $routes[] = route('admin.users.edit', $user);
        }

        foreach ($routes as $url) {
            $response = $this->get($url);
            $this->assertEquals(200, $response->status(), "Failed GET {$url} with status {$response->status()}");
        }
    }

    public function test_customer_routes_render_cleanly(): void
    {
        $this->seed();

        $customer = User::where('role', 'customer')->first();
        $booking = Booking::where('user_id', $customer->id)->first() ?? Booking::first();

        $this->actingAs($customer);

        $routes = [
            route('customer.dashboard'),
            route('customer.rentals.index'),
            route('customer.rentals.create'),
            route('customer.payments.index'),
            route('customer.fines.index'),
            route('customer.returns.index'),
            route('profile.edit'),
        ];

        if ($booking && $booking->user_id === $customer->id) {
            $routes[] = route('customer.rentals.show', $booking);
        }

        foreach ($routes as $url) {
            $response = $this->get($url);
            $this->assertEquals(200, $response->status(), "Failed GET {$url} with status {$response->status()}");
        }
    }

    public function test_staff_routes_render_cleanly(): void
    {
        $this->seed();

        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::factory()->create(['role' => 'staff']);
        }

        $this->actingAs($staff);

        $this->get(route('staff.dashboard'))->assertStatus(200);
        $this->get(route('profile.edit'))->assertStatus(200);
    }
}

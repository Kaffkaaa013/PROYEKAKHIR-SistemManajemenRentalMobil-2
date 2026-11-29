<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(): View
    {
        $drivers = Driver::withCount('activeBookings')->latest()->paginate(12);

        return view('admin.drivers.index', compact('drivers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'license_number' => ['required', 'string', 'max:50', 'unique:drivers,license_number'],
            'status' => ['required', 'in:available,on_duty,inactive'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Driver::create($validated);

        return back()->with('success', 'Data driver berhasil ditambahkan.');
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'license_number' => ['required', 'string', 'max:50', 'unique:drivers,license_number,' . $driver->id],
            'status' => ['required', 'in:available,on_duty,inactive'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $driver->update($validated);

        return back()->with('success', 'Data driver berhasil diperbarui.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        if ($driver->activeBookings()->exists()) {
            return back()->with('error', 'Driver sedang bertugas pada booking aktif dan tidak dapat dihapus.');
        }

        $driver->delete();

        return back()->with('success', 'Data driver berhasil dihapus.');
    }
}

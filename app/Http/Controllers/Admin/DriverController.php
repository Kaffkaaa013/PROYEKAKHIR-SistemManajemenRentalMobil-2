<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $drivers = Driver::with(['activeBookings' => function ($query) {
                $query->with(['car', 'user'])->orderBy('start_date');
            }])
            ->withCount('activeBookings')
            ->when(in_array($status, ['available', 'on_duty', 'inactive'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';

                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(license_number) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$term]);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.drivers.index', compact('drivers', 'status', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        // ini validasi: input form tambah data driver baru
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'license_number' => ['required', 'string', 'max:50', 'unique:drivers,license_number'],
            'status' => ['required', 'in:available,on_duty,inactive'],
            'notes' => ['nullable', 'string', 'max:500'],
            'joined_at' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
        ]);

        Driver::create($validated);

        return back()->with('success', 'Data driver berhasil ditambahkan.');
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        // ini validasi: input form edit data driver
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'license_number' => ['required', 'string', 'max:50', 'unique:drivers,license_number,' . $driver->id],
            'status' => ['required', 'in:available,on_duty,inactive'],
            'notes' => ['nullable', 'string', 'max:500'],
            'joined_at' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
        ]);

        $driver->update($validated);

        return back()->with('success', 'Data driver berhasil diperbarui.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        // ini validasi: larang menghapus driver jika sudah memiliki riwayat booking
        if ($driver->bookings()->exists()) {
            return back()->with('error', 'Driver memiliki riwayat booking dan tidak dapat dihapus. Gunakan status Inactive untuk driver yang berhenti.');
        }

        $driver->delete();

        return back()->with('success', 'Data driver berhasil dihapus.');
    }

    /**
     * Toggle driver status between available and inactive.
     */
    public function toggleStatus(Driver $driver): RedirectResponse
    {
        // ini validasi: larang menonaktifkan driver yang sedang bertugas (on_duty)
        if ($driver->status === 'on_duty') {
            return back()->with('error', 'Driver sedang bertugas dan tidak dapat dinonaktifkan.');
        }

        $newStatus = $driver->status === 'inactive' ? 'available' : 'inactive';
        $driver->update([
            'status' => $newStatus,
            'resigned_at' => $newStatus === 'inactive' ? now() : null,
        ]);

        $label = $newStatus === 'inactive' ? 'dinonaktifkan' : 'diaktifkan kembali';

        return back()->with('success', "Status driver {$driver->name} berhasil {$label}.");
    }
}
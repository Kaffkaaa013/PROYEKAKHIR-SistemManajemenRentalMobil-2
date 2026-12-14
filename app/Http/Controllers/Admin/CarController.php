<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\CarImage;
use App\Models\CarReport;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarController extends Controller
{
    /**
     * Tampilkan daftar semua mobil untuk admin.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $cars = Car::with('category')
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(brand) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(plate_number) LIKE ?', [$term])
                        ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$term]));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.cars.index', compact('cars', 'search'));
    }

    /**
     * Tampilkan form tambah mobil baru.
     */
    public function create(): View
    {
        $categories = CarCategory::orderBy('name')->get();

        return view('admin.cars.create', compact('categories'));
    }

    /**
     * Simpan data mobil baru beserta foto utama dan galeri opsional.
     */
    public function store(Request $request): RedirectResponse
    {
        // ini validasi: input form tambah data mobil baru
        $validated = $request->validate([
            'category_id' => ['required', 'exists:car_categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:100'],
            'plate_number' => ['required', 'string', 'max:20', 'unique:cars,plate_number'],
            'year' => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'transmission' => ['required', 'in:manual,automatic'],
            'seats' => ['required', 'integer', 'min:2', 'max:20'],
            'price_per_day' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'denda_per_hari' => ['required', 'numeric', 'min:0', 'max:5000000'],
            'status' => ['required', 'in:available,unavailable,maintenance'],
            'description' => ['nullable', 'string', 'max:1000'],
            'stnk_number' => ['nullable', 'string', 'max:50'],
            'stnk_expiry' => ['nullable', 'date'],
            'tax_due_date' => ['nullable', 'date'],
            'insurance_expiry' => ['nullable', 'date'],
            'next_service_date' => ['nullable', 'date'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $validated['image'] = PublicStorageService::store($request->file('image'), 'cars');

        $car = Car::create($validated);

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                $path = PublicStorageService::store($file, 'cars/gallery');
                CarImage::create([
                    'car_id' => $car->id,
                    'image_path' => $path,
                ]);
            }
        }

        \App\Models\AdminActivityLog::log('car.created', $car, "Mobil {$car->brand} {$car->name} ({$car->plate_number}) ditambahkan.");

        return redirect()->route('admin.cars.index')->with('success', 'Data mobil berhasil ditambahkan.');
    }

    /**
     * Tampilkan form edit data mobil.
     */
    public function edit(Car $car): View
    {
        $car->load('images');
        $categories = CarCategory::orderBy('name')->get();

        return view('admin.cars.edit', compact('car', 'categories'));
    }

    /**
     * Perbarui data mobil.
     */
    public function update(Request $request, Car $car): RedirectResponse
    {
        // ini validasi: input form edit data mobil
        $validated = $request->validate([
            'category_id' => ['required', 'exists:car_categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:100'],
            'plate_number' => ['required', 'string', 'max:20', 'unique:cars,plate_number,' . $car->id],
            'year' => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'transmission' => ['required', 'in:manual,automatic'],
            'seats' => ['required', 'integer', 'min:2', 'max:20'],
            'price_per_day' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'denda_per_hari' => ['required', 'numeric', 'min:0', 'max:5000000'],
            'status' => ['required', 'in:available,unavailable,maintenance'],
            'description' => ['nullable', 'string', 'max:1000'],
            'stnk_number' => ['nullable', 'string', 'max:50'],
            'stnk_expiry' => ['nullable', 'date'],
            'tax_due_date' => ['nullable', 'date'],
            'insurance_expiry' => ['nullable', 'date'],
            'next_service_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // ini validasi: proteksi agar unit tidak ditandai maintenance/unavailable saat masih ada pesanan aktif
        if (in_array($validated['status'], Car::PROBLEM_STATUSES, true) && ! in_array($car->status, Car::PROBLEM_STATUSES, true)) {
            if ($rejection = $car->problemStatusRejection()) {
                return back()
                    ->withInput()
                    ->with('error', $rejection['message'])
                    ->with('blocking_bookings', $rejection['bookings']);
            }
        }

        if ($request->hasFile('image')) {
            PublicStorageService::delete($car->image);
            $validated['image'] = PublicStorageService::store($request->file('image'), 'cars');
        } else {
            unset($validated['image']);
        }

        $car->update($validated);

        // Jika status mobil diubah menjadi available, tutup otomatis laporan maintenance yang masih terbuka.
        if ($car->wasChanged('status') && $car->status === 'available') {
            CarReport::where('car_id', $car->id)
                ->where('status', 'open')
                ->update([
                    'status' => 'resolved',
                    'resolved_by' => $request->user()->id,
                    'resolved_at' => now(),
                    'resolution_note' => 'Status mobil diubah menjadi Available oleh Admin.',
                ]);
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                $path = PublicStorageService::store($file, 'cars/gallery');
                CarImage::create([
                    'car_id' => $car->id,
                    'image_path' => $path,
                ]);
            }
        }

        \App\Models\AdminActivityLog::log('car.updated', $car, "Mobil {$car->brand} {$car->name} ({$car->plate_number}) diperbarui.");

        return redirect()->route('admin.cars.index')->with('success', 'Data mobil berhasil diperbarui.');
    }

    /**
     * Hapus data mobil jika belum memiliki riwayat booking.
     */
    public function destroy(Car $car): RedirectResponse
    {
        // ini validasi: pastikan mobil tidak sedang memiliki jadwal booking aktif sebelum dihapus
        if ($car->bookings()->activeSchedule()->exists()) {
            return back()->with('error', 'Mobil tidak dapat dihapus karena masih memiliki booking aktif (pending/confirmed/ongoing).');
        }

        // Soft delete: riwayat transaksi lama tetap utuh; foto tidak dihapus agar invoice lama tetap menampilkan mobil.
        $car->delete();

        \App\Models\AdminActivityLog::log('car.deleted', $car, "Mobil {$car->brand} {$car->name} ({$car->plate_number}) dihapus.");

        return redirect()->route('admin.cars.index')->with('success', 'Mobil dihapus dari katalog. Riwayat transaksinya tetap tersimpan.');
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarReturn;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\PublicStorageService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentalController extends Controller
{
    /**
     * Tampilkan seluruh daftar booking/rental.
     */
    public function index(Request $request): View
    {
        Booking::expireOverdue();

        $status = $request->query('status');
        $search = $request->query('search');
        $date = $request->query('date');

        $bookings = Booking::with(['user', 'car', 'payment', 'carReturn', 'driver'])
            ->when($status, fn ($q) => $q->where('booking_status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('borrower_name', 'like', "%{$search}%")
                        ->orWhere('borrower_phone', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('car', fn ($c) => $c->where('brand', 'like', "%{$search}%")->orWhere('model', 'like', "%{$search}%"));
                });
            })
            ->when($date, fn ($q) => $q->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.rentals.index', compact('bookings', 'status', 'search', 'date'));
    }

    /**
     * Tampilkan form tambah booking oleh admin.
     */
    public function create(Request $request): View
    {
        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $cars = Car::where('status', 'available')->orderBy('brand')->orderBy('name')->get();
        $selectedCarId = $request->integer('car_id') ?: null;

        $driverFeePerDay = (float) Setting::get('driver_fee_per_day');

        return view('admin.rentals.create', compact('customers', 'cars', 'selectedCarId', 'driverFeePerDay'));
    }

    /**
     * Simpan booking baru oleh admin/petugas.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'car_id' => ['required', 'exists:cars,id'],
            'borrower_name' => ['required', 'string', 'max:100'],
            'borrower_phone' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'with_driver' => ['nullable', 'boolean'],
            'payment_method' => ['required', 'in:Transfer Bank,E-Wallet,Tunai'],
            'payment_status' => ['required', 'in:pending,verified'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'borrower_name.required' => 'Nama peminjam wajib diisi.',
            'borrower_phone.required' => 'Nomor kontak peminjam wajib diisi.',
            'end_date.after' => 'Waktu kembali harus setelah waktu pinjam.',
        ]);

        $car = Car::findOrFail($validated['car_id']);

        if ($car->status !== 'available') {
            return back()->withInput()->withErrors(['car_id' => 'Mobil sedang tidak tersedia.']);
        }

        if (Booking::hasDateConflict($car->id, $validated['start_date'], $validated['end_date'])) {
            return back()->withInput()->withErrors(['start_date' => 'Jadwal mobil bertabrakan dengan booking lain.']);
        }

        $withDriver = $request->boolean('with_driver');
        $pricing = Booking::calculatePricing($car, $validated['start_date'], $validated['end_date'], $withDriver);
        $isVerified = $validated['payment_status'] === 'verified';
        $depositAmount = (float) Setting::get('deposit_amount');

        $booking = DB::transaction(function () use ($validated, $car, $pricing, $withDriver, $isVerified, $depositAmount): Booking {
            $booking = Booking::create([
                'user_id' => $validated['user_id'],
                'car_id' => $car->id,
                'borrower_name' => $validated['borrower_name'],
                'borrower_phone' => $validated['borrower_phone'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'total_days' => $pricing['days'],
                'with_driver' => $withDriver,
                'pickup_type' => 'office',
                'pickup_location' => 'Kantor Pusat',
                'driver_fee' => $pricing['driver_fee'],
                'delivery_fee' => 0,
                'total_price' => $pricing['total'],
                'deposit_amount' => $depositAmount,
                'deposit_status' => $isVerified && $depositAmount > 0 ? 'held' : 'unpaid',
                'booking_status' => $isVerified ? 'confirmed' : 'pending',
                'payment_deadline' => $isVerified ? null : now()->addMinutes((int) Setting::get('payment_deadline_minutes')),
                'notes' => $validated['notes'] ?? null,
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $pricing['total'] + $depositAmount,
                'payment_status' => $validated['payment_status'],
                'paid_at' => $isVerified ? now() : null,
            ]);

            return $booking;
        });

        return redirect()->route('admin.rentals.show', $booking)->with('success', 'Booking berhasil dibuat.');
    }

    /**
     * Tampilkan detail booking, pembayaran, serah terima, dan pengembalian.
     */
    public function show(Booking $booking): View
    {
        $booking->load(['user', 'car.category', 'payment', 'carReturn']);

        return view('admin.rentals.show', compact('booking'));
    }

    /**
     * Serah terima mobil ke customer (Confirmed -> Ongoing).
     */
    public function handover(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->booking_status !== 'confirmed') {
            return back()->with('error', 'Serah terima hanya dapat dilakukan untuk booking berstatus Confirmed.');
        }

        $validated = $request->validate([
            'driver_id' => [$booking->with_driver ? 'required' : 'nullable', 'exists:drivers,id'],
            'handover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $driverId = $booking->with_driver ? (int) $validated['driver_id'] : null;

        if ($driverId) {
            $driver = Driver::find($driverId);

            if ($driver && $driver->status === 'inactive') {
                return back()->with('error', "Driver {$driver->name} berstatus inactive dan tidak dapat ditugaskan.");
            }

            $hasConflict = Booking::where('driver_id', $driverId)
                ->where('id', '!=', $booking->id)
                ->where('booking_status', 'ongoing')
                ->exists();

            if ($driver && ($driver->status === 'on_duty' || $hasConflict) && $hasConflict) {
                return back()->with('error', "Driver {$driver->name} sedang bertugas pada booking lain yang aktif.");
            }
        }

        $handoverPhoto = $request->hasFile('handover_photo')
            ? PublicStorageService::store($request->file('handover_photo'), 'handovers')
            : $booking->handover_photo;

        DB::transaction(function () use ($booking, $driverId, $handoverPhoto): void {

            $booking->update([
                'booking_status' => 'ongoing',
                'driver_id' => $driverId,
                'handover_photo' => $handoverPhoto,
            ]);

            if ($driverId) {
                Driver::where('id', $driverId)->update(['status' => 'on_duty']);
            }

            CarReturn::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'condition_description' => 'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                    'late_days' => 0,
                    'late_fee' => 0,
                    'return_status' => 'pending',
                ]
            );
        });

        if ($booking->user) {
            $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                'Mobil Diserahkan (Ongoing)',
                "Mobil untuk booking #{$booking->id} telah diserahkan. Selamat berkendara!",
                route('customer.rentals.show', $booking),
                'info'
            ));
        }

        return back()->with('success', 'Mobil berhasil diserahkan. Status sewa kini Ongoing.');
    }

    /**
     * Pemeriksaan pengembalian: hitung denda keterlambatan, input denda kerusakan (Ongoing -> Completed).
     */
    public function returnCar(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->booking_status !== 'ongoing') {
            return back()->with('error', 'Pengembalian hanya berlaku untuk booking berstatus Ongoing.');
        }

        $validated = $request->validate([
            'actual_return_date' => ['required', 'date'],
            'condition_description' => ['required', 'string', 'max:1000'],
            'damage_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'late_fee_per_day' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'deposit_refunded' => ['nullable', 'numeric', 'min:0', 'max:' . (float) $booking->deposit_amount],
            'return_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'actual_return_date.required' => 'Waktu pengembalian aktual wajib diisi.',
            'condition_description.required' => 'Deskripsi kondisi mobil wajib diisi.',
        ]);

        $actual = Carbon::parse($validated['actual_return_date']);
        [$lateDays, $lateFee] = $this->calculateLateFee($booking, $actual, $validated['late_fee_per_day'] ?? null);

        $damageFee = (float) ($validated['damage_fee'] ?? 0);
        $totalFine = $lateFee + $damageFee;
        $depositRefunded = (float) ($validated['deposit_refunded'] ?? max(0, (float) $booking->deposit_amount - $totalFine));
        $returnPhoto = $request->hasFile('return_photo')
            ? PublicStorageService::store($request->file('return_photo'), 'returns')
            : null;

        DB::transaction(function () use ($booking, $actual, $validated, $lateDays, $lateFee, $damageFee, $totalFine, $depositRefunded, $returnPhoto): void {
            CarReturn::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'actual_return_date' => $actual,
                    'condition_description' => $validated['condition_description'],
                    'late_days' => $lateDays,
                    'late_fee' => $lateFee,
                    'damage_fee' => $damageFee,
                    'total_fine' => $totalFine,
                    'fine_status' => $totalFine > 0 ? 'unpaid' : 'none',
                    'fine_proof_image' => null,
                    'fine_paid_at' => null,
                    'return_status' => 'completed',
                    'return_photo' => $returnPhoto,
                    'deposit_refunded' => $depositRefunded,
                ]
            );

            if ($booking->deposit_amount > 0) {
                $booking->update([
                    'deposit_status' => $depositRefunded > 0 ? 'refunded' : 'forfeited',
                ]);
            }

            if ($booking->driver_id) {
                Driver::where('id', $booking->driver_id)->update(['status' => 'available']);
            }

            $booking->update(['booking_status' => 'completed']);
        });

        if ($booking->user) {
            $parts = ["Pengembalian mobil untuk booking #{$booking->id} telah selesai."];
            if ($totalFine > 0) {
                $parts[] = 'Denda: Rp ' . number_format($totalFine, 0, ',', '.') . '.';
            }
            if ($depositRefunded > 0) {
                $parts[] = 'Deposit direfund: Rp ' . number_format($depositRefunded, 0, ',', '.') . '.';
            }

            $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                'Pengembalian Selesai',
                implode(' ', $parts),
                route('customer.rentals.show', $booking),
                $totalFine > 0 ? 'warning' : 'success'
            ));

            if ($totalFine > 0) {
                $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                    'Denda Diterbitkan',
                    'Denda sebesar Rp ' . number_format($totalFine, 0, ',', '.') . " untuk booking #{$booking->id} telah diterbitkan. Silakan lakukan pelunasan.",
                    route('customer.fines.index'),
                    'warning'
                ));
            }
        }

        return back()->with('success', 'Pengembalian selesai dicatat. Total denda: Rp ' . number_format($totalFine, 0, ',', '.'));
    }

    /**
     * Hitung denda keterlambatan berdasarkan pengaturan sistem (per jam / per hari).
     * Jika petugas mengisi tarif per hari manual, tarif itu dipakai menggantikan pengaturan.
     *
     * @return array{0:int, 1:float} [late_days, late_fee]
     */
    private function calculateLateFee(Booking $booking, Carbon $actual, mixed $manualPerDay): array
    {
        if (! $actual->gt($booking->end_date)) {
            return [0, 0.0];
        }

        $lateMinutes = abs($booking->end_date->diffInMinutes($actual));
        $lateDays = max(1, (int) ceil($lateMinutes / 1440));
        $lateHours = max(1, (int) ceil($lateMinutes / 60));

        if ($manualPerDay !== null && $manualPerDay !== '') {
            return [$lateDays, $lateDays * (float) $manualPerDay];
        }

        if (Setting::get('late_fee_mode') === 'day') {
            return [$lateDays, $lateDays * (float) Setting::get('late_fee_per_day')];
        }

        return [$lateDays, $lateHours * (float) Setting::get('late_fee_per_hour')];
    }

    /**
     * Perbarui status booking secara cepat dari dashboard admin.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'booking_status' => ['required', 'in:pending,confirmed,ongoing,completed,cancelled'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $wasOngoing = $booking->booking_status === 'ongoing';
            $booking->update(['booking_status' => $validated['booking_status']]);

            if ($validated['booking_status'] === 'cancelled' && $wasOngoing && $booking->driver_id) {
                Driver::where('id', $booking->driver_id)->update(['status' => 'available']);
            }

            if ($validated['booking_status'] === 'confirmed' && $booking->payment && $booking->payment->payment_status === 'pending') {
                $booking->payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => $booking->payment->paid_at ?? now(),
                ]);
            }

            if ($validated['booking_status'] === 'ongoing') {
                CarReturn::updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'condition_description' => 'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                        'late_days' => 0,
                        'late_fee' => 0,
                        'return_status' => 'pending',
                    ]
                );
            }
        });

        if ($validated['booking_status'] === 'cancelled' && $booking->user) {
            $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                'Booking Dibatalkan',
                "Booking #{$booking->id} dibatalkan oleh admin.",
                route('customer.rentals.show', $booking),
                'warning'
            ));
        }

        return back()->with('success', 'Status booking berhasil diperbarui menjadi ' . ucfirst($validated['booking_status']) . '.');
    }

    /**
     * Batalkan booking oleh admin.
     */
    public function cancel(Booking $booking): RedirectResponse
    {
        if (! in_array($booking->booking_status, ['pending', 'confirmed'], true)) {
            return back()->with('error', 'Booking yang sedang berjalan atau selesai tidak dapat dibatalkan.');
        }

        $wasOngoing = $booking->booking_status === 'ongoing';
        $booking->update(['booking_status' => 'cancelled']);

        if ($wasOngoing && $booking->driver_id) {
            Driver::where('id', $booking->driver_id)->update(['status' => 'available']);
        }

        if ($booking->user) {
            $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                'Booking Dibatalkan',
                "Booking #{$booking->id} dibatalkan oleh admin.",
                route('customer.rentals.show', $booking),
                'warning'
            ));
        }

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RentalController extends Controller
{
    /**
     * Tampilkan daftar seluruh booking milik customer.
     */
    public function index(Request $request): View
    {
        Booking::expireOverdue();

        $bookings = $request->user()
            ->bookings()
            ->with(['car.category', 'payment', 'carReturn', 'review'])
            ->latest()
            ->paginate(10);

        return view('customer.rentals.index', compact('bookings'));
    }

    /**
     * Tampilkan form pemesanan mobil.
     */
    public function create(Request $request): View
    {
        Booking::expireOverdue();

        $cars = Car::with('category')
            ->where('status', 'available')
            ->orderBy('brand')
            ->orderBy('name')
            ->get();

        $selectedCar = null;
        if ($request->filled('car_id')) {
            $selectedCar = $cars->firstWhere('id', (int) $request->integer('car_id'));
        }

        // Jadwal booking aktif per mobil untuk ditampilkan ke user
        $bookedDates = Booking::query()
            ->whereIn('booking_status', ['pending', 'confirmed', 'ongoing'])
            ->where('end_date', '>=', now())
            ->get(['car_id', 'start_date', 'end_date'])
            ->groupBy('car_id')
            ->map(fn ($items) => $items->map(fn ($b) => [
                'start' => $b->start_date->format('d M Y H:i'),
                'end' => $b->end_date->format('d M Y H:i'),
            ])->values());

        return view('customer.rentals.create', [
            'cars' => $cars,
            'selectedCar' => $selectedCar,
            'bookedDates' => $bookedDates,
            'driverFeePerDay' => (float) Setting::get('driver_fee_per_day'),
            'deadlineMinutes' => (int) Setting::get('payment_deadline_minutes'),
            'bankInfo' => (string) Setting::get('bank_info'),
        ]);
    }

    /**
     * Simpan pemesanan mobil baru beserta data pembayaran awal.
     * Total dihitung ulang di server; nilai dari klien tidak dipercaya.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'car_id' => ['required', 'exists:cars,id'],
            'borrower_name' => ['required', 'string', 'max:100'],
            'borrower_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'start_date' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toDateTimeString()],
            'end_date' => ['required', 'date', 'after:start_date'],
            'service_type' => ['required', 'in:self_drive,with_driver'],
            'pickup_type' => ['nullable', 'in:office,delivery'],
            'pickup_location' => ['nullable', 'string', 'max:150'],
            'delivery_address' => ['nullable', 'required_if:pickup_type,delivery', 'string', 'max:500'],
            'ktp_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sim_image' => ['nullable', 'required_if:service_type,self_drive', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'payment_method' => ['required', 'in:Transfer Bank,E-Wallet,Tunai'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
            'terms_accepted' => ['accepted'],
        ], [
            'car_id.required' => 'Silakan pilih mobil terlebih dahulu.',
            'borrower_name.required' => 'Nama peminjam wajib diisi.',
            'borrower_phone.required' => 'Nomor kontak peminjam wajib diisi.',
            'borrower_phone.regex' => 'Format nomor kontak tidak valid.',
            'start_date.after_or_equal' => 'Waktu pinjam tidak boleh di masa lalu.',
            'end_date.after' => 'Waktu kembali harus setelah waktu pinjam.',
            'service_type.required' => 'Pilih layanan sewa: Lepas Kunci atau Dengan Sopir.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'proof_image.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof_image.max' => 'Ukuran bukti pembayaran maksimal 2MB.',
            'ktp_image.required' => 'Foto KTP wajib diunggah.',
            'ktp_image.image' => 'Foto KTP harus berupa gambar.',
            'sim_image.required_if' => 'Foto SIM A wajib diunggah untuk layanan Lepas Kunci.',
            'sim_image.image' => 'Foto SIM harus berupa gambar.',
            'terms_accepted.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan untuk melanjutkan.',
        ]);

        Booking::expireOverdue();

        $car = Car::findOrFail($validated['car_id']);

        if ($car->status !== 'available') {
            return back()->withInput()->withErrors([
                'car_id' => 'Mobil ini sedang tidak tersedia untuk disewa.',
            ]);
        }

        if (Booking::hasDateConflict($car->id, $validated['start_date'], $validated['end_date'])) {
            return back()->withInput()->withErrors([
                'start_date' => 'Mobil sudah dipesan pada rentang waktu tersebut. Silakan pilih waktu lain.',
            ]);
        }

        $withDriver = $validated['service_type'] === 'with_driver';
        $pricing = Booking::calculatePricing($car, $validated['start_date'], $validated['end_date'], $withDriver);

        $proofPath = null;
        if ($request->hasFile('proof_image')) {
            $proofPath = PublicStorageService::store($request->file('proof_image'), 'payments');
        }

        $ktpPath = $request->hasFile('ktp_image')
            ? PublicStorageService::store($request->file('ktp_image'), 'documents')
            : null;

        $simPath = $request->hasFile('sim_image')
            ? PublicStorageService::store($request->file('sim_image'), 'documents')
            : null;

        $depositAmount = (float) (Setting::get('deposit_amount') ?? 300000);
        $pickupType = $validated['pickup_type'] ?? 'office';
        $deliveryFee = $pickupType === 'delivery' ? (float) (Setting::get('delivery_fee') ?? 50000) : 0;
        $grandTotal = $pricing['total'] + $deliveryFee;

        $booking = DB::transaction(function () use ($request, $car, $validated, $pricing, $withDriver, $proofPath, $ktpPath, $simPath, $depositAmount, $pickupType, $deliveryFee, $grandTotal): Booking {
            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'car_id' => $car->id,
                'borrower_name' => $validated['borrower_name'],
                'borrower_phone' => $validated['borrower_phone'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'total_days' => $pricing['days'],
                'with_driver' => $withDriver,
                'pickup_type' => $pickupType,
                'pickup_location' => $validated['pickup_location'] ?? 'Kantor Pusat',
                'delivery_address' => $validated['delivery_address'] ?? null,
                'driver_fee' => $pricing['driver_fee'],
                'delivery_fee' => $deliveryFee,
                'total_price' => $grandTotal,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'unpaid',
                'ktp_image' => $ktpPath,
                'sim_image' => $simPath,
                'booking_status' => 'pending',
                'payment_deadline' => now()->addMinutes((int) Setting::get('payment_deadline_minutes')),
                'notes' => $validated['notes'] ?? null,
                'terms_accepted_at' => now(),
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $grandTotal + $depositAmount,
                'proof_image' => $proofPath,
                'payment_status' => 'pending',
                'paid_at' => $proofPath ? now() : null,
            ]);

            return $booking;
        });

        \App\Models\User::whereIn('role', [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF])
            ->each(function ($staff) use ($booking) {
                $staff->notify(new \App\Notifications\BookingStatusNotification(
                    'Booking Baru Masuk',
                    "Booking #{$booking->id} oleh {$booking->borrower_name} menunggu verifikasi.",
                    route('admin.rentals.show', $booking),
                    'info'
                ));
            });

        return redirect()
            ->route('customer.rentals.show', $booking)
            ->with('success', 'Booking berhasil dibuat! Selesaikan pembayaran sebelum ' . $booking->payment_deadline->format('d M Y H:i') . '.');
    }

    /**
     * Tampilkan detail booking milik customer.
     */
    public function show(Request $request, Booking $booking): View
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak berhak melihat booking ini.');
        }

        Booking::expireOverdue();
        $booking->refresh()->load(['car.category', 'payment', 'carReturn', 'review']);

        return view('customer.rentals.show', [
            'booking' => $booking,
            'bankInfo' => (string) Setting::get('bank_info'),
            'qrisUrl' => Setting::qrisUrl(),
        ]);
    }

    /**
     * Batalkan booking yang masih berstatus pending.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($booking->booking_status !== 'pending') {
            return back()->with('error', 'Hanya booking berstatus pending yang dapat dibatalkan.');
        }

        $booking->update(['booking_status' => 'cancelled']);

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }

    /**
     * Simpan pembaruan catatan kondisi mobil atau ajukan permintaan pengembalian.
     */
    public function requestReturn(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke booking ini.');
        }

        if ($booking->booking_status !== 'ongoing' || ($booking->carReturn && $booking->carReturn->return_status === 'completed')) {
            return back()->with('error', 'Pengembalian sudah diselesaikan oleh Admin/Petugas. Catatan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'condition_description' => ['required', 'string', 'max:1000'],
        ], [
            'condition_description.required' => 'Catatan kondisi mobil wajib diisi.',
        ]);

        $existingReturn = $booking->carReturn;

        $booking->carReturn()->updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'condition_description' => trim($validated['condition_description']),
                'return_status'         => $existingReturn->return_status ?? 'pending',
                'late_days'             => $existingReturn->late_days ?? 0,
                'late_fee'              => $existingReturn->late_fee ?? 0,
                'damage_fee'            => $existingReturn->damage_fee ?? 0,
                'total_fine'            => $existingReturn->total_fine ?? 0,
            ]
        );

        $message = $request->input('action') === 'update_note'
            ? 'Catatan kondisi mobil berhasil diperbarui.'
            : 'Permintaan pengembalian mobil berhasil dikirim dan menunggu pengecekan Admin/Petugas.';

        return back()->with('success', $message);
    }

    /**
     * Tampilkan status pengembalian mobil milik customer.
     */
    public function returns(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['car', 'carReturn'])
            ->whereIn('booking_status', ['ongoing', 'completed'])
            ->latest()
            ->get();

        return view('customer.returns.index', compact('bookings'));
    }

    /**
     * Tampilkan invoice / struk transaksi siap cetak PDF setelah pembayaran terverifikasi.
     */
    public function invoice(Request $request, Booking $booking): View
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['car.category', 'payment', 'driver', 'user', 'carReturn']);
        abort_unless($booking->payment && $booking->payment->payment_status === 'verified', 403, 'Invoice hanya tersedia setelah pembayaran diverifikasi.');

        return view('invoices.booking', compact('booking'));
    }
}
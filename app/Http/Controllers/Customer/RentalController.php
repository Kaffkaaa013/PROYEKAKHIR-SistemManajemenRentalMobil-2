<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\DeliveryZone;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use App\Services\DeliveryFeeService;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            ->activeSchedule()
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
            'officeAddress' => (string) Setting::get('company_address'),
            'deliveryZones' => DeliveryZone::active()->orderBy('name')->get(['id', 'name', 'fee']),
            'outsideDeliveryMode' => (string) Setting::get('outside_delivery_mode'),
            'outsideDeliveryFee' => (float) Setting::get('outside_delivery_fee'),
            'depositAmount' => (float) Setting::get('deposit_amount'),
            'unpaidFine' => $request->user()->unpaidFineTotal(),
            'fineBlockThreshold' => User::FINE_BLOCK_THRESHOLD,
        ]);
    }

    /**
     * Simpan pemesanan mobil baru beserta data pembayaran awal.
     * Total sewa, ongkos antar, dan tarif denda dihitung ulang di server; nominal dari klien tidak dipercaya.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()?->isBlacklisted()) {
            return back()->with('error', 'Akun Anda dibatasi karena pelanggaran ketentuan. Hubungi admin.');
        }

        // Tunggakan denda > batas -> blokir pemesanan baru sampai dilunasi.
        $unpaidFine = $request->user()->unpaidFineTotal();
        if ($request->user()->isBlockedByFines($unpaidFine)) {
            return back()->withInput()->with('error', 'Pemesanan baru diblokir: Anda masih memiliki tunggakan denda Rp '
                . number_format($unpaidFine, 0, ',', '.') . ' (batas Rp ' . number_format(User::FINE_BLOCK_THRESHOLD, 0, ',', '.')
                . '). Silakan lunasi denda terlebih dahulu di menu Denda.');
        }

        // Kosongkan input pengantaran jika metode pengambilan yang dipilih adalah Di Kantor
        if ($request->input('pickup_type') === 'office') {
            $request->merge([
                'delivery_area' => null,
                'delivery_zone_id' => null,
                'delivery_address' => null,
            ]);
        }

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'start_date' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toDateTimeString()],
            'end_date' => ['required', 'date', 'after:start_date'],
            'service_type' => ['required', 'in:self_drive,with_driver'],
            'pickup_type' => ['required', 'in:office,delivery'],
            'delivery_area' => ['nullable', 'required_if:pickup_type,delivery', 'in:' . DeliveryFeeService::AREA_JABODETABEK . ',' . DeliveryFeeService::AREA_OUTSIDE],
            'delivery_zone_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('pickup_type') === 'delivery' && $request->input('delivery_area') === DeliveryFeeService::AREA_JABODETABEK),
                Rule::exists('delivery_zones', 'id')->where('is_active', true),
            ],
            'delivery_address' => ['nullable', 'required_if:pickup_type,delivery', 'string', 'max:500'],
            'payment_method' => ['required', 'in:Transfer Bank,E-Wallet,Tunai'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
            'terms_accepted' => ['accepted'],
            'late_fee_accepted' => ['accepted'],
        ], [
            'car_id.required' => 'Silakan pilih mobil terlebih dahulu.',
            'start_date.after_or_equal' => 'Waktu pinjam tidak boleh di masa lalu.',
            'end_date.after' => 'Waktu kembali harus setelah waktu pinjam.',
            'service_type.required' => 'Pilih layanan sewa: Lepas Kunci atau Dengan Sopir.',
            'pickup_type.required' => 'Pilih metode pengambilan: Di Kantor atau Diantar ke Lokasi.',
            'delivery_area.required_if' => 'Pilih area pengantaran: Dalam atau Luar Jabodetabek.',
            'delivery_zone_id.required' => 'Pilih wilayah pengantaran di Jabodetabek.',
            'delivery_zone_id.required_if' => 'Pilih wilayah pengantaran di Jabodetabek.',
            'delivery_address.required_if' => 'Alamat pengantaran wajib diisi.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'proof_image.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof_image.max' => 'Ukuran bukti pembayaran maksimal 2MB.',
            'terms_accepted.accepted' => 'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan untuk melanjutkan.',
            'late_fee_accepted.accepted' => 'Anda harus menyetujui aturan denda keterlambatan untuk melanjutkan.',
        ]);

        if (Booking::calculateDays($validated['start_date'], $validated['end_date']) > 30) {
            return back()->withInput()->withErrors(['end_date' => 'Durasi sewa maksimal 30 hari.']);
        }

        if ($request->user()->bookings()->where('booking_status', 'pending')->count() >= 3) {
            return back()->withInput()->with('error', 'Anda masih punya 3 booking yang belum dibayar. Selesaikan atau batalkan dulu.');
        }

        // Nama & nomor peminjam dikunci mengikuti profil; input dari klien tidak dipercaya.
        $borrowerName = $request->user()->name;
        $borrowerPhone = trim((string) $request->user()->phone);

        if ($borrowerPhone === '') {
            return back()->withInput()->withErrors([
                'borrower_phone' => 'Nomor telepon di profil Anda masih kosong. Lengkapi dulu di Profil Saya.',
            ]);
        }

        Booking::expireOverdue();

        $withDriver = $validated['service_type'] === 'with_driver';
        $pickupType = $validated['pickup_type'];
        $deposit = (float) Setting::get('deposit_amount');
        $deadlineMinutes = (int) Setting::get('payment_deadline_minutes');
        $verificationMinutes = (int) Setting::get('verification_window_minutes');

        // Titik penjemputan Di Kantor selalu alamat kantor dari server (kolom di form hanya tampilan terkunci).
        $deliveryAddress = $pickupType === 'delivery' ? trim((string) ($validated['delivery_address'] ?? '')) : null;
        $pickupLocation = $pickupType === 'office'
            ? (string) Setting::get('company_address')
            : Str::limit($deliveryAddress, 150, '');

        $delivery = DeliveryFeeService::resolve(
            $pickupType,
            $validated['delivery_area'] ?? null,
            isset($validated['delivery_zone_id']) ? (int) $validated['delivery_zone_id'] : null,
        );

        // Pengecekan ketersediaan + penyimpanan dalam satu transaksi dengan kunci baris mobil (anti double-booking).
        $result = DB::transaction(function () use ($request, $validated, $withDriver, $pickupType, $pickupLocation, $deliveryAddress, $delivery, $deposit, $deadlineMinutes, $verificationMinutes, $borrowerName, $borrowerPhone) {
            $car = Car::whereKey($validated['car_id'])->lockForUpdate()->first();

            if (! $car || $car->status !== 'available') {
                return ['error' => ['car_id' => 'Mobil ini sedang tidak tersedia untuk disewa.']];
            }

            if (Booking::hasDateConflict($car->id, $validated['start_date'], $validated['end_date'])) {
                return ['error' => ['start_date' => 'Mobil sudah dipesan pada rentang waktu tersebut. Silakan pilih waktu lain.']];
            }

            // Layanan dengan sopir: wajib ada sopir aktif yang tidak bentrok pada rentang sewa.
            $driverId = null;
            if ($withDriver) {
                [$driver, $driverError] = Booking::pickAvailableDriver($validated['start_date'], $validated['end_date'], null, true);

                if (! $driver) {
                    return ['error' => ['service_type' => $driverError]];
                }

                $driverId = $driver->id;
            }

            $pricing = Booking::calculatePricing($car, $validated['start_date'], $validated['end_date'], $withDriver);
            $grandTotal = $pricing['total'] + $delivery['fee'];
            $awaitingFee = $delivery['status'] === 'pending';
            $isCash = $validated['payment_method'] === 'Tunai';
            $hasProof = ! $awaitingFee && ! $isCash && $request->hasFile('proof_image');

            // Batas waktu auto-cancel: tunai / bukti sudah diunggah menunggu konfirmasi admin; selain itu tenggat bayar.
            $expiredAt = $awaitingFee
                ? null
                : now()->addMinutes($isCash || $hasProof ? $verificationMinutes : $deadlineMinutes);

            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'car_id' => $car->id,
                'driver_id' => $driverId,
                'borrower_name' => $borrowerName,
                'borrower_phone' => $borrowerPhone,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'total_days' => $pricing['days'],
                'with_driver' => $withDriver,
                'pickup_type' => $pickupType,
                'pickup_location' => $pickupLocation,
                'delivery_address' => $deliveryAddress,
                'delivery_area' => $delivery['area'],
                'delivery_zone' => $delivery['zone'],
                'driver_fee' => $pricing['driver_fee'],
                'delivery_fee' => $delivery['fee'],
                'delivery_fee_status' => $delivery['status'],
                'total_price' => $grandTotal,
                'denda_per_hari' => $car->lateFeePerDay(),
                'deposit_amount' => $deposit,
                'deposit_status' => 'unpaid',
                'booking_status' => 'pending',
                // Ongkos menunggu Admin: tenggat baru berjalan setelah Admin mengonfirmasi ongkos.
                'expired_at' => $expiredAt,
                'notes' => $validated['notes'] ?? null,
                'terms_accepted_at' => now(),
                'late_fee_accepted_at' => now(),
            ]);

            // Bukti bayar hanya disimpan jika nominal sudah final dan metode bukan Tunai.
            $proofPath = null;
            if ($hasProof) {
                $proofPath = PublicStorageService::store($request->file('proof_image'), 'payments');
            }

            Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $grandTotal + $deposit,
                'proof_image' => $proofPath,
                'payment_status' => 'pending',
                'paid_at' => $proofPath ? now() : null,
            ]);

            return ['booking' => $booking];
        });

        if (isset($result['error'])) {
            return back()->withInput()->withErrors($result['error']);
        }

        /** @var Booking $booking */
        $booking = $result['booking'];

        User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
            ->each(function ($staff) use ($booking) {
                try {
                    $staff->notify(new BookingStatusNotification(
                        'Booking Baru Masuk',
                        "Booking #{$booking->id} oleh {$booking->borrower_name} menunggu verifikasi.",
                        route('admin.rentals.show', $booking),
                        'info'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        if ($booking->isAwaitingDeliveryFee()) {
            User::where('role', User::ROLE_ADMIN)->each(function ($admin) use ($booking) {
                try {
                    $admin->notify(new BookingStatusNotification(
                        'Ongkos Antar Perlu Dikonfirmasi',
                        "Booking #{$booking->id} diantar ke luar Jabodetabek. Mohon input ongkos antar agar customer dapat membayar.",
                        route('admin.rentals.show', $booking),
                        'warning'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            });

            return redirect()
                ->route('customer.rentals.show', $booking)
                ->with('success', 'Booking dibuat. Ongkos antar ke luar Jabodetabek menunggu konfirmasi Admin; Anda dapat membayar setelah ongkos dikonfirmasi.');
        }

        $redirect = redirect()->route('customer.rentals.show', $booking);

        if ($booking->payment?->isCash()) {
            $redirect->with('success', 'Booking berhasil dibuat! Menunggu konfirmasi Admin. Pembayaran tunai dilakukan saat pengambilan unit.');
        } elseif ($booking->payment?->proof_image) {
            $redirect->with('success', 'Booking berhasil dibuat! Bukti pembayaran Anda menunggu verifikasi Admin.');
        } else {
            $redirect->with('success', 'Booking berhasil dibuat! Selesaikan pembayaran sebelum ' . $booking->expired_at->format('d M Y H:i') . '.');
        }

        // Tunggakan denda yang masih di bawah batas: peringatan kuning.
        if ($unpaidFine > 0) {
            $redirect->with('warning', 'Perhatian: Anda masih memiliki tunggakan denda Rp ' . number_format($unpaidFine, 0, ',', '.') . '. Segera lunasi di menu Denda.');
        }

        return $redirect;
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
            'stage' => $booking->paymentStage(),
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

        $ok = DB::transaction(function () use ($booking) {
            $b = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $b || $b->booking_status !== 'pending') {
                return false;
            }

            $b->update(['booking_status' => 'cancelled', 'cancelled_reason' => 'Dibatalkan customer']);

            if ($b->payment && $b->payment->payment_status !== 'verified') {
                $b->payment->update(['payment_status' => 'rejected']);
            }

            return true;
        });

        return $ok
            ? back()->with('success', 'Booking dibatalkan.')
            : back()->with('error', 'Hanya booking berstatus pending yang bisa dibatalkan.');
    }

    /**
     * Simpan pembaruan catatan kondisi mobil atau ajukan permintaan pengembalian manual kapan saja.
     */
    public function requestReturn(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke booking ini.');
        }

        if (! in_array($booking->booking_status, ['confirmed', 'ongoing'], true) || ($booking->carReturn && $booking->carReturn->return_status === 'completed')) {
            return back()->with('error', 'Pengembalian sudah diselesaikan atau status booking tidak dapat dikembalikan.');
        }

        $isNoteUpdate = $request->input('action') === 'update_note';

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'condition_description' => [$isNoteUpdate ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [
            'condition_description.required' => 'Catatan kondisi mobil wajib diisi.',
        ]);

        $existingReturn = $booking->carReturn;
        $hadCancelTag = $existingReturn && str_contains((string) $existingReturn->condition_description, '[PERMINTAAN_PEMBATALAN]');
        $rawInput = trim((string) ($validated['condition_description'] ?? ''));
        $newDescription = $rawInput !== '' ? $rawInput : 'Customer mengajukan pengembalian mobil secara manual.';

        if ($hadCancelTag) {
            $newDescription = '[PERMINTAAN_PEMBATALAN] ' . $newDescription;
        }

        $booking->carReturn()->updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'condition_description' => $newDescription,
                'return_status'         => $existingReturn->return_status ?? 'pending',
                'late_days'             => $existingReturn->late_days ?? 0,
                'late_fee'              => $existingReturn->late_fee ?? 0,
                'denda_kerusakan'       => $existingReturn->denda_kerusakan ?? 0,
                'total_fine'            => $existingReturn->total_fine ?? 0,
            ]
        );

        $message = $isNoteUpdate
            ? 'Catatan kondisi mobil berhasil diperbarui.'
            : 'Permintaan pengembalian mobil berhasil dikirim dan menunggu pengecekan Admin/Petugas.';

        return back()->with('success', $message);
    }

    /**
     * Kirim permintaan pembatalan booking ke Admin & Petugas (status tetap ongoing sampai dikonfirmasi Admin/Petugas).
     */
    public function requestCancel(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke booking ini.');
        }

        if ($booking->booking_status !== 'ongoing' || ($booking->carReturn && $booking->carReturn->return_status === 'completed')) {
            return back()->with('error', 'Status booking ini tidak dapat diajukan pembatalan.');
        }

        if (now()->gt($booking->end_date)) {
            return back()->with('error', 'Batas waktu sewa telah berakhir, permintaan pembatalan tidak dapat dilakukan.');
        }

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'cancel_request_note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $booking->cancel_requested_at) {
            $booking->update([
                'cancel_requested_at' => now(),
                'cancel_request_note' => $validated['cancel_request_note'] ?? null,
            ]);
        }

        $booking->loadMissing(['user', 'car']);
        $customerName = $booking->borrower_name ?? $booking->user->name ?? 'Customer';
        $carName = trim(($booking->car->brand ?? '') . ' ' . ($booking->car->name ?? ''));

        User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
            ->each(function ($staff) use ($booking, $customerName, $carName) {
                try {
                    $staff->notify(new BookingStatusNotification(
                        'Permintaan Pembatalan Booking',
                        "Booking #{$booking->id} ({$carName}) oleh {$customerName} mengajukan permintaan pembatalan sewa.",
                        route('admin.rentals.show', $booking),
                        'warning'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        return back()->with('success', 'Permintaan pembatalan booking berhasil dikirim ke Admin dan Petugas. Menunggu konfirmasi pembatalan.');
    }

    /**
     * Customer konfirmasi kondisi mobil saat serah terima (Kondisi Sesuai / Ada Masalah).
     */
    public function acknowledgeHandover(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke booking ini.');
        }

        if ($booking->booking_status !== 'ongoing') {
            return back()->with('error', 'Konfirmasi kondisi hanya berlaku untuk booking yang sedang berjalan.');
        }

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'status' => ['required', 'in:ok,issue'],
            'handover_dispute_note' => ['nullable', 'required_if:status,issue', 'string', 'max:500'],
        ], [
            'handover_dispute_note.required_if' => 'Jelaskan masalah kondisi mobil yang ditemukan.',
        ]);

        if ($validated['status'] === 'ok') {
            $booking->update([
                'handover_acknowledged_at' => now(),
                'handover_dispute_note' => null,
            ]);

            return back()->with('success', 'Terima kasih, kondisi awal mobil telah dikonfirmasi sesuai.');
        }

        $booking->update([
            'handover_dispute_note' => $validated['handover_dispute_note'],
        ]);

        User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
            ->each(function ($staff) use ($booking, $validated) {
                try {
                    $staff->notify(new BookingStatusNotification(
                        'Laporan Kondisi Serah Terima',
                        "Booking #{$booking->id}: customer melaporkan masalah kondisi awal ({$validated['handover_dispute_note']}).",
                        route('admin.rentals.show', $booking),
                        'warning'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        return back()->with('success', 'Laporan kondisi awal telah dikirim ke Admin dan Petugas.');
    }

    /**
     * Tampilkan status & tombol pengembalian manual mobil milik customer.
     */
    public function returns(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['car', 'carReturn'])
            ->whereIn('booking_status', ['confirmed', 'ongoing', 'completed'])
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
        abort_unless($booking->canViewInvoice(), 403, 'Invoice tersedia setelah pembayaran diverifikasi atau sewa selesai.');

        return view('invoices.booking', compact('booking'));
    }
}
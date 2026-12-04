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
use App\Services\DeliveryFeeService;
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
                        ->orWhereHas('car', fn ($c) => $c->withTrashed()->where('brand', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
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

        $withDriver = $request->boolean('with_driver');
        $isVerified = $validated['payment_status'] === 'verified';
        $depositAmount = (float) Setting::get('deposit_amount');

        $result = DB::transaction(function () use ($validated, $withDriver, $isVerified, $depositAmount) {
            // Kunci baris mobil agar pengecekan jadwal & penyimpanan tidak bisa balapan (anti double-booking).
            $car = Car::whereKey($validated['car_id'])->lockForUpdate()->first();

            if (! $car || $car->status !== 'available') {
                return ['error' => ['car_id' => 'Mobil sedang tidak tersedia.']];
            }

            if (Booking::hasDateConflict($car->id, $validated['start_date'], $validated['end_date'])) {
                return ['error' => ['start_date' => 'Jadwal mobil bertabrakan dengan booking lain.']];
            }

            $pricing = Booking::calculatePricing($car, $validated['start_date'], $validated['end_date'], $withDriver);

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
                'pickup_location' => (string) Setting::get('company_address'),
                'delivery_fee_status' => 'none',
                'driver_fee' => $pricing['driver_fee'],
                'delivery_fee' => 0,
                'total_price' => $pricing['total'],
                'denda_per_hari' => $car->lateFeePerDay(),
                'deposit_amount' => $depositAmount,
                'deposit_status' => $isVerified && $depositAmount > 0 ? 'held' : 'unpaid',
                'booking_status' => $isVerified ? 'confirmed' : 'pending',
                'payment_deadline' => ($isVerified || $validated['payment_method'] === 'Tunai') ? null : now()->addMinutes((int) Setting::get('payment_deadline_minutes')),
                'notes' => $validated['notes'] ?? null,
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $pricing['total'] + $depositAmount,
                'payment_status' => $validated['payment_status'],
                'paid_at' => $isVerified ? now() : null,
            ]);

            return ['booking' => $booking];
        });

        if (isset($result['error'])) {
            return back()->withInput()->withErrors($result['error']);
        }

        $booking = $result['booking'];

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
     * Cek apakah mobil boleh diserahkan sekarang. Mengembalikan pesan error, atau null jika boleh.
     */
    private function handoverBlockedReason(Booking $booking): ?string
    {
        $booking->loadMissing('car');

        if ($booking->start_date->gt(now()->addHours(2))) {
            return 'Belum waktunya serah terima. Jadwal mulai: ' . $booking->start_date->format('d M Y H:i') . '.';
        }

        if (! $booking->car || $booking->car->status !== 'available') {
            return 'Mobil sedang tidak tersedia (maintenance/nonaktif).';
        }

        $masihDipakai = Booking::where('car_id', $booking->car_id)
            ->where('id', '!=', $booking->id)
            ->where('booking_status', 'ongoing')
            ->exists();

        return $masihDipakai ? 'Mobil ini belum dikembalikan dari booking sebelumnya.' : null;
    }

    /**
     * Serah terima mobil ke customer (Confirmed -> Ongoing).
     */
    public function handover(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->booking_status !== 'confirmed') {
            return back()->with('error', 'Serah terima hanya dapat dilakukan untuk booking berstatus Confirmed.');
        }

        if ($reason = $this->handoverBlockedReason($booking)) {
            return back()->with('error', $reason);
        }

        $validated = $request->validate([
            'driver_id' => [$booking->with_driver ? 'required' : 'nullable', 'exists:drivers,id'],
            'handover_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'odometer_start' => ['required', 'integer', 'min:0'],
            'fuel_level_start' => ['required', 'in:full,3/4,1/2,1/4,empty'],
        ], [
            'handover_photo.required' => 'Foto serah terima wajib diunggah.',
            'odometer_start.required' => 'Odometer awal wajib diisi.',
            'fuel_level_start.required' => 'Level BBM awal wajib dipilih.',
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

        DB::transaction(function () use ($booking, $driverId, $handoverPhoto, $validated): void {
            $booking->update([
                'booking_status' => 'ongoing',
                'driver_id' => $driverId,
                'handover_photo' => $handoverPhoto,
                'odometer_start' => $validated['odometer_start'],
                'fuel_level_start' => $validated['fuel_level_start'],
            ]);

            if ($booking->payment && $booking->payment->payment_method === 'Tunai' && $booking->payment->payment_status === 'pending') {
                $booking->payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => $booking->payment->paid_at ?? now(),
                ]);

                if ($booking->deposit_amount > 0 && $booking->deposit_status === 'unpaid') {
                    $booking->update(['deposit_status' => 'held']);
                }
            }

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
            try {
                $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                    'Mobil Diserahkan (Ongoing)',
                    "Mobil untuk booking #{$booking->id} telah diserahkan. Selamat berkendara!",
                    route('customer.rentals.show', $booking),
                    'info'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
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
            'actual_return_date' => ['required', 'date', 'after_or_equal:' . $booking->start_date->toDateTimeString()],
            'condition_description' => ['required', 'string', 'max:1000'],
            'denda_kerusakan' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'catatan_kerusakan' => ['nullable', Rule::requiredIf(fn () => (float) $request->input('denda_kerusakan') > 0), 'string', 'max:1000'],
            'deposit_refunded' => ['nullable', 'numeric', 'min:0', 'max:' . (float) $booking->deposit_amount],
            'odometer_end' => ['required', 'integer', 'min:' . (int) ($booking->odometer_start ?? 0)],
            'fuel_level_end' => ['required', 'in:full,3/4,1/2,1/4,empty'],
            'return_photo' => [Rule::requiredIf(fn () => (float) $request->input('denda_kerusakan') > 0), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'actual_return_date.required' => 'Tanggal pengembalian aktual wajib diisi.',
            'actual_return_date.after_or_equal' => 'Tanggal pengembalian tidak boleh lebih awal dari tanggal pengambilan.',
            'condition_description.required' => 'Deskripsi kondisi mobil wajib diisi.',
            'catatan_kerusakan.required' => 'Keterangan kerusakan wajib diisi jika ada denda kerusakan.',
            'odometer_end.required' => 'Odometer akhir wajib diisi.',
            'odometer_end.min' => 'Odometer akhir tidak boleh lebih kecil dari odometer awal (' . (int) ($booking->odometer_start ?? 0) . ' km).',
            'fuel_level_end.required' => 'Level BBM akhir wajib dipilih.',
            'return_photo.required' => 'Foto bukti pengembalian wajib diunggah jika ada denda kerusakan.',
        ]);

        // Denda keterlambatan dihitung ulang di server dari tarif per hari milik mobil; tidak ada nominal dari form.
        $actual = Carbon::parse($validated['actual_return_date']);
        ['late_days' => $lateDays, 'late_fee' => $lateFee] = $booking->loadMissing('car')->calculateLateFee($actual);

        $damageFee = (float) ($validated['denda_kerusakan'] ?? 0);
        $damageNote = $damageFee > 0 ? trim((string) ($validated['catatan_kerusakan'] ?? '')) : null;
        $totalFine = $lateFee + $damageFee;
        $depositAmount = (float) $booking->deposit_amount;
        $depositRefunded = (float) ($validated['deposit_refunded'] ?? max(0, $depositAmount - $totalFine));
        $depositForfeited = min($totalFine, max(0, $depositAmount - $depositRefunded));
        $fineAmountDue = max(0, $totalFine - $depositForfeited);
        $returnPhoto = $request->hasFile('return_photo')
            ? PublicStorageService::store($request->file('return_photo'), 'returns')
            : null;

        DB::transaction(function () use ($booking, $actual, $validated, $lateDays, $lateFee, $damageFee, $damageNote, $totalFine, $fineAmountDue, $depositRefunded, $returnPhoto): void {
            CarReturn::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'actual_return_date' => $actual,
                    'condition_description' => $validated['condition_description'],
                    'late_days' => $lateDays,
                    'late_fee' => $lateFee,
                    'denda_kerusakan' => $damageFee,
                    'catatan_kerusakan' => $damageNote,
                    'total_fine' => $totalFine,
                    'fine_amount_due' => $fineAmountDue,
                    'fine_status' => $fineAmountDue > 0 ? 'unpaid' : ($totalFine > 0 ? 'paid' : 'none'),
                    'fine_proof_image' => null,
                    'fine_paid_at' => null,
                    'return_status' => 'completed',
                    'return_photo' => $returnPhoto,
                    'odometer_end' => $validated['odometer_end'],
                    'fuel_level_end' => $validated['fuel_level_end'],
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
            try {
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

                if ($fineAmountDue > 0) {
                    $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                        'Denda Diterbitkan',
                        'Sisa tagihan denda sebesar Rp ' . number_format($fineAmountDue, 0, ',', '.') . " untuk booking #{$booking->id} telah diterbitkan. Silakan lakukan pelunasan.",
                        route('customer.fines.index'),
                        'warning'
                    ));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Pengembalian selesai dicatat. Total denda: Rp ' . number_format($totalFine, 0, ',', '.'));
    }

    /**
     * Perbarui status booking secara cepat dari dashboard admin.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'booking_status' => ['required', 'in:confirmed,ongoing,cancelled'],
        ]);

        $target = $validated['booking_status'];
        $allowed = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['ongoing', 'cancelled'],
        ];

        if (! in_array($target, $allowed[$booking->booking_status] ?? [], true)) {
            return back()->with('error', 'Perubahan status tidak diizinkan. Pengembalian harus diproses lewat form Pengembalian.');
        }

        if ($booking->isAwaitingDeliveryFee() && $target !== 'cancelled') {
            return back()->with('error', 'Ongkos antar belum dikonfirmasi. Input ongkos antar terlebih dahulu.');
        }

        if ($target === 'ongoing' && ($reason = $this->handoverBlockedReason($booking))) {
            return back()->with('error', $reason);
        }

        if ($target === 'ongoing' && $booking->with_driver) {
            return back()->with('error', 'Booking dengan sopir harus diserahkan lewat form Serah Terima agar sopir dipilih.');
        }

        DB::transaction(function () use ($booking, $target): void {
            $booking->update(['booking_status' => $target]);

            $isCash = $booking->payment?->payment_method === 'Tunai';

            if ($target === 'confirmed' && ! $isCash && $booking->payment && $booking->payment->payment_status === 'pending') {
                $booking->payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => $booking->payment->paid_at ?? now(),
                ]);
            }

            if ($target === 'ongoing') {
                if ($isCash && $booking->payment && $booking->payment->payment_status === 'pending') {
                    $booking->payment->update([
                        'payment_status' => 'verified',
                        'paid_at' => $booking->payment->paid_at ?? now(),
                    ]);

                    if ($booking->deposit_amount > 0 && $booking->deposit_status === 'unpaid') {
                        $booking->update(['deposit_status' => 'held']);
                    }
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
            }
        });

        if ($target === 'cancelled' && $booking->user) {
            try {
                $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                    'Booking Dibatalkan',
                    "Booking #{$booking->id} dibatalkan oleh admin.",
                    route('customer.rentals.show', $booking),
                    'warning'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Status booking berhasil diperbarui menjadi ' . ucfirst($target) . '.');
    }

    /**
     * Admin menetapkan ongkos antar (luar Jabodetabek) yang menunggu konfirmasi.
     * Total booking & nominal pembayaran dihitung ulang di server; tenggat bayar dimulai setelah ini.
     */
    public function setDeliveryFee(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ], [
            'delivery_fee.required' => 'Nominal ongkos antar wajib diisi.',
        ]);

        if ($booking->pickup_type !== 'delivery' || $booking->delivery_area !== DeliveryFeeService::AREA_OUTSIDE) {
            return back()->with('error', 'Ongkos manual hanya untuk pengantaran ke luar Jabodetabek.');
        }

        if ($booking->booking_status !== 'pending' || $booking->payment?->payment_status === 'verified') {
            return back()->with('error', 'Ongkos antar tidak dapat diubah karena booking sudah dikonfirmasi/dibayar atau dibatalkan.');
        }

        $newFee = (float) $validated['delivery_fee'];
        $isCash = $booking->payment?->payment_method === 'Tunai';

        DB::transaction(function () use ($booking, $newFee, $isCash): void {
            $baseTotal = (float) $booking->total_price - (float) $booking->delivery_fee;
            $newTotal = $baseTotal + $newFee;

            $booking->update([
                'delivery_fee' => $newFee,
                'delivery_fee_status' => 'confirmed',
                'total_price' => $newTotal,
                'payment_deadline' => $isCash ? null : now()->addMinutes((int) Setting::get('payment_deadline_minutes')),
            ]);

            $booking->payment?->update(['amount' => $newTotal + (float) $booking->deposit_amount]);
        });

        try {
            $deadlineNote = $isCash
                ? 'Silakan siapkan pembayaran tunai saat serah terima.'
                : 'Silakan selesaikan pembayaran sebelum ' . $booking->fresh()->payment_deadline->format('d M Y H:i') . '.';

            $booking->user?->notify(new \App\Notifications\BookingStatusNotification(
                'Ongkos Antar Dikonfirmasi',
                'Ongkos antar booking #' . $booking->id . ' ditetapkan Rp ' . number_format($newFee, 0, ',', '.') . '. ' . $deadlineNote,
                route('customer.rentals.show', $booking),
                'info'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        \App\Models\AdminActivityLog::log('booking.delivery_fee_set', $booking, "Ongkos antar booking #{$booking->id} ditetapkan Rp " . number_format($newFee, 0, ',', '.') . '.');

        return back()->with('success', 'Ongkos antar ditetapkan. Customer kini dapat melanjutkan proses sewa.');
    }

    /**
     * Batalkan booking oleh admin/petugas (mendukung pending, confirmed, dan ongoing atas permintaan customer).
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (! in_array($booking->booking_status, ['pending', 'confirmed', 'ongoing'], true)) {
            return back()->with('error', 'Booking ini tidak dapat dibatalkan.');
        }

        if ($booking->booking_status === 'ongoing' && ! $booking->cancel_requested_at && empty($validated['cancelled_reason'])) {
            return back()->with('error', 'Pembatalan booking ongoing memerlukan permintaan pembatalan dari customer atau alasan pembatalan dari admin.');
        }

        $wasOngoing = $booking->booking_status === 'ongoing';

        DB::transaction(function () use ($booking, $wasOngoing, $validated): void {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $lockedBooking || ! in_array($lockedBooking->booking_status, ['pending', 'confirmed', 'ongoing'], true)) {
                return;
            }

            $updateData = [
                'booking_status' => 'cancelled',
                'cancelled_reason' => $validated['cancelled_reason'] ?? null,
            ];

            if ($wasOngoing && $lockedBooking->deposit_status === 'held') {
                $updateData['deposit_status'] = 'forfeited';
            }

            $lockedBooking->update($updateData);

            if ($wasOngoing && $lockedBooking->driver_id) {
                Driver::where('id', $lockedBooking->driver_id)->update([
                    'status' => 'available',
                ]);
            }
        });

        if ($booking->user) {
            try {
                $message = $wasOngoing
                    ? "Permintaan pembatalan untuk booking #{$booking->id} telah dikonfirmasi (status: cancelled, uang booking tidak kembali)."
                    : "Booking #{$booking->id} dibatalkan oleh admin.";

                $booking->user->notify(new \App\Notifications\BookingStatusNotification(
                    'Booking Dibatalkan',
                    $message,
                    route('customer.rentals.show', $booking),
                    'warning'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        \App\Models\AdminActivityLog::log('booking.cancelled', $booking, "Booking #{$booking->id} dibatalkan oleh admin/petugas.");

        return back()->with('success', 'Booking berhasil dibatalkan (status: cancelled).');
    }

    /**
     * Reschedule jadwal booking oleh admin/staff.
     */
    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        if (! in_array($booking->booking_status, ['confirmed', 'ongoing'], true)) {
            return back()->with('error', 'Reschedule hanya dapat dilakukan untuk booking berstatus Confirmed atau Ongoing.');
        }

        $startRule = $booking->booking_status === 'confirmed'
            ? ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toDateTimeString()]
            : ['required', 'date'];

        $validated = $request->validate([
            'start_date' => $startRule,
            'end_date' => ['required', 'date', 'after:start_date', 'after:now'],
        ], [
            'start_date.required' => 'Tanggal mulai baru wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'end_date.required' => 'Tanggal selesai baru wajib diisi.',
            'end_date.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai dan waktu saat ini.',
        ]);

        $newStart = Carbon::parse($validated['start_date']);
        $newEnd = Carbon::parse($validated['end_date']);

        if (Booking::hasDateConflict($booking->car_id, $newStart, $newEnd, $booking->id)) {
            return back()->with('error', 'Jadwal baru bentrok dengan booking lain untuk mobil ini.');
        }

        $pricing = Booking::calculatePricing(
            $booking->car,
            $newStart->toDateTimeString(),
            $newEnd->toDateTimeString(),
            (bool) $booking->with_driver
        );

        $newTotalPrice = (float) $pricing['total'] + (float) $booking->delivery_fee;
        $totalChanged = abs((float) $booking->total_price - $newTotalPrice) > 0.01;
        if ($booking->payment && $booking->payment->payment_status === 'verified' && $totalChanged) {
            return back()->with('error', 'Pembayaran sudah diverifikasi, tidak dapat reschedule jika total biaya berubah.');
        }

        DB::transaction(function () use ($booking, $newStart, $newEnd, $pricing, $newTotalPrice): void {
            $noteAppend = '[RESCHEDULE ' . now()->format('d/m/Y H:i') . '] Jadwal diubah ke ' . $newStart->format('d M Y H:i') . ' - ' . $newEnd->format('d M Y H:i') . '.';
            $updatedNotes = trim(($booking->notes ? $booking->notes . "\n" : '') . $noteAppend);

            $booking->update([
                'start_date' => $newStart,
                'end_date' => $newEnd,
                'total_days' => $pricing['days'],
                'driver_fee' => $pricing['driver_fee'],
                'total_price' => $newTotalPrice,
                'notes' => $updatedNotes,
            ]);

            if ($booking->payment && $booking->payment->payment_status !== 'verified') {
                $booking->payment->update([
                    'amount' => $newTotalPrice + (float) $booking->deposit_amount,
                ]);
            }
        });

        try {
            $booking->user?->notify(new \App\Notifications\BookingStatusNotification(
                'Jadwal Booking Diubah',
                "Jadwal booking #{$booking->id} diubah menjadi {$newStart->format('d M Y H:i')} s/d {$newEnd->format('d M Y H:i')}.",
                route('customer.rentals.show', $booking),
                'info'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        \App\Models\AdminActivityLog::log('booking.rescheduled', $booking, "Booking #{$booking->id} dijadwalkan ulang ke {$newStart->format('d/m/Y H:i')} - {$newEnd->format('d/m/Y H:i')}.");

        return back()->with('success', 'Jadwal booking berhasil diubah.');
    }
}
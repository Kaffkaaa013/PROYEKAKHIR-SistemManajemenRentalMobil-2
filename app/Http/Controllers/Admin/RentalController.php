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
        $search = trim((string) $request->query('search', ''));
        $date = $request->query('date');

        $bookings = Booking::with(['user', 'car', 'payment', 'carReturn', 'driver'])
            ->when($status, fn ($q) => $q->where('booking_status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $cleanId = ltrim($search, '#');

                $q->where(function ($sub) use ($term, $cleanId) {
                    $sub->whereRaw('LOWER(borrower_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(borrower_phone) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($u) => $u
                            ->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]))
                        ->orWhereHas('car', fn ($c) => $c->withTrashed()
                            ->whereRaw('LOWER(brand) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(plate_number) LIKE ?', [$term]));

                    if (ctype_digit($cleanId)) {
                        $sub->orWhere('id', (int) $cleanId);
                    }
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

        // Tunggakan denda per customer (user_id => total unpaid) untuk peringatan / pemblokiran di form.
        $fineTotals = User::unpaidFineTotalsByUser();
        $fineBlockThreshold = User::FINE_BLOCK_THRESHOLD;

        return view('admin.rentals.create', compact('customers', 'cars', 'selectedCarId', 'driverFeePerDay', 'fineTotals', 'fineBlockThreshold'));
    }

    /**
     * Simpan booking baru oleh admin/petugas.
     */
    public function store(Request $request): RedirectResponse
    {
        // ini validasi: input form tambah booking baru oleh admin/petugas
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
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

        // Blokir pemesanan baru jika tunggakan denda customer > batas.
        $customer = User::findOrFail($validated['user_id']);
        $fineTotal = $customer->unpaidFineTotal();

        // ini validasi: blokir jika tunggakan denda customer melebihi batas maksimal
        if ($customer->isBlockedByFines($fineTotal)) {
            return back()->withInput()->withErrors([
                'user_id' => 'Customer ini masih menunggak denda Rp ' . number_format($fineTotal, 0, ',', '.')
                    . ' (batas Rp ' . number_format(User::FINE_BLOCK_THRESHOLD, 0, ',', '.') . '). Pemesanan baru diblokir sampai denda dilunasi.',
            ]);
        }

        $withDriver = $request->boolean('with_driver');
        $isCash = $validated['payment_method'] === 'Tunai';
        $isVerified = ! $isCash && $validated['payment_status'] === 'verified';
        $depositAmount = (float) Setting::get('deposit_amount');

        $result = DB::transaction(function () use ($validated, $withDriver, $isVerified, $isCash, $depositAmount) {
            $car = Car::whereKey($validated['car_id'])->lockForUpdate()->first();

            // ini validasi: pastikan mobil tersedia
            if (! $car || $car->status !== 'available') {
                return ['error' => ['car_id' => 'Mobil sedang tidak tersedia.']];
            }

            // ini validasi: pastikan jadwal mobil tidak bertabrakan dengan booking lain
            if (Booking::hasDateConflict($car->id, $validated['start_date'], $validated['end_date'])) {
                return ['error' => ['start_date' => 'Jadwal mobil bertabrakan dengan booking lain.']];
            }

            $driverId = null;
            if ($withDriver) {
                [$driver, $driverError] = Booking::pickAvailableDriver($validated['start_date'], $validated['end_date'], null, true);

                // ini validasi: pastikan ada sopir yang tersedia jika memilih dengan sopir
                if (! $driver) {
                    return ['error' => ['with_driver' => $driverError]];
                }

                $driverId = $driver->id;
            }

            $pricing = Booking::calculatePricing($car, $validated['start_date'], $validated['end_date'], $withDriver);

            $confirmed = $isVerified || $isCash;
            $expiredAt = $confirmed ? null : now()->addMinutes((int) Setting::get('payment_deadline_minutes'));

            $booking = Booking::create([
                'user_id' => $validated['user_id'],
                'car_id' => $car->id,
                'driver_id' => $driverId,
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
                'booking_status' => $confirmed ? 'confirmed' : 'pending',
                'expired_at' => $expiredAt,
                'notes' => $validated['notes'] ?? null,
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $pricing['total'] + $depositAmount,
                'payment_status' => $isVerified ? 'verified' : 'pending',
                'paid_at' => $isVerified ? now() : null,
            ]);

            return ['booking' => $booking];
        });

        if (isset($result['error'])) {
            return back()->withInput()->withErrors($result['error']);
        }

        $booking = $result['booking'];

        $redirect = redirect()->route('admin.rentals.show', $booking)->with('success', 'Booking berhasil dibuat.');

        if ($fineTotal > 0) {
            $redirect->with('warning', 'Perhatian: customer ini masih memiliki tunggakan denda Rp ' . number_format($fineTotal, 0, ',', '.') . '. Ingatkan untuk segera melunasi.');
        }

        return $redirect;
    }

    /**
     * Tampilkan detail booking, pembayaran, serah terima, dan pengembalian.
     */
    public function show(Booking $booking): View
    {
        $booking->load(['user', 'car.category', 'payment', 'carReturn', 'driver']);

        $canReassign = in_array($booking->booking_status, ['pending', 'confirmed'], true);
        $replacementCars = $canReassign ? $booking->replacementCars() : collect();

        $blockingOverdue = null;
        if ($canReassign) {
            $blockingOverdue = Booking::query()
                ->with('user')
                ->overdue()
                ->where('car_id', $booking->car_id)
                ->where('id', '!=', $booking->id)
                ->first();

            if ($blockingOverdue && $booking->start_date->gte(now()->addHours(Booking::OVERDUE_HOLD_HOURS))) {
                $blockingOverdue = null;
            }
        }

        $drivers = Driver::active()->orderBy('name')->get();

        return view('admin.rentals.show', compact('booking', 'replacementCars', 'blockingOverdue', 'drivers'));
    }

    /**
     * Cek apakah mobil boleh diserahkan sekarang (manual tanpa batasan jam realtime).
     */
    private function handoverBlockedReason(Booking $booking): ?string
    {
        $booking->loadMissing('car');

        // ini validasi: cek status mobil dan apakah masih dipakai penyewa sebelumnya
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
        // ini validasi: pastikan status booking confirmed sebelum serah terima
        if ($booking->booking_status !== 'confirmed') {
            return back()->with('error', 'Serah terima hanya dapat dilakukan untuk booking berstatus Confirmed.');
        }

        // ini validasi: cek apakah unit siap diserahkan
        if ($reason = $this->handoverBlockedReason($booking)) {
            return back()->with('error', $reason);
        }

        $booking->loadMissing('payment');
        $payment = $booking->payment;
        $isCashPending = $payment && $payment->isCash() && $payment->payment_status !== 'verified';

        // ini validasi: pastikan pembayaran non-tunai sudah diverifikasi
        if ($payment && ! $isCashPending && $payment->payment_status !== 'verified') {
            return back()->with('error', 'Pembayaran belum terverifikasi. Verifikasi pembayaran terlebih dahulu sebelum serah terima.');
        }

        if ($booking->with_driver && ! $request->filled('driver_id') && $booking->driver_id) {
            $request->merge(['driver_id' => $booking->driver_id]);
        }

        // ini validasi: input form serah terima unit (sopir, foto serah terima, odometer awal, BBM awal)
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

            // ini validasi: pastikan sopir tidak berstatus inactive dan tidak bentrok jadwal
            if ($driver && $driver->status === 'inactive') {
                return back()->with('error', "Driver {$driver->name} berstatus inactive dan tidak dapat ditugaskan.");
            }

            if (Booking::driverHasConflict($driverId, $booking->start_date, $booking->end_date, $booking->id)) {
                return back()->with('error', "Driver {$driver?->name} sudah terjadwal pada booking lain di rentang waktu sewa ini.");
            }
        }

        $handoverPhoto = $request->hasFile('handover_photo')
            ? PublicStorageService::store($request->file('handover_photo'), 'handovers')
            : $booking->handover_photo;

        DB::transaction(function () use ($booking, $driverId, $handoverPhoto, $validated, $isCashPending, $payment): void {
            $update = [
                'booking_status' => 'ongoing',
                'driver_id' => $driverId,
                'handover_photo' => $handoverPhoto,
                'odometer_start' => $validated['odometer_start'],
                'fuel_level_start' => $validated['fuel_level_start'],
            ];

            if ($isCashPending) {
                $payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => now(),
                ]);

                if ((float) $booking->deposit_amount > 0) {
                    $update['deposit_status'] = 'held';
                }
            }

            $booking->update($update);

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

        if ($isCashPending) {
            \App\Models\AdminActivityLog::log('payment.cash_received', $payment, "Pembayaran tunai booking #{$booking->id} diterima saat serah terima unit.");

            return back()->with('success', 'Pembayaran tunai diterima dan mobil berhasil diserahkan. Status sewa kini Ongoing.');
        }

        return back()->with('success', 'Mobil berhasil diserahkan. Status sewa kini Ongoing.');
    }

    /**
     * Pemeriksaan pengembalian manual: dapat dilakukan kapan saja dengan waktu minimal jam sekarang ke depan.
     */
    public function returnCar(Request $request, Booking $booking): RedirectResponse
    {
        // ini validasi: pastikan booking berstatus confirmed atau ongoing sebelum pengembalian
        if (! in_array($booking->booking_status, ['confirmed', 'ongoing'], true)) {
            return back()->with('error', 'Pengembalian hanya berlaku untuk booking berstatus Confirmed atau Ongoing.');
        }

        // ini validasi: input form pengembalian mobil (tanggal kembali, kondisi, denda, odometer akhir, BBM akhir, foto bukti kerusakan)
        $validated = $request->validate([
            'actual_return_date' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(2)->toDateTimeString()],
            'condition_description' => ['required', 'string', 'max:1000'],
            'denda_kerusakan' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'catatan_kerusakan' => ['nullable', Rule::requiredIf(fn () => (float) $request->input('denda_kerusakan') > 0), 'string', 'max:1000'],
            'deposit_refunded' => ['nullable', 'numeric', 'min:0', 'max:' . (float) $booking->deposit_amount],
            'odometer_end' => ['required', 'integer', 'min:' . (int) ($booking->odometer_start ?? 0)],
            'fuel_level_end' => ['required', 'in:full,3/4,1/2,1/4,empty'],
            'return_photo' => [Rule::requiredIf(fn () => (float) $request->input('denda_kerusakan') > 0), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'actual_return_date.required' => 'Tanggal pengembalian aktual wajib diisi.',
            'actual_return_date.after_or_equal' => 'Waktu pengembalian tidak boleh kemarin atau jam yang sudah lewat. Harus jam sekarang ke depan.',
            'condition_description.required' => 'Deskripsi kondisi mobil wajib diisi.',
            'catatan_kerusakan.required' => 'Keterangan kerusakan wajib diisi jika ada denda kerusakan.',
            'odometer_end.required' => 'Odometer akhir wajib diisi.',
            'odometer_end.min' => 'Odometer akhir tidak boleh lebih kecil dari odometer awal (' . (int) ($booking->odometer_start ?? 0) . ' km).',
            'fuel_level_end.required' => 'Level BBM akhir wajib dipilih.',
            'return_photo.required' => 'Foto bukti pengembalian wajib diunggah jika ada denda kerusakan.',
        ]);

        // Denda keterlambatan dihitung dari selisih actual_return_date terhadap end_date.
        $actual = Carbon::parse($validated['actual_return_date']);
        ['late_days' => $lateDays, 'late_fee' => $lateFee] = $booking->loadMissing(['car', 'payment'])->calculateLateFee($actual);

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

            if ($booking->payment && $booking->payment->isCash() && $booking->payment->payment_status !== 'verified') {
                $booking->payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => now(),
                ]);
            }

            if ($booking->deposit_amount > 0) {
                $booking->update([
                    'deposit_status' => $depositRefunded > 0 ? 'refunded' : 'forfeited',
                ]);
            } else {
                $booking->update(['deposit_status' => 'refunded']);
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

            try {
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
        // ini validasi: input perubahan status booking manual
        $validated = $request->validate([
            'booking_status' => ['required', 'in:confirmed,ongoing,cancelled'],
        ]);

        $target = $validated['booking_status'];
        $allowed = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['ongoing', 'cancelled'],
        ];

        // ini validasi: cek urutan perubahan status yang diizinkan dan syarat pembayaran/ongkos antar/sopir
        if (! in_array($target, $allowed[$booking->booking_status] ?? [], true)) {
            return back()->with('error', 'Perubahan status tidak diizinkan. Pengembalian harus diproses lewat form Pengembalian.');
        }

        if ($booking->isAwaitingDeliveryFee() && $target !== 'cancelled') {
            return back()->with('error', 'Ongkos antar belum dikonfirmasi. Input ongkos antar terlebih dahulu.');
        }

        $booking->loadMissing('payment');
        $payment = $booking->payment;
        $isCash = $payment?->isCash() ?? false;

        if ($target === 'ongoing' && $isCash && $payment->payment_status !== 'verified') {
            return back()->with('error', 'Booking tunai harus diserahkan lewat tombol "Terima Pembayaran Tunai & Serah Terima Unit".');
        }

        if ($target === 'ongoing' && ($reason = $this->handoverBlockedReason($booking))) {
            return back()->with('error', $reason);
        }

        if ($target === 'ongoing' && $booking->with_driver) {
            return back()->with('error', 'Booking dengan sopir harus diserahkan lewat form Serah Terima agar sopir dipilih.');
        }

        DB::transaction(function () use ($booking, $target, $isCash): void {
            $booking->update([
                'booking_status' => $target,
                'expired_at' => $target === 'confirmed' ? null : $booking->expired_at,
                'deposit_status' => $target === 'confirmed' && ! $isCash && $booking->deposit_amount > 0 ? 'held' : $booking->deposit_status,
            ]);

            if ($target === 'confirmed' && ! $isCash && $booking->payment && $booking->payment->payment_status === 'pending') {
                $booking->payment->update([
                    'payment_status' => 'verified',
                    'paid_at' => $booking->payment->paid_at ?? now(),
                ]);
            }

            if ($target === 'ongoing') {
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
     */
    public function setDeliveryFee(Request $request, Booking $booking): RedirectResponse
    {
        // ini validasi: input nominal ongkos antar luar Jabodetabek
        $validated = $request->validate([
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ], [
            'delivery_fee.required' => 'Nominal ongkos antar wajib diisi.',
        ]);

        // ini validasi: pastikan booking merupakan antar luar Jabodetabek dan masih pending
        if ($booking->pickup_type !== 'delivery' || $booking->delivery_area !== DeliveryFeeService::AREA_OUTSIDE) {
            return back()->with('error', 'Ongkos manual hanya untuk pengantaran ke luar Jabodetabek.');
        }

        if ($booking->booking_status !== 'pending' || $booking->payment?->payment_status === 'verified') {
            return back()->with('error', 'Ongkos antar tidak dapat diubah karena booking sudah dikonfirmasi/dibayar atau dibatalkan.');
        }

        $newFee = (float) $validated['delivery_fee'];

        DB::transaction(function () use ($booking, $newFee): void {
            $baseTotal = (float) $booking->total_price - (float) $booking->delivery_fee;
            $newTotal = $baseTotal + $newFee;

            $booking->update([
                'delivery_fee' => $newFee,
                'delivery_fee_status' => 'confirmed',
                'total_price' => $newTotal,
                'payment_deadline' => now()->addMinutes((int) Setting::get('payment_deadline_minutes')),
            ]);

            $booking->payment?->update(['amount' => $newTotal + (float) $booking->deposit_amount]);
        });

        try {
            $booking->user?->notify(new \App\Notifications\BookingStatusNotification(
                'Ongkos Antar Dikonfirmasi',
                'Ongkos antar booking #' . $booking->id . ' ditetapkan Rp ' . number_format($newFee, 0, ',', '.') . '. Silakan selesaikan pembayaran sebelum ' . $booking->fresh()->payment_deadline->format('d M Y H:i') . '.',
                route('customer.rentals.show', $booking),
                'info'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        \App\Models\AdminActivityLog::log('booking.delivery_fee_set', $booking, "Ongkos antar booking #{$booking->id} ditetapkan Rp " . number_format($newFee, 0, ',', '.') . '.');

        return back()->with('success', 'Ongkos antar ditetapkan. Customer kini dapat melakukan pembayaran.');
    }

    /**
     * Batalkan booking oleh admin/petugas.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        // ini validasi: input alasan pembatalan
        $validated = $request->validate([
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        // ini validasi: pastikan booking masih bisa dibatalkan & syarat pembatalan saat ongoing terpenuhi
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
            $message = $wasOngoing
                ? "Permintaan pembatalan untuk booking #{$booking->id} telah dikonfirmasi (status: cancelled, uang booking tidak kembali)."
                : "Booking #{$booking->id} dibatalkan oleh admin.";

            try {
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
        // ini validasi: pastikan booking berstatus confirmed atau ongoing sebelum reschedule
        if (! in_array($booking->booking_status, ['confirmed', 'ongoing'], true)) {
            return back()->with('error', 'Reschedule hanya dapat dilakukan untuk booking berstatus Confirmed atau Ongoing.');
        }

        $startRule = $booking->booking_status === 'confirmed'
            ? ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toDateTimeString()]
            : ['required', 'date'];

        // ini validasi: input tanggal mulai dan tanggal selesai baru untuk reschedule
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

        // ini validasi: cek bentrok jadwal mobil baru
        if (Booking::hasDateConflict($booking->car_id, $newStart, $newEnd, $booking->id)) {
            return back()->with('error', 'Jadwal baru bentrok dengan booking lain untuk mobil ini.');
        }

        $newDriverId = $booking->driver_id;
        if ($booking->with_driver) {
            $driverBusy = $booking->driver_id && Booking::driverHasConflict($booking->driver_id, $newStart, $newEnd, $booking->id);

            if (! $booking->driver_id || $driverBusy) {
                [$altDriver, $driverError] = Booking::pickAvailableDriver($newStart, $newEnd, $booking->id);

                // ini validasi: pastikan sopir tersedia untuk jadwal baru
                if (! $altDriver) {
                    return back()->with('error', 'Jadwal baru bentrok dengan jadwal sopir. ' . $driverError);
                }

                $newDriverId = $altDriver->id;
            }
        }

        $pricing = Booking::calculatePricing(
            $booking->car,
            $newStart->toDateTimeString(),
            $newEnd->toDateTimeString(),
            (bool) $booking->with_driver
        );

        $newTotalPrice = (float) $pricing['total'] + (float) $booking->delivery_fee;
        $totalChanged = abs((float) $booking->total_price - $newTotalPrice) > 0.01;

        // ini validasi: cegah reschedule jika pembayaran sudah terverifikasi tetapi total biaya berubah
        if ($booking->payment && $booking->payment->payment_status === 'verified' && $totalChanged) {
            return back()->with('error', 'Pembayaran sudah diverifikasi, tidak dapat reschedule jika total biaya berubah.');
        }

        DB::transaction(function () use ($booking, $newStart, $newEnd, $pricing, $newTotalPrice, $newDriverId): void {
            $noteAppend = '[RESCHEDULE ' . now()->format('d/m/Y H:i') . '] Jadwal diubah ke ' . $newStart->format('d M Y H:i') . ' - ' . $newEnd->format('d M Y H:i') . '.';
            $updatedNotes = trim(($booking->notes ? $booking->notes . "\n" : '') . $noteAppend);

            $booking->update([
                'start_date' => $newStart,
                'end_date' => $newEnd,
                'total_days' => $pricing['days'],
                'driver_id' => $newDriverId,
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

    /**
     * Ganti Unit Pengganti (Reassign Car).
     */
    public function reassignCar(Request $request, Booking $booking): RedirectResponse
    {
        // ini validasi: input pemilihan unit mobil pengganti
        $validated = $request->validate([
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
        ], [
            'car_id.required' => 'Pilih mobil pengganti terlebih dahulu.',
        ]);

        $result = DB::transaction(function () use ($booking, $validated) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();

            // ini validasi: cek status booking, ketersediaan mobil pengganti, bukan mobil yang sama, dan bebas bentrok jadwal
            if (! $locked || ! in_array($locked->booking_status, ['pending', 'confirmed'], true)) {
                return ['error' => 'Unit pengganti hanya dapat dipilih untuk booking berstatus Pending atau Confirmed.'];
            }

            $oldCar = Car::withTrashed()->find($locked->car_id);
            $newCar = Car::whereKey($validated['car_id'])->lockForUpdate()->first();

            if (! $newCar || $newCar->status !== 'available') {
                return ['error' => 'Mobil pengganti sedang tidak tersedia.'];
            }

            if ($newCar->id === $locked->car_id) {
                return ['error' => 'Pilih mobil yang berbeda dari unit saat ini.'];
            }

            if (Booking::hasDateConflict($newCar->id, $locked->start_date, $locked->end_date, $locked->id)) {
                return ['error' => 'Mobil pengganti ternyata sudah terpakai pada jadwal tersebut. Pilih unit lain.'];
            }

            $oldName = $oldCar ? trim($oldCar->brand . ' ' . $oldCar->name) . ' (' . $oldCar->plate_number . ')' : 'unit sebelumnya';
            $newName = trim($newCar->brand . ' ' . $newCar->name) . ' (' . $newCar->plate_number . ')';

            $note = '[UNIT PENGGANTI ' . now()->format('d/m/Y H:i') . '] ' . $oldName . ' diganti ke ' . $newName . '.';

            $locked->update([
                'car_id' => $newCar->id,
                'notes' => trim(($locked->notes ? $locked->notes . "\n" : '') . $note),
            ]);

            return ['booking' => $locked, 'old' => $oldName, 'new' => $newName];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        /** @var Booking $updated */
        $updated = $result['booking'];

        $updated->loadMissing('user');
        try {
            $updated->user?->notify(new \App\Notifications\BookingStatusNotification(
                'Unit Mobil Diganti',
                "Unit untuk booking #{$updated->id} diganti dari {$result['old']} ke {$result['new']} dengan jadwal dan harga yang sama.",
                route('customer.rentals.show', $updated),
                'info'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        \App\Models\AdminActivityLog::log('booking.car_reassigned', $updated, "Booking #{$updated->id}: {$result['old']} diganti ke {$result['new']}.");

        return back()->with('success', "Unit berhasil diganti ke {$result['new']}.");
    }
}
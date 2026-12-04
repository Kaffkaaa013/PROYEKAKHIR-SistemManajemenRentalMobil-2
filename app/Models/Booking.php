<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bookings';

    /**
     * Mobil yang telat dikembalikan (ongoing melewati end_date) tetap dianggap terkunci
     * sampai sekian jam ke depan, sehingga booking baru tidak menabrak unit fisik yang belum kembali.
     */
    public const OVERDUE_HOLD_HOURS = 24;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'user_id',
        'car_id',
        'driver_id',
        'borrower_name',
        'borrower_phone',
        'start_date',
        'end_date',
        'total_days',
        'with_driver',
        'pickup_type',
        'pickup_location',
        'delivery_address',
        'delivery_area',
        'delivery_zone',
        'delivery_fee_status',
        'denda_per_hari',
        'late_fee_accepted_at',
        'driver_fee',
        'delivery_fee',
        'total_price',
        'deposit_amount',
        'deposit_status',
        'ktp_image',
        'sim_image',
        'handover_photo',
        'odometer_start',
        'fuel_level_start',
        'handover_acknowledged_at',
        'handover_dispute_note',
        'cancel_requested_at',
        'cancel_request_note',
        'cancelled_reason',
        'booking_status',
        'expired_at',
        'payment_deadline', // alias lama -> expired_at (lihat paymentDeadline())
        'notes',
        'terms_accepted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'total_days' => 'integer',
            'with_driver' => 'boolean',
            'driver_fee' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total_price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'expired_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'late_fee_accepted_at' => 'datetime',
            'handover_acknowledged_at' => 'datetime',
            'cancel_requested_at' => 'datetime',
            'denda_per_hari' => 'decimal:2',
        ];
    }

    /** Booking yang pembayarannya terverifikasi dan tidak dibatalkan. */
    public function scopePaidAndNotCancelled($query)
    {
        return $query->where('booking_status', '!=', 'cancelled')
            ->whereHas('payment', fn ($p) => $p->where('payment_status', 'verified'));
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    protected static function booted(): void
    {
        static::created(function (Booking $booking): void {
            if (! $booking->invoice_number) {
                $booking->updateQuietly([
                    'invoice_number' => 'INV-' . ($booking->created_at ?? now())->format('Ym') . '-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function getDisplayInvoiceNumberAttribute(): string
    {
        if ($this->invoice_number) {
            return $this->invoice_number;
        }

        return 'INV-' . ($this->created_at ?? now())->format('Ym') . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Customer who made the booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Booked car.
     *
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        // withTrashed: riwayat transaksi tetap valid walau mobil sudah di-soft delete.
        return $this->belongsTo(Car::class)->withTrashed();
    }

    /**
     * Payment record for this booking.
     *
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Return record for this booking.
     *
     * @return HasOne<CarReturn, $this>
     */
    public function carReturn(): HasOne
    {
        return $this->hasOne(CarReturn::class, 'booking_id');
    }

    /**
     * Review for this booking.
     *
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Hitung jumlah hari sewa dari tanggal+jam (dibulatkan ke atas per 24 jam, minimal 1 hari).
     */
    public static function calculateDays(string $startDate, string $endDate): int
    {
        $minutes = abs(Carbon::parse($startDate)->diffInMinutes(Carbon::parse($endDate)));

        return max(1, (int) ceil($minutes / 1440));
    }

    /**
     * Rincian biaya yang dihitung server (sumber kebenaran, bukan dari input klien).
     *
     * @return array{days:int, car_total:float, driver_fee:float, total:float}
     */
    public static function calculatePricing(Car $car, string $startDate, string $endDate, bool $withDriver): array
    {
        $days = static::calculateDays($startDate, $endDate);
        $carTotal = $days * (float) $car->price_per_day;
        $driverFee = $withDriver ? $days * (float) Setting::get('driver_fee_per_day') : 0.0;

        return [
            'days' => $days,
            'car_total' => $carTotal,
            'driver_fee' => $driverFee,
            'total' => $carTotal + $driverFee,
        ];
    }

    /**
     * Alias kompatibilitas: `payment_deadline` kini disimpan di kolom `expired_at`.
     */
    protected function paymentDeadline(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->expired_at,
            set: fn ($value) => ['expired_at' => $value],
        );
    }

    /**
     * Booking ongoing yang melewati end_date dan belum dikembalikan.
     */
    public function isOverdue(): bool
    {
        return $this->booking_status === 'ongoing' && $this->end_date !== null && $this->end_date->lt(now());
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }

    /**
     * Status untuk ditampilkan: `overdue` adalah turunan dari ongoing yang telat (bukan nilai di database).
     */
    public function getDisplayStatusAttribute(): string
    {
        return $this->isOverdue() ? 'overdue' : (string) $this->booking_status;
    }

    public function scopeOverdue($query)
    {
        return $query->where('booking_status', 'ongoing')->where('end_date', '<', now());
    }

    /**
     * Scope jadwal aktif: mengecualikan booking cancelled/completed dan pending yang sudah melewati expired_at.
     * Dengan begitu pesanan pending yang kedaluwarsa otomatis melepas kunci jadwal mobil dan sopir,
     * walau cron belum sempat membatalkannya.
     */
    public function scopeActiveSchedule($query)
    {
        return $query->whereIn('booking_status', ['pending', 'confirmed', 'ongoing'])
            ->where(function ($pendingQ) {
                $pendingQ->where('booking_status', '!=', 'pending')
                    ->orWhereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            });
    }

    /**
     * Booking yang rentang waktunya bertabrakan dengan [$start, $end):
     * (ExistingStart < NewEnd) AND (ExistingEnd > NewStart).
     * Booking ongoing yang sudah telat (overdue) dianggap masih menahan unit/sopir
     * sampai OVERDUE_HOLD_HOURS ke depan karena fisiknya belum kembali.
     */
    public function scopeOverlapping($query, \DateTimeInterface $start, \DateTimeInterface $end)
    {
        $start = Carbon::instance($start);
        $end = Carbon::instance($end);
        $holdUntil = now()->addHours(self::OVERDUE_HOLD_HOURS);

        return $query->where('start_date', '<', $end)
            ->where(function ($q) use ($start, $holdUntil) {
                $q->where('end_date', '>', $start);

                if ($holdUntil->gt($start)) {
                    $q->orWhere(function ($overdue) {
                        $overdue->where('booking_status', 'ongoing')->where('end_date', '<=', now());
                    });
                }
            });
    }

    /**
     * Periksa apakah mobil sudah dipesan pada rentang waktu yang bertabrakan.
     */
    public static function hasDateConflict(int $carId, string|\DateTimeInterface $startDate, string|\DateTimeInterface $endDate, ?int $ignoreBookingId = null): bool
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Tanggal kembali tidak boleh lebih awal dari tanggal ambil.
        if ($end->lte($start)) {
            return true;
        }

        return static::query()
            ->where('car_id', $carId)
            ->activeSchedule()
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->overlapping($start, $end)
            ->exists();
    }

    /**
     * Apakah sopir sudah dijadwalkan pada booking aktif lain di rentang waktu tersebut?
     */
    public static function driverHasConflict(int $driverId, string|\DateTimeInterface $startDate, string|\DateTimeInterface $endDate, ?int $ignoreBookingId = null): bool
    {
        return static::query()
            ->where('driver_id', $driverId)
            ->activeSchedule()
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->overlapping(Carbon::parse($startDate), Carbon::parse($endDate))
            ->exists();
    }

    /**
     * Pilih sopir aktif yang kosong pada rentang waktu sewa.
     *
     * @return array{0: ?Driver, 1: ?string} [sopir, pesan error]
     */
    public static function pickAvailableDriver(string|\DateTimeInterface $startDate, string|\DateTimeInterface $endDate, ?int $ignoreBookingId = null, bool $lock = false, ?int $preferDriverId = null): array
    {
        $query = Driver::active()->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $drivers = $query->get();

        if ($drivers->isEmpty()) {
            return [null, 'Layanan dengan sopir belum tersedia karena belum ada data sopir yang aktif. Pilih layanan Lepas Kunci atau hubungi admin.'];
        }

        if ($preferDriverId) {
            $drivers = $drivers->sortBy(fn (Driver $d) => $d->id === $preferDriverId ? 0 : 1)->values();
        }

        $free = $drivers->first(fn (Driver $d) => ! static::driverHasConflict($d->id, $startDate, $endDate, $ignoreBookingId));

        if (! $free) {
            return [null, 'Semua sopir sudah terjadwal pada rentang waktu tersebut. Pilih waktu lain atau gunakan layanan Lepas Kunci.'];
        }

        return [$free, null];
    }

    /**
     * Mobil lain yang benar-benar kosong pada jadwal booking ini (kandidat Unit Pengganti / Reassign Car).
     * Mobil sejenis (kategori sama) ditampilkan lebih dulu.
     *
     * @return Collection<int, Car>
     */
    public function replacementCars(): Collection
    {
        return Car::query()
            ->with('category')
            ->where('status', 'available')
            ->where('id', '!=', $this->car_id)
            ->orderBy('brand')
            ->orderBy('name')
            ->get()
            ->filter(fn (Car $car) => ! static::hasDateConflict($car->id, $this->start_date, $this->end_date, $this->id))
            ->sortBy(fn (Car $car) => $car->category_id === $this->car?->category_id ? 0 : 1)
            ->values();
    }

    /**
     * Konflik estafet: Penyewa A telat mengembalikan (overdue) sementara Penyewa B sudah menunggu
     * (pending/confirmed) pada mobil yang sama pada rentang keterlambatan atau besoknya.
     *
     * @return Collection<int, array{overdue: Booking, next: Collection<int, Booking>}>
     */
    public static function overdueConflicts(): Collection
    {
        $holdUntil = now()->addHours(self::OVERDUE_HOLD_HOURS);

        return static::query()
            ->with(['user', 'car'])
            ->overdue()
            ->get()
            ->map(function (Booking $overdue) use ($holdUntil): array {
                $next = static::query()
                    ->with(['user', 'car'])
                    ->where('car_id', $overdue->car_id)
                    ->where('id', '!=', $overdue->id)
                    ->activeSchedule()
                    ->whereIn('booking_status', ['pending', 'confirmed'])
                    ->where('start_date', '<', $holdUntil)
                    ->where('end_date', '>', now())
                    ->orderBy('start_date')
                    ->get();

                return ['overdue' => $overdue, 'next' => $next];
            })
            ->filter(fn (array $row) => $row['next']->isNotEmpty())
            ->values();
    }

    /**
     * Ongkos antar luar Jabodetabek masih menunggu input Admin (pembayaran belum boleh dilakukan).
     */
    public function isAwaitingDeliveryFee(): bool
    {
        return $this->delivery_fee_status === 'pending';
    }

    /**
     * Posisi pembayaran untuk ditampilkan ke customer/admin:
     * none | awaiting_fee | verified | cash_awaiting_admin | cash_pay_at_pickup | rejected | awaiting_verification | unpaid
     */
    public function paymentStage(): string
    {
        $payment = $this->payment;

        if (! $payment) {
            return 'none';
        }

        if ($payment->payment_status === 'verified') {
            return 'verified';
        }

        if ($this->isAwaitingDeliveryFee()) {
            return 'awaiting_fee';
        }

        if ($payment->isCash()) {
            return $this->booking_status === 'pending' ? 'cash_awaiting_admin' : 'cash_pay_at_pickup';
        }

        if ($payment->payment_status === 'rejected') {
            return 'rejected';
        }

        return $payment->proof_image ? 'awaiting_verification' : 'unpaid';
    }

    /**
     * Invoice final boleh dilihat setelah pembayaran terverifikasi atau sewa selesai (completed).
     */
    public function canViewInvoice(): bool
    {
        return $this->booking_status === 'completed'
            || $this->payment?->payment_status === 'verified';
    }

    /**
     * Hitung denda keterlambatan di server: selisih waktu (dibulatkan ke atas per 24 jam, dihitung dalam detik
     * agar tidak ada pembulatan semu dari pecahan menit) antara batas kembali dan waktu pengembalian aktual
     * dikalikan tarif denda per hari. Tarif yang disetujui customer saat memesan dipakai lebih dulu;
     * jika tidak ada, tarif mobil saat ini.
     *
     * @return array{late_days:int, late_fee:float, rate:float}
     */
    public function calculateLateFee(Carbon $actualReturn): array
    {
        $rate = (float) $this->denda_per_hari;
        if ($rate <= 0) {
            $rate = $this->car ? $this->car->lateFeePerDay() : (float) Setting::get('late_fee_per_day');
        }

        $lateSeconds = $actualReturn->getTimestamp() - $this->end_date->getTimestamp();

        if ($lateSeconds <= 0) {
            return ['late_days' => 0, 'late_fee' => 0.0, 'rate' => $rate];
        }

        $lateDays = max(1, (int) ceil($lateSeconds / 86400));

        return ['late_days' => $lateDays, 'late_fee' => $lateDays * $rate, 'rate' => $rate];
    }

    /**
     * Apakah batas waktu (expired_at) sudah lewat dan booking pending belum dibayar/dikonfirmasi?
     * Booking dengan ongkos antar yang menunggu Admin tidak pernah kedaluwarsa (expired_at belum berjalan).
     */
    public function isPaymentExpired(): bool
    {
        if ($this->booking_status !== 'pending' || $this->isAwaitingDeliveryFee() || ! $this->expired_at || $this->expired_at->isFuture()) {
            return false;
        }

        return $this->payment?->payment_status !== 'verified';
    }

    /**
     * Batalkan otomatis semua booking pending yang melewati expired_at, sehingga kunci jadwal
     * mobil & sopir terlepas. Dipanggil oleh scheduler (bookings:expire), endpoint cron, dan secara "lazy" di halaman terkait.
     *
     * @return int jumlah booking yang dibatalkan
     */
    public static function expireOverdue(): int
    {
        $count = 0;

        static::query()
            ->where('booking_status', 'pending')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', now())
            ->get()
            ->each(function (Booking $candidate) use (&$count): void {
                $expiredBooking = DB::transaction(function () use ($candidate): ?Booking {
                    $booking = static::whereKey($candidate->id)->lockForUpdate()->first();

                    if (! $booking || $booking->booking_status !== 'pending') {
                        return null;
                    }

                    $booking->load('payment');

                    if (! $booking->isPaymentExpired()) {
                        return null;
                    }

                    $booking->update([
                        'booking_status' => 'cancelled',
                        'cancelled_reason' => 'Dibatalkan otomatis: melewati batas waktu konfirmasi/pembayaran.',
                    ]);

                    if ($booking->payment && $booking->payment->payment_status !== 'verified') {
                        $booking->payment->update(['payment_status' => 'rejected']);
                    }

                    return $booking;
                });

                if (! $expiredBooking) {
                    return;
                }

                $count++;

                try {
                    $expiredBooking->user?->notify(new \App\Notifications\BookingStatusNotification(
                        'Booking Dibatalkan Otomatis',
                        "Booking #{$expiredBooking->id} dibatalkan otomatis karena melewati batas waktu pembayaran/konfirmasi.",
                        route('customer.rentals.show', $expiredBooking),
                        'warning'
                    ));
                } catch (\Throwable) {
                    // Notifikasi bersifat pelengkap; kegagalan tidak boleh menggagalkan auto-cancel.
                }
            });

        return $count;
    }
}

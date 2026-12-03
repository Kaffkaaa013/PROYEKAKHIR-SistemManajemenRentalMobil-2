<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'payment_deadline',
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
            'payment_deadline' => 'datetime',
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
     * Scope jadwal aktif: mengecualikan booking cancelled/completed dan pending yang sudah kedaluwarsa.
     */
    public function scopeActiveSchedule($query)
    {
        return $query->whereIn('booking_status', ['pending', 'confirmed', 'ongoing'])
            ->where(function ($pendingQ) {
                $pendingQ->where('booking_status', '!=', 'pending')
                    ->orWhereNull('payment_deadline')
                    ->orWhere('payment_deadline', '>', now());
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
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start)
            ->exists();
    }

    /**
     * Ongkos antar luar Jabodetabek masih menunggu input Admin (pembayaran belum boleh dilakukan).
     */
    public function isAwaitingDeliveryFee(): bool
    {
        return $this->delivery_fee_status === 'pending';
    }

    /**
     * Hitung denda keterlambatan di server: selisih hari (dibulatkan ke atas per 24 jam)
     * antara batas kembali dan waktu pengembalian aktual x tarif denda per hari mobil.
     * Tarif yang disetujui customer saat memesan dipakai lebih dulu; jika tidak ada, tarif mobil saat ini.
     *
     * @return array{late_days:int, late_fee:float, rate:float}
     */
    public function calculateLateFee(Carbon $actualReturn): array
    {
        $rate = (float) $this->denda_per_hari;
        if ($rate <= 0) {
            $rate = $this->car ? $this->car->lateFeePerDay() : (float) Setting::get('late_fee_per_day');
        }

        if (! $actualReturn->gt($this->end_date)) {
            return ['late_days' => 0, 'late_fee' => 0.0, 'rate' => $rate];
        }

        $lateMinutes = $this->end_date->diffInMinutes($actualReturn, true);
        $lateDays = max(1, (int) ceil($lateMinutes / 1440));

        return ['late_days' => $lateDays, 'late_fee' => $lateDays * $rate, 'rate' => $rate];
    }

    /**
     * Apakah tenggat pembayaran sudah lewat dan booking belum punya pembayaran yang layak diproses?
     * Booking yang bukti bayarnya sedang menunggu verifikasi petugas tidak dibatalkan otomatis.
     */
    public function isPaymentExpired(): bool
    {
        if ($this->booking_status !== 'pending' || $this->isAwaitingDeliveryFee() || ! $this->payment_deadline || $this->payment_deadline->isFuture()) {
            return false;
        }

        $payment = $this->payment;

        if (! $payment) {
            return true;
        }

        if ($payment->payment_status === 'verified') {
            return false;
        }

        // bukti sudah diunggah & belum ditolak -> biarkan petugas memverifikasi
        return ! ($payment->payment_status === 'pending' && $payment->proof_image);
    }

    /**
     * Batalkan otomatis semua booking pending yang melewati tenggat bayar.
     * Dipanggil oleh scheduler (bookings:expire) dan secara "lazy" di halaman terkait.
     *
     * @return int jumlah booking yang dibatalkan
     */
    public static function expireOverdue(): int
    {
        $count = 0;

        static::query()
            ->with('payment')
            ->where('booking_status', 'pending')
            ->whereNotNull('payment_deadline')
            ->where('payment_deadline', '<', now())
            ->get()
            ->each(function (Booking $booking) use (&$count): void {
                if (! $booking->isPaymentExpired()) {
                    return;
                }

                $booking->update(['booking_status' => 'cancelled']);

                if ($booking->payment && $booking->payment->payment_status !== 'verified') {
                    $booking->payment->update(['payment_status' => 'rejected']);
                }

                $count++;
            });

        return $count;
    }
}

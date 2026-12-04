<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cars';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'brand',
        'plate_number',
        'year',
        'transmission',
        'seats',
        'price_per_day',
        'denda_per_hari',
        'image',
        'description',
        'stnk_number',
        'stnk_expiry',
        'tax_due_date',
        'insurance_expiry',
        'next_service_date',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'seats' => 'integer',
            'price_per_day' => 'decimal:2',
            'denda_per_hari' => 'decimal:2',
            'stnk_expiry' => 'date',
            'tax_due_date' => 'date',
            'insurance_expiry' => 'date',
            'next_service_date' => 'date',
        ];
    }

    public function hasExpiredDocuments(): bool
    {
        return count($this->expiredDocumentsList()) > 0;
    }

    /**
     * @return list<string>
     */
    public function expiredDocumentsList(): array
    {
        $expired = [];
        $today = now()->startOfDay();

        if ($this->stnk_expiry && $this->stnk_expiry->lt($today)) {
            $expired[] = 'STNK expired';
        }
        if ($this->tax_due_date && $this->tax_due_date->lt($today)) {
            $expired[] = 'Pajak expired';
        }
        if ($this->insurance_expiry && $this->insurance_expiry->lt($today)) {
            $expired[] = 'Asuransi expired';
        }
        if ($this->next_service_date && $this->next_service_date->lt($today)) {
            $expired[] = 'Servis terlambat';
        }

        return $expired;
    }

    /**
     * Get the URL for the car's primary image.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes): string {
                $img = $attributes['image'] ?? null;
                if (! $img) {
                    return asset('storage/cars/avanza.jpg');
                }
                return \App\Services\PublicStorageService::url($img);
            }
        );
    }

    /**
     * Rata-rata rating ulasan (null jika belum ada ulasan).
     * Memakai hasil withAvg() bila tersedia agar tidak menambah query.
     */
    public function averageRating(): ?float
    {
        $avg = $this->reviews_avg_rating ?? $this->reviews()->where('is_visible', true)->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    /**
     * Tarif denda keterlambatan per hari untuk mobil ini.
     * Jika belum diisi (<= 0) memakai tarif cadangan dari pengaturan sistem.
     */
    public function lateFeePerDay(): float
    {
        $rate = (float) $this->denda_per_hari;

        return $rate > 0 ? $rate : (float) Setting::get('late_fee_per_day');
    }

    /**
     * Mobil yang boleh tampil di halaman Customer (hanya yang benar-benar bisa disewa;
     * maintenance & unavailable disembunyikan).
     */
    public function scopeVisibleToCustomers($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * Laporan masalah/servis untuk mobil ini.
     *
     * @return HasMany<CarReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(CarReport::class);
    }

    /**
     * Category of this car.
     *
     * @return BelongsTo<CarCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CarCategory::class, 'category_id');
    }

    /**
     * Additional gallery images of this car.
     *
     * @return HasMany<CarImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class, 'car_id');
    }

    /**
     * Bookings for this car.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Reviews for this car.
     *
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Status yang menandakan unit tidak boleh disewakan (bermasalah / servis / nonaktif).
     */
    public const PROBLEM_STATUSES = ['maintenance', 'unavailable'];

    /**
     * Penghalang untuk menandai mobil sebagai bermasalah (maintenance/unavailable):
     *  - holding : booking ongoing/overdue (unit sedang di tangan customer)
     *  - upcoming: booking pending/confirmed yang belum selesai (harus dipindah ke unit lain atau dibatalkan dulu)
     *
     * @return array{holding: Collection<int, Booking>, upcoming: Collection<int, Booking>}
     */
    public function problemStatusBlockers(): array
    {
        $holding = $this->bookings()
            ->with('user')
            ->where('booking_status', 'ongoing')
            ->orderBy('start_date')
            ->get();

        $upcoming = $this->bookings()
            ->with('user')
            ->activeSchedule()
            ->whereIn('booking_status', ['pending', 'confirmed'])
            ->where('end_date', '>', now())
            ->orderBy('start_date')
            ->get();

        return ['holding' => $holding, 'upcoming' => $upcoming];
    }

    /**
     * Pesan penolakan + daftar pesanan terdampak jika mobil belum boleh ditandai bermasalah; null jika aman.
     *
     * @return array{message: string, bookings: list<array{id:int, label:string, url:string}>}|null
     */
    public function problemStatusRejection(): ?array
    {
        ['holding' => $holding, 'upcoming' => $upcoming] = $this->problemStatusBlockers();

        if ($holding->isEmpty() && $upcoming->isEmpty()) {
            return null;
        }

        $describe = function (Booking $b, string $tag): array {
            $customer = $b->borrower_name ?: ($b->user->name ?? 'Customer');

            return [
                'id' => $b->id,
                'label' => sprintf(
                    '#%d [%s] %s: %s - %s',
                    $b->id,
                    $tag,
                    $customer,
                    $b->start_date->format('d M Y H:i'),
                    $b->end_date->format('d M Y H:i')
                ),
                'url' => route('admin.rentals.show', $b),
            ];
        };

        $items = [];
        foreach ($holding as $b) {
            $items[] = $describe($b, $b->isOverdue() ? 'OVERDUE - sedang di tangan customer' : 'ONGOING - sedang di tangan customer');
        }
        foreach ($upcoming as $b) {
            $items[] = $describe($b, strtoupper($b->booking_status));
        }

        $message = $holding->isNotEmpty()
            ? 'Mobil tidak dapat ditandai bermasalah karena sedang dipakai customer (ongoing/overdue). Tunggu mobil dikembalikan terlebih dahulu.'
            : 'Mobil tidak dapat ditandai bermasalah karena masih punya pesanan aktif mendatang. Pindahkan pesanan ke mobil lain (Ganti Unit Pengganti) atau batalkan terlebih dahulu.';

        if ($holding->isNotEmpty() && $upcoming->isNotEmpty()) {
            $message .= ' Selain itu masih ada pesanan mendatang yang harus dipindahkan/dibatalkan.';
        }

        return ['message' => $message, 'bookings' => $items];
    }

    /**
     * Apakah mobil sedang dipakai (ada booking ongoing) saat ini.
     */
    public function isRentedNow(): bool
    {
        return $this->bookings()->where('booking_status', 'ongoing')->exists();
    }
}

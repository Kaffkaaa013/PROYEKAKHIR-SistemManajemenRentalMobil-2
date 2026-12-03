<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        $avg = $this->reviews_avg_rating ?? $this->reviews()->avg('rating');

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
     * Mobil yang boleh tampil di halaman Customer (Maintenance disembunyikan).
     */
    public function scopeVisibleToCustomers($query)
    {
        return $query->where('status', '!=', 'maintenance');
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
     * Apakah mobil sedang dipakai (ada booking ongoing) saat ini.
     */
    public function isRentedNow(): bool
    {
        return $this->bookings()->where('booking_status', 'ongoing')->exists();
    }
}

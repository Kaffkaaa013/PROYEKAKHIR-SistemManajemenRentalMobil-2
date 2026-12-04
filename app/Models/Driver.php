<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'license_number',
        'status',
        'notes',
        'joined_at',
        'resigned_at',
        'emergency_contact',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'resigned_at' => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Sopir yang masih aktif (tidak resign / inactive).
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'inactive');
    }

    public function activeBookings(): HasMany
    {
        return $this->hasMany(Booking::class)->whereIn('booking_status', ['confirmed', 'ongoing']);
    }
}

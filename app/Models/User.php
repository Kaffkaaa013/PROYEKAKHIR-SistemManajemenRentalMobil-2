<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'is_blacklisted',
        'blacklist_reason',
        'blacklisted_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blacklisted' => 'boolean',
            'blacklisted_at' => 'datetime',
        ];
    }

    /**
     * Check if user is admin.
     */
    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_CUSTOMER = 'customer';

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBlacklisted(): bool
    {
        return (bool) $this->is_blacklisted;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /**
     * Admin atau petugas (pengguna yang mengelola operasional rental).
     */
    public function isStaffOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_STAFF], true);
    }

    /**
     * Nama route dashboard sesuai role.
     */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_STAFF => 'staff.dashboard',
            default => 'customer.dashboard',
        };
    }

    /**
     * Total tunggakan denda di atas nilai ini memblokir pemesanan baru.
     */
    public const FINE_BLOCK_THRESHOLD = 500000;

    /**
     * Total denda berstatus `unpaid` milik customer (sisa tagihan setelah dikurangi yang sudah menutup deposit).
     */
    public function unpaidFineTotal(): float
    {
        return (float) CarReturn::query()
            ->whereHas('booking', fn ($q) => $q->where('user_id', $this->id))
            ->where('fine_status', 'unpaid')
            ->get(['id', 'booking_id', 'total_fine', 'fine_amount_due'])
            ->sum(fn (CarReturn $r) => (float) ((float) $r->fine_amount_due > 0 ? $r->fine_amount_due : $r->total_fine));
    }

    /**
     * Total denda `unpaid` per customer (user_id => total), hanya yang > 0. Satu query untuk banyak customer.
     *
     * @return \Illuminate\Support\Collection<int, float>
     */
    public static function unpaidFineTotalsByUser(): \Illuminate\Support\Collection
    {
        return CarReturn::query()
            ->with('booking:id,user_id')
            ->where('fine_status', 'unpaid')
            ->get(['id', 'booking_id', 'total_fine', 'fine_amount_due'])
            ->groupBy(fn (CarReturn $r) => $r->booking?->user_id)
            ->map(fn ($rows) => (float) $rows->sum(fn (CarReturn $r) => (float) ((float) $r->fine_amount_due > 0 ? $r->fine_amount_due : $r->total_fine)))
            ->filter(fn (float $total) => $total > 0);
    }

    /**
     * Tunggakan denda melebihi batas -> tidak boleh membuat pesanan baru.
     */
    public function isBlockedByFines(?float $total = null): bool
    {
        return ($total ?? $this->unpaidFineTotal()) > self::FINE_BLOCK_THRESHOLD;
    }

    /**
     * Bookings made by this user.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Reviews given by this user.
     *
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}

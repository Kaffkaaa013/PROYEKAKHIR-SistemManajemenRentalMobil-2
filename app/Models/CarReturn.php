<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarReturn extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'returns';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'actual_return_date',
        'condition_description',
        'late_days',
        'late_fee',
        'denda_kerusakan',
        'catatan_kerusakan',
        'total_fine',
        'fine_amount_due',
        'fine_status',
        'fine_payment_method',
        'fine_proof_image',
        'fine_paid_at',
        'return_status',
        'return_photo',
        'odometer_end',
        'fuel_level_end',
        'deposit_refunded',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actual_return_date' => 'datetime',
            'late_days' => 'integer',
            'late_fee' => 'decimal:2',
            'denda_kerusakan' => 'decimal:2',
            'total_fine' => 'decimal:2',
            'fine_amount_due' => 'decimal:2',
            'fine_paid_at' => 'datetime',
        ];
    }

    /**
     * Masih ada denda yang harus dilunasi customer.
     */
    public function hasOutstandingFine(): bool
    {
        return (float) $this->total_fine > 0 && $this->fine_status !== 'paid';
    }

    public function hasFine(): bool
    {
        return (float) $this->total_fine > 0;
    }

    /**
     * Associated booking.
     *
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarReport extends Model
{
    public const ISSUE_TYPES = [
        'kerusakan' => 'Kerusakan / Body',
        'mesin' => 'Mesin / Kelistrikan',
        'servis_berkala' => 'Servis Berkala',
        'kebersihan' => 'Kebersihan / Interior',
        'lainnya' => 'Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'car_id', 'reported_by', 'issue_type', 'description',
        'status', 'resolved_by', 'resolved_at', 'resolution_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }
}

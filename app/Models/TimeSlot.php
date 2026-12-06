<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeSlot extends Model
{
    protected $fillable = [
        'outlet_id',
        'slot_type',
        'slot_date',
        'time_range',
        'quota',
        'booked_count',
        'is_open',
    ];

    protected $casts = [
        'slot_date' => 'date',
        'quota' => 'integer',
        'booked_count' => 'integer',
        'is_open' => 'boolean',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function remainingQuota(): int
    {
        return max(0, $this->quota - $this->booked_count);
    }

    public function isAvailable(): bool
    {
        return $this->is_open && $this->remainingQuota() > 0;
    }
}

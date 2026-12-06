<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoPromo extends Model
{
    protected $fillable = [
        'outlet_id',
        'name',
        'discount_percent',
        'max_discount',
        'min_spend',
        'active_days',
        'is_active',
    ];

    protected $casts = [
        'discount_percent' => 'float',
        'max_discount' => 'integer',
        'min_spend' => 'integer',
        'active_days' => 'array',
        'is_active' => 'boolean',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function dayNames(): array
    {
        $map = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return collect($this->active_days ?? [])
            ->map(fn ($day) => $map[(int) $day] ?? '')
            ->filter()
            ->values()
            ->all();
    }
}

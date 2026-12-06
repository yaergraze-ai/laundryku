<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    protected $fillable = [
        'outlet_id',
        'code',
        'name',
        'description',
        'unit',
        'price',
        'min_qty',
        'estimated_hours',
        'is_pickup_available',
        'is_recommended',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'min_qty' => 'float',
        'estimated_hours' => 'integer',
        'is_pickup_available' => 'boolean',
        'is_recommended' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

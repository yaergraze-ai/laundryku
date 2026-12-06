<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $fillable = [
        'outlet_id',
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_spend',
        'quota_total',
        'quota_used',
        'per_member_limit',
        'first_order_only',
        'can_stack_member_discount',
        'valid_from',
        'valid_until',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'integer',
        'max_discount' => 'integer',
        'min_spend' => 'integer',
        'quota_total' => 'integer',
        'quota_used' => 'integer',
        'per_member_limit' => 'integer',
        'first_order_only' => 'boolean',
        'can_stack_member_discount' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->whereDate('valid_until', '>=', now()->toDateString());
    }
}

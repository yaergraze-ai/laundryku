<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'points_delta',
        'balance_after',
        'description',
    ];

    protected $casts = [
        'points_delta' => 'integer',
        'balance_after' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'earn' => 'Bonus Poin Pesanan',
            'redeem' => 'Penukaran Poin',
            'refund' => 'Pengembalian Poin',
            'referral_bonus' => 'Bonus Referral',
            'admin_adjustment' => 'Penyesuaian Admin',
            default => ucfirst($this->type),
        };
    }
}

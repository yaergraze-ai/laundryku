<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'outlet_id',
        'gateway',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'va_bank',
        'va_number',
        'biller_code',
        'bill_key',
        'qris_url',
        'qris_string',
        'deeplink_url',
        'expires_at',
        'raw_gateway_response',
        'method',
        'amount',
        'status',
        'reference_code',
        'proof_photo_path',
        'rejection_reason',
        'verified_by_user_id',
        'verified_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'raw_gateway_response' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}

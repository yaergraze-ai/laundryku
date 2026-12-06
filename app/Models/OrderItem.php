<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'service_id',
        'service_code',
        'service_name',
        'unit',
        'unit_price',
        'estimated_qty',
        'final_qty',
        'line_total',
    ];

    protected $casts = [
        'unit_price' => 'integer',
        'estimated_qty' => 'float',
        'final_qty' => 'float',
        'line_total' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}

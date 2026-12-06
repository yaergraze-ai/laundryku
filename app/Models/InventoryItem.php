<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    protected $fillable = [
        'outlet_id',
        'name',
        'unit',
        'stock_qty',
        'min_stock_qty',
        'unit_cost',
        'restock_reported_at',
        'restock_reported_by_user_id',
        'restock_report_note',
    ];

    protected $casts = [
        'stock_qty' => 'float',
        'min_stock_qty' => 'float',
        'unit_cost' => 'integer',
        'restock_reported_at' => 'datetime',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function restockReporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restock_reported_by_user_id');
    }

    public function isLowStock(): bool
    {
        return $this->stock_qty <= $this->min_stock_qty;
    }

    public function isRestockReported(): bool
    {
        return $this->restock_reported_at !== null;
    }

    public function shortageQty(): float
    {
        return max(0.0, round($this->min_stock_qty - $this->stock_qty, 2));
    }

    public function formattedQty(?float $val = null): string
    {
        return self::formatNumber($val ?? (float) $this->stock_qty);
    }

    public static function formatNumber(float $val): string
    {
        if (abs($val - round($val)) < 0.001) {
            return number_format((int) round($val), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
    }
}

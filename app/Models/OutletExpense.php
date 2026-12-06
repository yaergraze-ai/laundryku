<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutletExpense extends Model
{
    public const CATEGORIES = [
        'deterjen_parfum' => 'Deterjen & Parfum',
        'listrik_air' => 'Listrik & Air',
        'gaji' => 'Gaji / Insentif',
        'perawatan_mesin' => 'Perawatan Mesin',
        'lainnya' => 'Operasional Lainnya',
    ];

    protected $fillable = [
        'outlet_id',
        'recorded_by_user_id',
        'expense_date',
        'category',
        'description',
        'amount',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'integer',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}

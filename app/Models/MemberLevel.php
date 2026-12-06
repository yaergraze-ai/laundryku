<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberLevel extends Model
{
    protected $fillable = [
        'name',
        'min_cumulative_spend',
        'discount_percent',
        'point_multiplier',
        'perks_summary',
        'sort_order',
    ];

    protected $casts = [
        'min_cumulative_spend' => 'integer',
        'discount_percent' => 'float',
        'point_multiplier' => 'float',
        'sort_order' => 'integer',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'order_id',
        'user_id',
        'outlet_id',
        'rating',
        'tags',
        'comment',
        'photo_path',
        'admin_reply',
        'replied_at',
        'is_published',
    ];

    protected $casts = [
        'rating' => 'integer',
        'tags' => 'array',
        'replied_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function maskedAuthorName(): string
    {
        $name = trim((string) ($this->user?->name ?? 'Pelanggan'));
        $parts = preg_split('/\s+/', $name) ?: [];
        $masked = [];
        foreach ($parts as $part) {
            $len = mb_strlen($part);
            $masked[] = $len <= 2
                ? $part . '**'
                : mb_substr($part, 0, 2) . str_repeat('*', min(5, $len - 2));
        }

        return implode(' ', $masked);
    }
}

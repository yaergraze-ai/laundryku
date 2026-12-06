<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Complaint extends Model
{
    public const RESOLUTION_LABELS = [
        'free_rewash' => 'Cuci ulang gratis',
        'compensation' => 'Ganti rugi tunai',
        'voucher' => 'Voucher kompensasi',
        'rejected' => 'Tolak klaim',
    ];

    public const STATUS_LABELS = [
        'open' => 'Diterima',
        'investigating' => 'Penanganan',
        'resolved' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    protected $fillable = [
        'complaint_code',
        'order_id',
        'user_id',
        'outlet_id',
        'category',
        'description',
        'photo_path',
        'status',
        'resolution_type',
        'claim_amount',
        'escalation_status',
        'resolution_note',
        'resolved_by_user_id',
        'resolved_at',
        'first_responded_at',
    ];

    protected $casts = [
        'claim_amount' => 'integer',
        'resolved_at' => 'datetime',
        'first_responded_at' => 'datetime',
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

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ComplaintMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function codeLabel(): string
    {
        return $this->complaint_code ?: sprintf('KMP-%04d', $this->id);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function resolutionTypeLabel(): string
    {
        return self::RESOLUTION_LABELS[$this->resolution_type] ?? 'Menunggu keputusan';
    }

    public function progressStep(): int
    {
        return match ($this->status) {
            'open' => $this->first_responded_at ? 2 : 1,
            'investigating' => 3,
            'resolved', 'rejected' => 4,
            default => 1,
        };
    }

    public static function generateCode(): string
    {
        $prefix = 'KMP-' . now()->format('ymd') . '-';
        for ($i = 0; $i < 10; $i++) {
            $seq = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $candidate = $prefix . $seq;
            if (! self::where('complaint_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix . Str::upper(Str::random(4));
    }
}

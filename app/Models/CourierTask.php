<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierTask extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Menunggu Kurir',
        'assigned' => 'Ditugaskan',
        'on_the_way' => 'Dalam Perjalanan',
        'completed' => 'Selesai',
        'failed' => 'Gagal / Reschedule',
    ];

    protected $fillable = [
        'order_id',
        'outlet_id',
        'courier_id',
        'task_type',
        'scheduled_date',
        'time_range',
        'status',
        'proof_photo_path',
        'receiver_name',
        'note',
        'cod_collected_amount',
        'failure_reason',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'cod_collected_amount' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function typeLabel(): string
    {
        return $this->task_type === 'pickup' ? 'Jemput' : 'Antar';
    }
}

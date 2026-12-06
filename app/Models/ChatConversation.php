<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    public const CATEGORIES = [
        'umum' => 'Tanya Umum',
        'pesanan' => 'Tanya Pesanan',
        'komplain' => 'Kendala / Komplain',
    ];

    public const STATUS_LABELS = [
        'open' => 'Aktif',
        'resolved' => 'Selesai',
        'archived' => 'Arsip',
    ];

    protected $fillable = [
        'outlet_id',
        'member_id',
        'order_id',
        'assigned_user_id',
        'category',
        'subject',
        'status',
        'unread_for_member',
        'unread_for_panel',
        'last_message_preview',
        'last_message_at',
    ];

    protected $casts = [
        'unread_for_member' => 'integer',
        'unread_for_panel' => 'integer',
        'last_message_at' => 'datetime',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function toSummaryArray(bool $forPanel = false): array
    {
        return [
            'id' => $this->id,
            'outlet_id' => $this->outlet_id,
            'outlet_name' => $this->outlet?->name ?? 'Outlet',
            'member_id' => $this->member_id,
            'member_name' => $this->member?->name ?? 'Pelanggan',
            'member_phone' => $this->member?->phone ?? '-',
            'order_id' => $this->order_id,
            'ticket_code' => $this->order?->ticket_code,
            'order_status_label' => $this->order?->statusLabel(),
            'category' => $this->category,
            'category_label' => $this->categoryLabel(),
            'subject' => $this->subject ?: ($this->order ? "Pesanan {$this->order->ticket_code}" : $this->categoryLabel()),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'assigned_user_id' => $this->assigned_user_id,
            'assignee_name' => $this->assignee?->name,
            'unread_count' => $forPanel ? $this->unread_for_panel : $this->unread_for_member,
            'last_message_preview' => $this->last_message_preview ?: 'Belum ada pesan',
            'last_message_time' => $this->last_message_at?->format('H.i'),
            'last_message_date' => $this->last_message_at?->format('d/m'),
        ];
    }
}

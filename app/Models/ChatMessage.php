<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'sender_role',
        'body',
        'attachment_path',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function attachmentUrl(): ?string
    {
        if (! $this->attachment_path) {
            return null;
        }

        return route('secure.file', [
            'folder' => 'chat_attachments',
            'filename' => basename($this->attachment_path),
        ]);
    }

    public function toPayload(?User $viewer = null): array
    {
        $canDelete = false;
        if ($viewer) {
            $canDelete = $viewer->hasRole(['admin', 'super_admin']) || ($this->sender_id === $viewer->id && $this->sender_role !== 'system');
        }

        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_id' => $this->sender_id,
            'sender_role' => $this->sender_role,
            'sender_name' => $this->sender_role === 'system'
                ? 'Sistem'
                : ($this->sender?->name ?? ($this->sender_role === 'member' ? 'Pelanggan' : 'Tim Outlet')),
            'is_system' => $this->sender_role === 'system',
            'body' => $this->body,
            'attachment_url' => $this->attachmentUrl(),
            'read_at' => $this->read_at?->format('H.i'),
            'time_label' => $this->created_at?->format('H.i'),
            'date_label' => $this->created_at?->translatedFormat('d M Y'),
            'can_delete' => $canDelete,
        ];
    }
}

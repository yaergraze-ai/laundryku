<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\Outlet;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\RealtimeBroadcaster;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatManagementController extends Controller
{
    use ScopesPanelOutlet;

    public const QUICK_REPLIES = [
        'Halo Kak! Pesanan cuciannya sedang kami proses sesuai antrean dan akan kami kabari segera ya.',
        'Cucian sudah selesai ditimbang dan dicuci bersih. Estimasi selesai sesuai jadwal pada tiket ya Kak.',
        'Pesanan sudah siap diambil di outlet / siap diantar kurir hari ini Kak.',
        'Baik Kak, keluhan sedang kami cek bersama tim outlet dan akan segera kami tindak lanjuti.',
        'Terima kasih sudah menghubungi LaundryKu! Ada lagi yang bisa kami bantu?',
    ];

    public function __construct(
        private readonly SecureUploadService $uploader,
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
        private readonly RealtimeBroadcaster $realtime,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $initialConversationId = (int) $request->query('id', 0);

        return view('panel.chat', compact('outlet', 'initialConversationId'));
    }

    public function openFromComplaint(Request $request, Complaint $complaint)
    {
        $this->authorizeOrderOutlet($request, $complaint->outlet_id);

        $conv = ChatConversation::firstOrCreate(
            [
                'outlet_id' => $complaint->outlet_id,
                'member_id' => $complaint->user_id,
                'order_id' => $complaint->order_id,
            ],
            [
                'category' => 'komplain',
                'subject' => "Komplain {$complaint->codeLabel()} — {$complaint->category}",
                'status' => 'open',
                'assigned_user_id' => $request->user()->id,
                'last_message_preview' => Str::limit($complaint->description, 160),
                'last_message_at' => now(),
            ]
        );

        if ($conv->status === 'archived') {
            $conv->update(['status' => 'open']);
        }

        return redirect()->route('panel.chat', ['id' => $conv->id]);
    }

    public function apiList(Request $request): JsonResponse
    {
        $outletId = $this->resolveOutletId($request);
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');
        $q = trim((string) $request->query('q', ''));

        $baseCount = ChatConversation::where('outlet_id', $outletId);
        $counts = [
            'all' => (clone $baseCount)->count(),
            'unread' => (clone $baseCount)->where('unread_for_panel', '>', 0)->count(),
            'open' => (clone $baseCount)->where('status', 'open')->count(),
            'resolved' => (clone $baseCount)->where('status', 'resolved')->count(),
        ];

        $query = ChatConversation::with(['outlet', 'member', 'order', 'assignee'])
            ->where('outlet_id', $outletId)
            ->orderByDesc('unread_for_panel')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($filter === 'unread') {
            $query->where('unread_for_panel', '>', 0);
        } elseif ($filter === 'open') {
            $query->where('status', 'open');
        } elseif ($filter === 'resolved') {
            $query->where('status', 'resolved');
        } elseif (in_array($filter, ['umum', 'pesanan', 'komplain'], true)) {
            $query->where('category', $filter);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('subject', 'like', "%{$q}%")
                    ->orWhere('last_message_preview', 'like', "%{$q}%")
                    ->orWhereHas('member', fn ($mq) => $mq->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('ticket_code', 'like', "%{$q}%"));
            });
        }

        $conversations = $query->take(80)->get();

        return response()->json([
            'counts' => $counts,
            'quick_replies' => self::QUICK_REPLIES,
            'role' => $user->role,
            'can_delete_conversation' => $user->hasRole(['admin', 'super_admin']),
            'conversations' => $conversations->map(fn (ChatConversation $c) => $c->toSummaryArray(true))->values(),
        ]);
    }

    public function apiShow(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeOrderOutlet($request, $conversation->outlet_id);
        $user = $request->user();

        if ($conversation->unread_for_panel > 0) {
            $conversation->update(['unread_for_panel' => 0]);
        }

        $conversation->messages()
            ->where('sender_role', User::ROLE_MEMBER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['outlet', 'member.memberLevel', 'order.items', 'assignee', 'messages.sender']);
        $memberOrderCount = $conversation->member
            ? $conversation->member->orders()->where('status', '!=', 'dibatalkan')->count()
            : 0;

        return response()->json([
            'conversation' => array_merge($conversation->toSummaryArray(true), [
                'member_level' => $conversation->member?->memberLevel?->name ?? 'Reguler',
                'member_order_count' => $memberOrderCount,
                'order_summary' => $conversation->order?->primaryItemSummary(),
                'order_total' => $conversation->order?->total_amount,
                'kanban_url' => route('panel.kanban'),
                'orders_url' => ($conversation->order && $user->hasRole(['admin', 'super_admin']))
                    ? route('panel.orders', ['q' => $conversation->order->ticket_code])
                    : null,
            ]),
            'messages' => $conversation->messages->map(fn (ChatMessage $m) => $m->toPayload($user))->values(),
        ]);
    }

    public function apiSendMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeOrderOutlet($request, $conversation->outlet_id);
        $user = $request->user();

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        if ($body === '' && ! $request->hasFile('attachment')) {
            return response()->json(['message' => 'Tulis balasan atau lampirkan foto terlebih dahulu.'], 422);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            try {
                $attachmentPath = $this->uploader->storeSafeImage($request->file('attachment'), 'chat_attachments');
            } catch (\Throwable $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        $message = DB::transaction(function () use ($conversation, $user, $body, $attachmentPath) {
            $msg = ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'sender_role' => $user->role,
                'body' => $body !== '' ? $body : null,
                'attachment_path' => $attachmentPath,
            ]);

            $preview = $body !== '' ? Str::limit($body, 160) : '[Foto lampiran]';
            $conversation->increment('unread_for_member');
            $conversation->update([
                'status' => $conversation->status === 'archived' ? 'open' : ($conversation->status === 'resolved' ? 'open' : $conversation->status),
                'assigned_user_id' => $conversation->assigned_user_id ?? $user->id,
                'last_message_preview' => $preview,
                'last_message_at' => now(),
            ]);

            return $msg->fresh('sender');
        });

        $conversation->loadMissing(['member', 'outlet']);
        $previewShort = Str::limit($body !== '' ? $body : '[Foto lampiran]', 120);

        if ($conversation->member) {
            $this->notifier->notify(
                user: $conversation->member,
                category: 'pesanan',
                title: "Balasan chat dari " . ($conversation->outlet?->name ?? 'Outlet'),
                message: $previewShort,
                linkUrl: route('member.chat', ['id' => $conversation->id]),
                sendWhatsApp: false
            );
        }

        $this->realtime->emit(
            'chat:message',
            ['user:' . $conversation->member_id, 'outlet:' . $conversation->outlet_id],
            [
                'conversation_id' => $conversation->id,
                'sender_role' => $user->role,
                'sender_name' => $user->name,
                'preview' => $previewShort,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => $message->toPayload($user),
        ]);
    }

    public function apiUpdateStatus(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeOrderOutlet($request, $conversation->outlet_id);
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['nullable', 'in:open,resolved,archived'],
            'assign_me' => ['nullable', 'boolean'],
        ]);

        $updates = [];
        $statusChanged = null;

        if (! empty($validated['status']) && $validated['status'] !== $conversation->status) {
            $updates['status'] = $validated['status'];
            $statusChanged = ChatConversation::STATUS_LABELS[$validated['status']] ?? $validated['status'];
        }

        if ($request->boolean('assign_me')) {
            $updates['assigned_user_id'] = $user->id;
        }

        if ($updates !== []) {
            $conversation->update($updates);
        }

        if ($statusChanged) {
            ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'sender_role' => 'system',
                'body' => "Percakapan ditandai {$statusChanged} oleh {$user->name}.",
            ]);
            $conversation->update([
                'last_message_preview' => "Status: {$statusChanged}",
                'last_message_at' => now(),
            ]);
        }

        $this->auditLog->record(
            'chat_conversation_updated',
            'ChatConversation',
            $conversation->id,
            newValues: $updates,
            actor: $user,
            outletId: $conversation->outlet_id,
            request: $request
        );

        return response()->json([
            'ok' => true,
            'conversation' => $conversation->fresh(['outlet', 'member', 'order', 'assignee'])->toSummaryArray(true),
        ]);
    }

    public function apiDeleteMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $conversation = $message->conversation;
        abort_if(! $conversation, 404);
        $this->authorizeOrderOutlet($request, $conversation->outlet_id);

        $user = $request->user();
        $canDelete = $user->hasRole(['admin', 'super_admin'])
            || ($message->sender_id === $user->id && $message->sender_role !== 'system');

        abort_if(! $canDelete, 403, 'Anda tidak memiliki izin menghapus pesan ini.');

        $msgId = $message->id;
        $attachmentPath = $message->attachment_path;
        $message->delete();
        $this->deletePrivateAttachment($attachmentPath);

        $latest = $conversation->messages()->latest('id')->first();
        $conversation->update([
            'last_message_preview' => $latest
                ? Str::limit($latest->body ?: '[Foto lampiran]', 160)
                : 'Belum ada pesan',
        ]);

        $this->auditLog->record(
            'chat_message_deleted',
            'ChatMessage',
            $msgId,
            newValues: ['conversation_id' => $conversation->id],
            actor: $user,
            outletId: $conversation->outlet_id,
            request: $request
        );

        return response()->json(['ok' => true, 'deleted_id' => $msgId]);
    }

    public function apiDeleteConversation(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeOrderOutlet($request, $conversation->outlet_id);
        $convId = $conversation->id;
        $subject = $conversation->subject;
        $outletId = $conversation->outlet_id;
        $attachmentPaths = $conversation->messages()
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->all();

        $conversation->delete();
        foreach ($attachmentPaths as $path) {
            $this->deletePrivateAttachment($path);
        }

        $this->auditLog->record(
            'chat_conversation_deleted',
            'ChatConversation',
            $convId,
            oldValues: ['subject' => $subject],
            actor: $request->user(),
            outletId: $outletId,
            request: $request
        );

        return response()->json(['ok' => true, 'deleted_id' => $convId]);
    }

    private function deletePrivateAttachment(?string $relativePath): void
    {
        $clean = ltrim((string) $relativePath, '/');
        if ($clean === '') {
            return;
        }

        $storagePath = "private/{$clean}";
        if (Storage::disk('local')->exists($storagePath)) {
            Storage::disk('local')->delete($storagePath);
        }
    }
}

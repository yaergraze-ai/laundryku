<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\RealtimeBroadcaster;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploader,
        private readonly NotificationService $notifier,
        private readonly RealtimeBroadcaster $realtime,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $initialConversationId = (int) $request->query('id', 0);
        $outlets = Outlet::active()->orderBy('id')->get();
        $recentOrders = $user->orders()
            ->where('status', '!=', 'dibatalkan')
            ->latest('id')
            ->take(12)
            ->get(['id', 'ticket_code', 'outlet_id', 'status']);

        return view('member.chat', compact('initialConversationId', 'outlets', 'recentOrders'));
    }

    public function startFromOrder(Request $request, Order $order)
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $conv = ChatConversation::firstOrCreate(
            [
                'member_id' => $request->user()->id,
                'outlet_id' => $order->outlet_id,
                'order_id' => $order->id,
            ],
            [
                'category' => 'pesanan',
                'subject' => "Pesanan {$order->ticket_code}",
                'status' => 'open',
                'last_message_preview' => 'Mulai percakapan pesanan ' . $order->ticket_code,
                'last_message_at' => now(),
            ]
        );

        if ($conv->status === 'archived') {
            $conv->update(['status' => 'open']);
        }

        return redirect()->route('member.chat', ['id' => $conv->id]);
    }

    public function apiList(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');
        $q = trim((string) $request->query('q', ''));

        $base = ChatConversation::with(['outlet', 'member', 'order', 'assignee'])
            ->where('member_id', $user->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($filter === 'open') {
            $base->where('status', 'open');
        } elseif ($filter === 'resolved') {
            $base->where('status', 'resolved');
        } elseif ($filter === 'unread') {
            $base->where('unread_for_member', '>', 0);
        }

        if ($q !== '') {
            $base->where(function ($sub) use ($q) {
                $sub->where('subject', 'like', "%{$q}%")
                    ->orWhere('last_message_preview', 'like', "%{$q}%")
                    ->orWhereHas('outlet', fn ($oq) => $oq->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('order', fn ($ord) => $ord->where('ticket_code', 'like', "%{$q}%"));
            });
        }

        $rows = $base->take(60)->get();
        $unreadTotal = (int) ChatConversation::where('member_id', $user->id)->sum('unread_for_member');

        $outlets = Outlet::active()->orderBy('id')->get(['id', 'name']);
        $orders = $user->orders()
            ->where('status', '!=', 'dibatalkan')
            ->latest('id')
            ->take(15)
            ->get(['id', 'ticket_code', 'outlet_id', 'status'])
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'ticket_code' => $o->ticket_code,
                'outlet_id' => $o->outlet_id,
                'status_label' => $o->statusLabel(),
            ]);

        return response()->json([
            'unread_total' => $unreadTotal,
            'conversations' => $rows->map(fn (ChatConversation $c) => $c->toSummaryArray(false))->values(),
            'outlets' => $outlets,
            'orders' => $orders,
        ]);
    }

    public function apiStart(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'category' => ['required', 'in:' . implode(',', array_keys(ChatConversation::CATEGORIES))],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'subject' => ['nullable', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $order = null;
        if (! empty($validated['order_id'])) {
            $order = Order::where('id', $validated['order_id'])
                ->where('user_id', $user->id)
                ->firstOrFail();
        }

        $outletId = $order ? $order->outlet_id : (int) $validated['outlet_id'];
        $body = trim((string) ($validated['body'] ?? ''));

        $conversation = DB::transaction(function () use ($user, $outletId, $order, $validated, $body) {
            $existing = null;
            if ($order) {
                $existing = ChatConversation::where('member_id', $user->id)
                    ->where('outlet_id', $outletId)
                    ->where('order_id', $order->id)
                    ->whereIn('status', ['open', 'resolved'])
                    ->latest('id')
                    ->first();
            }

            if ($existing) {
                if ($existing->status !== 'open') {
                    $existing->update(['status' => 'open']);
                }
                $conv = $existing;
            } else {
                $subject = trim((string) ($validated['subject'] ?? ''));
                if ($subject === '') {
                    $subject = $order ? "Pesanan {$order->ticket_code}" : (ChatConversation::CATEGORIES[$validated['category']] ?? 'Tanya Outlet');
                }

                $conv = ChatConversation::create([
                    'outlet_id' => $outletId,
                    'member_id' => $user->id,
                    'order_id' => $order?->id,
                    'category' => $validated['category'],
                    'subject' => $subject,
                    'status' => 'open',
                    'last_message_preview' => $body !== '' ? Str::limit($body, 160) : 'Percakapan dimulai',
                    'last_message_at' => now(),
                ]);
            }

            if ($body !== '') {
                ChatMessage::create([
                    'conversation_id' => $conv->id,
                    'sender_id' => $user->id,
                    'sender_role' => User::ROLE_MEMBER,
                    'body' => $body,
                ]);
                $conv->increment('unread_for_panel');
                $conv->update([
                    'status' => 'open',
                    'last_message_preview' => Str::limit($body, 160),
                    'last_message_at' => now(),
                ]);
            }

            return $conv->fresh(['outlet', 'member', 'order', 'assignee']);
        });

        if ($body !== '') {
            $this->dispatchIncomingChatAlerts($conversation, $user, Str::limit($body, 120));
        }

        return response()->json([
            'ok' => true,
            'conversation' => $conversation->toSummaryArray(false),
        ]);
    }

    public function apiShow(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        abort_if($conversation->member_id !== $user->id, 403);

        if ($conversation->unread_for_member > 0) {
            $conversation->update(['unread_for_member' => 0]);
        }

        $conversation->messages()
            ->where('sender_role', '!=', User::ROLE_MEMBER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['outlet', 'member', 'order.items', 'assignee', 'messages.sender']);

        return response()->json([
            'conversation' => array_merge($conversation->toSummaryArray(false), [
                'outlet_whatsapp' => $conversation->outlet?->whatsapp,
                'order_detail_url' => $conversation->order ? route('member.orders.show', $conversation->order) : null,
                'order_summary' => $conversation->order?->primaryItemSummary(),
                'order_total' => $conversation->order?->total_amount,
            ]),
            'messages' => $conversation->messages->map(fn (ChatMessage $m) => $m->toPayload($user))->values(),
        ]);
    }

    public function apiSendMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        abort_if($conversation->member_id !== $user->id, 403);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        if ($body === '' && ! $request->hasFile('attachment')) {
            return response()->json(['message' => 'Tulis pesan atau lampirkan foto terlebih dahulu.'], 422);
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
                'sender_role' => User::ROLE_MEMBER,
                'body' => $body !== '' ? $body : null,
                'attachment_path' => $attachmentPath,
            ]);

            $preview = $body !== '' ? Str::limit($body, 160) : '[Foto lampiran]';
            $conversation->increment('unread_for_panel');
            $conversation->update([
                'status' => 'open',
                'last_message_preview' => $preview,
                'last_message_at' => now(),
            ]);

            return $msg->fresh('sender');
        });

        $conversation->refresh();
        $previewShort = Str::limit($body !== '' ? $body : '[Foto lampiran]', 120);
        $this->dispatchIncomingChatAlerts($conversation, $user, $previewShort);

        return response()->json([
            'ok' => true,
            'message' => $message->toPayload($user),
        ]);
    }

    private function dispatchIncomingChatAlerts(ChatConversation $conversation, User $sender, string $preview): void
    {
        $this->notifier->notifyRoles(
            roles: [User::ROLE_STAFF, User::ROLE_ADMIN],
            outletId: $conversation->outlet_id,
            category: 'pesanan',
            title: "Pesan chat baru dari {$sender->name}",
            message: $preview,
            linkUrl: route('panel.chat', ['id' => $conversation->id])
        );

        $this->realtime->emit(
            'chat:message',
            ['outlet:' . $conversation->outlet_id, 'user:' . $conversation->member_id],
            [
                'conversation_id' => $conversation->id,
                'sender_role' => User::ROLE_MEMBER,
                'sender_name' => $sender->name,
                'preview' => $preview,
            ]
        );
    }
}

<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\Order;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SecureUploadService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploader,
        private readonly NotificationService $notifier,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $complaints = Complaint::with(['order.items', 'outlet', 'messages.user'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        $selectedId = (int) $request->query('id');
        $selectedComplaint = $complaints->firstWhere('id', $selectedId) ?? $complaints->first();

        $eligibleOrders = $user->orders()
            ->where('status', '!=', 'dibatalkan')
            ->latest('id')
            ->take(8)
            ->get();

        $complaintsCount = $complaints->count();
        $reviewsCount = $user->reviews()->count();

        return view('member.complaints.index', compact(
            'complaints',
            'selectedComplaint',
            'eligibleOrders',
            'complaintsCount',
            'reviewsCount'
        ));
    }

    public function create(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        return view('member.orders.complaint', compact('order'));
    }

    public function store(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'claim_amount' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            try {
                $photoPath = $this->uploader->storeSafeImage($request->file('photo'), 'complaints');
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
            }
        }

        $claimAmount = (int) ($validated['claim_amount'] ?? 0);
        $complaint = Complaint::create([
            'complaint_code' => Complaint::generateCode(),
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'outlet_id' => $order->outlet_id,
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'photo_path' => $photoPath,
            'status' => 'open',
            'claim_amount' => $claimAmount,
            'escalation_status' => $claimAmount >= 100000 ? 'pending' : 'none',
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'sender_role' => 'member',
            'message' => trim($validated['description']),
        ]);

        $this->notifier->notify(
            user: $request->user(),
            category: 'sistem',
            title: "Laporan kendala {$order->ticket_code} tercatat",
            message: 'Admin outlet kami sedang meninjau laporan kendala Anda.',
            linkUrl: route('member.complaints.index', ['id' => $complaint->id])
        );

        $this->notifier->notifyRoles(
            roles: User::ROLE_ADMIN,
            outletId: $order->outlet_id,
            category: 'sistem',
            title: "Komplain baru {$complaint->codeLabel()}",
            message: "Tiket {$order->ticket_code}: {$complaint->category} dari {$request->user()->name}.",
            linkUrl: route('panel.complaints', ['id' => $complaint->id])
        );

        if ($claimAmount >= 100000) {
            $this->notifier->notifyRoles(
                roles: User::ROLE_SUPER_ADMIN,
                outletId: null,
                category: 'sistem',
                title: "Eskalasi komplain baru {$complaint->codeLabel()}",
                message: "Klaim Rp" . number_format($claimAmount, 0, ',', '.') . " pada {$order->ticket_code} membutuhkan pengawasan pusat.",
                linkUrl: route('panel.superadmin.complaints')
            );
        }

        return redirect()->route('member.complaints.index', ['id' => $complaint->id])
            ->with('success', 'Laporan kendala berhasil dikirim. Admin outlet akan segera menindaklanjuti.');
    }

    public function reply(Request $request, Complaint $complaint)
    {
        if ($complaint->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'sender_role' => 'member',
            'message' => trim($validated['message']),
        ]);

        $outletAdmins = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->where(fn ($q) => $q->where('outlet_id', $complaint->outlet_id)->orWhere('role', User::ROLE_SUPER_ADMIN))
            ->where('is_active', true)
            ->get();

        foreach ($outletAdmins as $admin) {
            $this->notifier->notify(
                user: $admin,
                category: 'sistem',
                title: "Balasan komplain {$complaint->codeLabel()}",
                message: trim($validated['message']),
                linkUrl: route('panel.complaints', ['id' => $complaint->id])
            );
        }

        return redirect()->route('member.complaints.index', ['id' => $complaint->id])
            ->with('success', 'Balasan Anda berhasil dikirim.');
    }
}

<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\Outlet;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ComplaintManagementController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'open', 'investigating', 'resolved', 'rejected'], true)) {
            $status = 'all';
        }

        $openCount = Complaint::where('outlet_id', $outletId)->where('status', 'open')->count();
        $investigatingCount = Complaint::where('outlet_id', $outletId)->where('status', 'investigating')->count();
        $resolvedMonthCount = Complaint::where('outlet_id', $outletId)
            ->where('status', 'resolved')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        $totalCompensationMonth = (int) Complaint::where('outlet_id', $outletId)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('claim_amount');

        $query = Complaint::with(['order.items', 'user', 'messages.user'])
            ->where('outlet_id', $outletId)
            ->latest('id');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('complaint_code', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('ticket_code', 'like', "%{$q}%"));
            });
        }

        $complaints = $query->paginate(20)->withQueryString();

        $selectedId = (int) $request->query('id');
        $selectedComplaint = $complaints->firstWhere('id', $selectedId) ?? $complaints->first();

        return view('panel.admin.complaints', compact(
            'outlet',
            'complaints',
            'selectedComplaint',
            'q',
            'status',
            'openCount',
            'investigatingCount',
            'resolvedMonthCount',
            'totalCompensationMonth'
        ));
    }

    public function resolve(Request $request, Complaint $complaint)
    {
        $this->authorizeOrderOutlet($request, $complaint->outlet_id);

        $validated = $request->validate([
            'status' => ['required', 'in:open,investigating,resolved,rejected'],
            'resolution_type' => ['nullable', 'in:free_rewash,compensation,voucher,rejected'],
            'claim_amount' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'resolution_note' => ['required', 'string', 'min:4', 'max:600'],
        ]);

        $claimAmount = (int) ($validated['claim_amount'] ?? $complaint->claim_amount);
        $escalation = $complaint->escalation_status;
        if ($claimAmount >= 100000 && $escalation === 'none') {
            $escalation = 'pending';
        }

        $complaint->update([
            'status' => $validated['status'],
            'resolution_type' => $validated['resolution_type'] ?? $complaint->resolution_type,
            'claim_amount' => $claimAmount,
            'escalation_status' => $escalation,
            'resolution_note' => trim($validated['resolution_note']),
            'resolved_by_user_id' => $request->user()->id,
            'first_responded_at' => $complaint->first_responded_at ?? now(),
            'resolved_at' => in_array($validated['status'], ['resolved', 'rejected'], true) ? now() : null,
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'sender_role' => $request->user()->role,
            'message' => trim($validated['resolution_note']),
        ]);

        $this->notifier->notify(
            user: $complaint->user,
            category: 'sistem',
            title: "Update komplain {$complaint->codeLabel()}",
            message: $validated['resolution_note'],
            linkUrl: route('member.complaints.index', ['id' => $complaint->id])
        );

        if ($escalation === 'pending') {
            $complaint->loadMissing('outlet');
            $this->notifier->notifyRoles(
                roles: User::ROLE_SUPER_ADMIN,
                outletId: null,
                category: 'sistem',
                title: "Eskalasi klaim {$complaint->codeLabel()} menunggu keputusan",
                message: "Outlet " . ($complaint->outlet?->name ?? '-') . " meneruskan klaim Rp" . number_format($claimAmount, 0, ',', '.') . ' ke Pusat.',
                linkUrl: route('panel.superadmin.complaints')
            );
        }

        $this->auditLog->record('complaint_updated', 'Complaint', $complaint->id, newValues: $validated, actor: $request->user(), outletId: $complaint->outlet_id, request: $request);

        return redirect()->route('panel.complaints', ['id' => $complaint->id])
            ->with('success', 'Keputusan dan balasan komplain pelanggan berhasil disimpan.');
    }
}

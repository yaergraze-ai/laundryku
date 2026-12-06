<?php

namespace App\Http\Controllers\Panel\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\Outlet;
use App\Models\Review;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ComplaintMonitoringController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index()
    {
        $outlets = Outlet::orderBy('id')->get();
        $allComplaints = Complaint::with(['order', 'outlet', 'user'])->get();
        $allReviews = Review::all();

        $activeComplaintsCount = $allComplaints->whereIn('status', ['open', 'investigating'])->count();
        $responded = $allComplaints->filter(fn ($c) => $c->first_responded_at !== null);
        $avgSlaHours = $responded->isNotEmpty()
            ? round($responded->avg(fn ($c) => max(0.2, $c->created_at->diffInMinutes($c->first_responded_at) / 60)), 1)
            : 0.0;

        $combinedReviewsCount = $allReviews->count();
        $combinedRating = $combinedReviewsCount > 0 ? round($allReviews->avg('rating'), 1) : 0.0;

        $escalatedComplaints = Complaint::with(['order', 'outlet', 'user'])
            ->where(function ($q) {
                $q->where('claim_amount', '>=', 100000)
                    ->orWhere('escalation_status', '!=', 'none');
            })
            ->latest('id')
            ->get();

        $pendingEscalationCount = $escalatedComplaints->where('escalation_status', 'pending')->count();

        $outletStats = $outlets->map(function (Outlet $outlet) use ($allComplaints, $allReviews) {
            $outletReviews = $allReviews->where('outlet_id', $outlet->id);
            $outletComplaints = $allComplaints->where('outlet_id', $outlet->id);
            $activeCount = $outletComplaints->whereIn('status', ['open', 'investigating'])->count();
            $totalComp = $outletComplaints->count();
            $withinSla = $outletComplaints->filter(function ($c) {
                return $c->first_responded_at && $c->created_at->diffInHours($c->first_responded_at) <= 2;
            })->count();
            $slaPct = $totalComp > 0 ? (int) round(($withinSla / $totalComp) * 100) : 100;
            $compensationMonth = (int) $outletComplaints->where('created_at', '>=', now()->startOfMonth())->sum('claim_amount');

            return [
                'outlet' => $outlet,
                'rating' => $outletReviews->count() > 0 ? round($outletReviews->avg('rating'), 1) : 0.0,
                'review_count' => $outletReviews->count(),
                'active_complaints' => $activeCount,
                'sla_compliance_pct' => $slaPct,
                'compensation_month' => $compensationMonth,
                'healthy' => $slaPct >= 85 && $activeCount <= 3,
            ];
        });

        return view('panel.superadmin.complaint-monitoring', compact(
            'activeComplaintsCount',
            'avgSlaHours',
            'combinedRating',
            'combinedReviewsCount',
            'pendingEscalationCount',
            'outletStats',
            'escalatedComplaints'
        ));
    }

    public function decideEscalation(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,need_evidence'],
            'note' => ['nullable', 'string', 'max:400'],
        ]);

        if ($validated['decision'] === 'approve') {
            $note = trim((string) ($validated['note'] ?? '')) ?: 'Eskalasi klaim disetujui Pusat LaundryKu untuk diproses ganti rugi.';
            $complaint->update([
                'escalation_status' => 'approved',
                'status' => 'resolved',
                'resolution_type' => $complaint->resolution_type ?: 'compensation',
                'resolution_note' => $note,
                'resolved_by_user_id' => $request->user()->id,
                'resolved_at' => now(),
            ]);
            $msg = "Eskalasi klaim {$complaint->codeLabel()} disetujui.";
        } else {
            $note = trim((string) ($validated['note'] ?? '')) ?: 'Pusat meminta foto/bukti tambahan sebelum persetujuan klaim.';
            $complaint->update([
                'escalation_status' => 'need_evidence',
                'status' => 'investigating',
                'resolution_note' => $note,
            ]);
            $msg = "Permintaan bukti tambahan untuk {$complaint->codeLabel()} telah dikirim.";
        }

        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'sender_role' => 'super_admin',
            'message' => $note,
        ]);

        $this->notifier->notify(
            user: $complaint->user,
            category: 'sistem',
            title: "Keputusan eskalasi {$complaint->codeLabel()}",
            message: $note,
            linkUrl: route('member.complaints.index', ['id' => $complaint->id])
        );

        $this->auditLog->record('complaint_escalation_decided', 'Complaint', $complaint->id, newValues: [
            'decision' => $validated['decision'],
            'note' => $note,
        ], actor: $request->user(), outletId: $complaint->outlet_id, request: $request);

        return back()->with('success', $msg);
    }
}

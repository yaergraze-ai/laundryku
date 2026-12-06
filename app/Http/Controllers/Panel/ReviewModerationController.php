<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Review;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class ReviewModerationController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $filter = (string) $request->query('filter', 'all');

        $allOutletReviews = Review::where('outlet_id', $outletId)->get();
        $totalReviews = $allOutletReviews->count();
        $avgRating = $totalReviews > 0 ? round($allOutletReviews->avg('rating'), 1) : 0.0;
        $repliedCount = $allOutletReviews->whereNotNull('admin_reply')->count();
        $replyRate = $totalReviews > 0 ? (int) round(($repliedCount / $totalReviews) * 100) : 0;
        $unrepliedCount = $totalReviews - $repliedCount;
        $lowCount = $allOutletReviews->where('rating', '<=', 3)->count();

        $starDistribution = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $cnt = $allOutletReviews->where('rating', $star)->count();
            $starDistribution[$star] = [
                'count' => $cnt,
                'pct' => $totalReviews > 0 ? (int) round(($cnt / $totalReviews) * 100) : 0,
            ];
        }

        $query = Review::with(['user.memberLevel', 'order.items'])
            ->where('outlet_id', $outletId);

        if ($filter === 'unreplied') {
            $query->whereNull('admin_reply');
        } elseif ($filter === 'low') {
            $query->where('rating', '<=', 3);
        }

        $reviews = $query->latest('id')->paginate(12)->withQueryString();

        return view('panel.admin.reviews', compact(
            'outlet',
            'filter',
            'totalReviews',
            'avgRating',
            'replyRate',
            'unrepliedCount',
            'lowCount',
            'starDistribution',
            'reviews'
        ));
    }

    public function reply(Request $request, Review $review)
    {
        $this->authorizeOrderOutlet($request, $review->outlet_id);

        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:3', 'max:600'],
        ]);

        $review->update([
            'admin_reply' => trim($validated['admin_reply']),
            'replied_at' => now(),
        ]);

        return back()->with('success', 'Tanggapan ulasan berhasil dikirim.');
    }

    public function togglePublish(Request $request, Review $review)
    {
        $this->authorizeOrderOutlet($request, $review->outlet_id);
        $review->update(['is_published' => ! $review->is_published]);
        $this->auditLog->record('review_visibility_toggled', 'Review', $review->id, newValues: ['is_published' => $review->is_published], actor: $request->user(), outletId: $review->outlet_id, request: $request);

        return back()->with('success', 'Visibilitas ulasan diperbarui.');
    }
}

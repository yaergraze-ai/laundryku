<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\MemberLevel;
use App\Models\Outlet;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class MemberLevelController extends Controller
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
        $levels = MemberLevel::orderBy('sort_order')->get();
        $members = User::with('memberLevel')
            ->where('role', User::ROLE_MEMBER)
            ->orderByDesc('cumulative_spend')
            ->paginate(15);

        return view('panel.admin.member-levels', compact('outlet', 'levels', 'members'));
    }

    public function updateLevel(Request $request, MemberLevel $level)
    {
        $validated = $request->validate([
            'min_cumulative_spend' => ['required', 'integer', 'min:0'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:30'],
            'point_multiplier' => ['required', 'numeric', 'min:1', 'max:5'],
        ]);

        $old = $level->only(['min_cumulative_spend', 'discount_percent', 'point_multiplier']);
        $level->update($validated);
        $this->auditLog->record('member_level_updated', 'MemberLevel', $level->id, oldValues: $old, newValues: $validated, actor: $request->user(), request: $request);

        return back()->with('success', "Aturan level {$level->name} diperbarui.");
    }

    public function adjustPoints(Request $request, User $member)
    {
        if ($member->role !== User::ROLE_MEMBER) {
            abort(404);
        }

        $validated = $request->validate([
            'points_delta' => ['required', 'integer', 'not_in:0', 'between:-10000,10000'],
            'description' => ['required', 'string', 'max:200'],
        ]);

        $delta = (int) $validated['points_delta'];
        $newBalance = max(0, $member->points + $delta);
        $oldPoints = $member->points;

        $member->update(['points' => $newBalance]);
        PointTransaction::create([
            'user_id' => $member->id,
            'type' => 'admin_adjustment',
            'points_delta' => $delta,
            'balance_after' => $newBalance,
            'description' => trim($validated['description']),
        ]);

        $this->auditLog->record('member_points_adjusted', 'User', $member->id, oldValues: ['points' => $oldPoints], newValues: ['points' => $newBalance, 'delta' => $delta], actor: $request->user(), request: $request);

        return back()->with('success', "Saldo poin {$member->name} diperbarui menjadi {$newBalance} poin.");
    }
}

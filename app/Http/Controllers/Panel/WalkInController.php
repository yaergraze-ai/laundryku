<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalkInController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {
    }

    public function create(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $services = Service::where('outlet_id', $outletId)->where('is_active', true)->orderBy('id')->get();
        $addons = Addon::where('outlet_id', $outletId)->where('is_active', true)->orderBy('id')->get();

        return view('panel.staff.walkin', compact('outlet', 'services', 'addons'));
    }

    public function searchMembers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['members' => []]);
        }

        $members = User::with('memberLevel')
            ->where('role', User::ROLE_MEMBER)
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->take(8)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'phone' => $u->phone,
                'level' => $u->memberLevel?->name ?? 'Reguler',
            ]);

        return response()->json(['members' => $members]);
    }

    public function store(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);

        $validated = $request->validate([
            'member_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer_name' => ['required_without:member_id', 'nullable', 'string', 'max:120'],
            'customer_phone' => ['required_without:member_id', 'nullable', 'string', 'max:25'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'weight_qty' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
            'return_method' => ['nullable', 'in:self_pickup,delivery_courier'],
            'pickup_address' => ['required_if:return_method,delivery_courier', 'nullable', 'string', 'max:500'],
            'pickup_note' => ['nullable', 'string', 'max:255'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'manual_discount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'mark_paid' => ['nullable', 'boolean'],
        ]);

        try {
            $order = $this->workflow->createWalkInOrder($request->user(), $outlet, array_merge($validated, [
                'mark_paid' => $request->boolean('mark_paid'),
            ]));
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['walkin' => $e->getMessage()]);
        }

        return redirect()->route('panel.label', $order)
            ->with('success', "Pesanan walk-in {$order->ticket_code} tersimpan. Label 58mm siap dicetak.");
    }
}

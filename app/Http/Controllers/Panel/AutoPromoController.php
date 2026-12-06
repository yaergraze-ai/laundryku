<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AutoPromo;
use App\Models\Outlet;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class AutoPromoController extends Controller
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
        $promos = AutoPromo::latest('id')->get();

        return view('panel.admin.auto-promos', compact('outlet', 'promos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'discount_percent' => ['required', 'numeric', 'min:1', 'max:50'],
            'max_discount' => ['required', 'integer', 'min:1000'],
            'min_spend' => ['required', 'integer', 'min:0'],
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => ['integer', 'between:1,7'],
        ]);

        $promo = AutoPromo::create([
            'name' => trim($validated['name']),
            'discount_percent' => (float) $validated['discount_percent'],
            'max_discount' => (int) $validated['max_discount'],
            'min_spend' => (int) $validated['min_spend'],
            'active_days' => array_map('intval', $validated['active_days']),
            'is_active' => true,
        ]);

        $this->auditLog->record('auto_promo_created', 'AutoPromo', $promo->id, newValues: ['name' => $promo->name], actor: $request->user(), request: $request);

        return back()->with('success', "Promo otomatis \"{$promo->name}\" berhasil disimpan.");
    }

    public function toggle(Request $request, AutoPromo $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', "Status promo {$promo->name} diperbarui.");
    }
}

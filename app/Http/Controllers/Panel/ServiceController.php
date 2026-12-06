<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Outlet;
use App\Models\Service;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class ServiceController extends Controller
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
        $services = Service::where('outlet_id', $outletId)->orderBy('id')->get();
        $addons = Addon::where('outlet_id', $outletId)->orderBy('id')->get();

        return view('panel.admin.services', compact('outlet', 'services', 'addons'));
    }

    public function storeService(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:24'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'in:kg,pcs,pasang'],
            'price' => ['required', 'integer', 'min:500'],
            'min_qty' => ['required', 'numeric', 'min:1'],
            'estimated_hours' => ['required', 'integer', 'min:1'],
        ]);

        $service = Service::create([
            'outlet_id' => $outletId,
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'unit' => $validated['unit'],
            'price' => (int) $validated['price'],
            'min_qty' => (float) $validated['min_qty'],
            'estimated_hours' => (int) $validated['estimated_hours'],
            'is_pickup_available' => $request->boolean('is_pickup_available', true),
            'is_recommended' => $request->boolean('is_recommended', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->record('service_created', 'Service', $service->id, newValues: $service->only(['code', 'name', 'price']), actor: $request->user(), outletId: $outletId, request: $request);

        return back()->with('success', "Layanan {$service->name} berhasil ditambahkan.");
    }

    public function updateService(Request $request, Service $service)
    {
        $this->authorizeOrderOutlet($request, $service->outlet_id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'estimated_hours' => ['required', 'integer', 'min:1'],
            'min_qty' => ['required', 'numeric', 'min:1'],
        ]);

        $old = $service->only(['name', 'price', 'estimated_hours', 'is_active', 'is_recommended']);
        $service->update([
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'estimated_hours' => (int) $validated['estimated_hours'],
            'min_qty' => (float) $validated['min_qty'],
            'is_active' => $request->boolean('is_active'),
            'is_recommended' => $request->boolean('is_recommended'),
        ]);

        $this->auditLog->record('service_updated', 'Service', $service->id, oldValues: $old, newValues: $service->only(['name', 'price', 'estimated_hours', 'is_active']), actor: $request->user(), outletId: $service->outlet_id, request: $request);

        return back()->with('success', "Layanan {$service->name} diperbarui.");
    }

    public function storeAddon(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:100'],
            'charge_type' => ['required', 'in:per_kg,per_order'],
        ]);

        $addon = Addon::create([
            'outlet_id' => $outletId,
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'charge_type' => $validated['charge_type'],
            'is_active' => true,
        ]);

        $this->auditLog->record('addon_created', 'Addon', $addon->id, newValues: $addon->only(['name', 'price']), actor: $request->user(), outletId: $outletId, request: $request);

        return back()->with('success', "Add-on {$addon->name} ditambahkan.");
    }

    public function toggleAddon(Request $request, Addon $addon)
    {
        $this->authorizeOrderOutlet($request, $addon->outlet_id);
        $addon->update(['is_active' => ! $addon->is_active]);

        return back()->with('success', "Status add-on {$addon->name} diperbarui.");
    }
}

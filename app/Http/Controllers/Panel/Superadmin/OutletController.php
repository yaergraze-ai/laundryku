<?php

namespace App\Http\Controllers\Panel\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class OutletController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index()
    {
        $outlets = Outlet::withCount(['orders', 'staff'])->orderBy('id')->get();

        return view('panel.superadmin.outlets', compact('outlets'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:outlets,code'],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'max_radius_km' => ['required', 'numeric', 'min:1', 'max:50'],
            'whatsapp' => ['required', 'string', 'max:25'],
            'open_time' => ['required', 'string', 'max:10'],
            'close_time' => ['required', 'string', 'max:10'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
        ]);

        $outlet = Outlet::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'address' => trim($validated['address']),
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'max_radius_km' => (float) $validated['max_radius_km'],
            'whatsapp' => trim($validated['whatsapp']),
            'open_time' => $validated['open_time'],
            'close_time' => $validated['close_time'],
            'bank_name' => trim($validated['bank_name']),
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'bank_account_holder' => $validated['bank_account_holder'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->record('outlet_created', 'Outlet', $outlet->id, newValues: $outlet->only(['code', 'name']), actor: $request->user(), request: $request);

        return back()->with('success', "Outlet {$outlet->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Outlet $outlet)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'max_radius_km' => ['required', 'numeric', 'min:1', 'max:50'],
            'whatsapp' => ['required', 'string', 'max:25'],
            'open_time' => ['required', 'string', 'max:10'],
            'close_time' => ['required', 'string', 'max:10'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
        ]);

        $outlet->update(array_merge($validated, [
            'is_active' => $request->boolean('is_active'),
        ]));

        $this->auditLog->record('outlet_updated', 'Outlet', $outlet->id, newValues: ['name' => $outlet->name, 'is_active' => $outlet->is_active], actor: $request->user(), request: $request);

        return back()->with('success', "Data {$outlet->name} diperbarui.");
    }
}

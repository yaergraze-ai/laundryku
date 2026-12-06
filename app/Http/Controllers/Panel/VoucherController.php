<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Voucher;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class VoucherController extends Controller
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
        $vouchers = Voucher::latest('id')->get();

        return view('panel.admin.vouchers', compact('outlet', 'vouchers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percent,fixed,free_shipping'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_spend' => ['required', 'integer', 'min:0'],
            'quota_total' => ['required', 'integer', 'min:1'],
            'per_member_limit' => ['required', 'integer', 'min:1'],
            'valid_until' => ['required', 'date'],
        ]);

        $voucher = Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount' => ! empty($validated['max_discount']) ? (int) $validated['max_discount'] : null,
            'min_spend' => (int) $validated['min_spend'],
            'quota_total' => (int) $validated['quota_total'],
            'per_member_limit' => (int) $validated['per_member_limit'],
            'first_order_only' => $request->boolean('first_order_only'),
            'can_stack_member_discount' => $request->boolean('can_stack_member_discount', true),
            'valid_from' => now()->toDateString(),
            'valid_until' => $validated['valid_until'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->record('voucher_created', 'Voucher', $voucher->id, newValues: ['code' => $voucher->code], actor: $request->user(), request: $request);

        return back()->with('success', "Voucher {$voucher->code} berhasil dibuat.");
    }

    public function toggle(Request $request, Voucher $voucher)
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        $this->auditLog->record('voucher_toggled', 'Voucher', $voucher->id, newValues: ['is_active' => $voucher->is_active], actor: $request->user(), request: $request);

        return back()->with('success', "Status voucher {$voucher->code} diperbarui.");
    }
}

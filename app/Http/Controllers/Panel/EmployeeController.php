<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class EmployeeController extends Controller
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
        $employees = User::with('outlet')
            ->where('outlet_id', $outletId)
            ->whereIn('role', [User::ROLE_STAFF, User::ROLE_COURIER])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('panel.admin.employees', compact('outlet', 'employees'));
    }

    public function store(Request $request)
    {
        $outletId = $this->resolveOutletId($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'role' => ['required', 'in:staff,courier'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $emp = User::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'role' => $validated['role'],
            'outlet_id' => $outletId,
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->auditLog->record('employee_created', 'User', $emp->id, newValues: ['name' => $emp->name, 'role' => $emp->role], actor: $request->user(), outletId: $outletId, request: $request);

        return back()->with('success', "Akun {$emp->role} untuk {$emp->name} berhasil dibuat.");
    }

    public function toggleActive(Request $request, User $user)
    {
        $this->authorizeOrderOutlet($request, (int) $user->outlet_id);
        if (! in_array($user->role, [User::ROLE_STAFF, User::ROLE_COURIER], true)) {
            abort(403);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->auditLog->record('employee_status_toggled', 'User', $user->id, newValues: ['is_active' => $user->is_active], actor: $request->user(), outletId: $user->outlet_id, request: $request);

        return back()->with('success', "Status akun {$user->name} diperbarui.");
    }
}

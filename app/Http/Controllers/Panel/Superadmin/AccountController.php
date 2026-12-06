<?php

namespace App\Http\Controllers\Panel\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index()
    {
        $users = User::with('outlet')
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 WHEN 'staff' THEN 3 WHEN 'courier' THEN 4 WHEN 'member' THEN 5 ELSE 6 END")
            ->orderBy('name')
            ->paginate(20);
        $outlets = Outlet::orderBy('name')->get();

        return view('panel.superadmin.accounts', compact('users', 'outlets'));
    }

    public function storeAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $admin = User::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'role' => User::ROLE_ADMIN,
            'outlet_id' => (int) $validated['outlet_id'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->auditLog->record('admin_account_created', 'User', $admin->id, newValues: ['email' => $admin->email, 'outlet_id' => $admin->outlet_id], actor: $request->user(), request: $request);

        return back()->with('success', "Akun admin outlet untuk {$admin->name} berhasil dibuat.");
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['account' => 'Anda tidak dapat menonaktifkan akun Superadmin yang sedang aktif.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->auditLog->record('user_active_toggled', 'User', $user->id, newValues: ['is_active' => $user->is_active], actor: $request->user(), request: $request);

        return back()->with('success', "Status akun {$user->name} diubah menjadi " . ($user->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function unlock(Request $request, User $user)
    {
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        $this->auditLog->record('user_unlocked', 'User', $user->id, actor: $request->user(), request: $request);

        return back()->with('success', "Kunci keamanan akun {$user->name} dibuka.");
    }
}

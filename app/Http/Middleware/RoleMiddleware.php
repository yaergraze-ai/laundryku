<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route($request->is('panel*') ? 'panel.login' : 'login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ]);
        }

        if (! empty($roles) && ! $user->hasRole($roles)) {
            app(AuditLogService::class)->record(
                action: 'unauthorized_role_access',
                targetType: 'Route',
                targetId: null,
                newValues: ['path' => $request->path(), 'required_roles' => $roles],
                actor: $user,
                request: $request
            );

            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}

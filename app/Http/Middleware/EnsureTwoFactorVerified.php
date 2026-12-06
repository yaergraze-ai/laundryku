<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('2fa_pending_user_id')) {
            if (! $request->routeIs('otp.*', 'logout')) {
                return redirect()->route('otp.show');
            }
        }

        return $next($request);
    }
}

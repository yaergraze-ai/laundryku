<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $connectSources = [
            "'self'",
            'https://nominatim.openstreetmap.org',
            'http://127.0.0.1:3001',
            'ws://127.0.0.1:3001',
            'http://localhost:3001',
            'ws://localhost:3001',
        ];
        $socketUrl = trim((string) config('services.realtime.socket_url', ''));
        if ($socketUrl !== '' && ($parts = parse_url($socketUrl)) && ! empty($parts['host'])) {
            $scheme = strtolower((string) ($parts['scheme'] ?? 'http'));
            $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            $connectSources[] = ($scheme === 'https' ? 'https://' : 'http://') . $host;
            $connectSources[] = ($scheme === 'https' ? 'wss://' : 'ws://') . $host;
        }
        $connectSrc = implode(' ', array_unique($connectSources));

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' https://unpkg.com https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://unpkg.com https://*.googleusercontent.com https://api.sandbox.midtrans.com https://api.midtrans.com",
            "connect-src {$connectSrc}",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self' https://accounts.google.com",
            "worker-src 'self'",
            "manifest-src 'self'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        return $response;
    }
}

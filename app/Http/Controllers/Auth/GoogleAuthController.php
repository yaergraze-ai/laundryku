<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MemberLevel;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public static function isConfigured(): bool
    {
        return trim((string) config('services.google.client_id')) !== ''
            && trim((string) config('services.google.client_secret')) !== ''
            && trim((string) config('services.google.redirect')) !== '';
    }

    public function redirect()
    {
        if (! self::isConfigured()) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Google OAuth belum dikonfigurasi di file .env (GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET kosong). Admin dapat mengecek panduan setup di Pengaturan Global.',
            ]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request)
    {
        if (! self::isConfigured()) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Google OAuth belum dikonfigurasi pada server.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Otentikasi Google dibatalkan atau gagal diverifikasi: ' . $e->getMessage(),
            ]);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $googleId = (string) $googleUser->getId();
        $emailVerified = (bool) ($googleUser->user['email_verified'] ?? true);

        if ($email === '' || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Akun Google Anda tidak memiliki email terverifikasi.',
            ]);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            if ($user->isPanelUser()) {
                $this->auditLog->record('google_oauth_blocked_panel_role', 'User', $user->id, actor: $user, request: $request);

                return redirect()->route('panel.login')->withErrors([
                    'email' => 'Akun operasional wajib masuk menggunakan email & sandi pegawai di halaman Panel Operasional.',
                ]);
            }

            if (! $user->is_active) {
                return redirect()->route('login')->withErrors([
                    'identity' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
                ]);
            }

            $user->update([
                'google_id' => $user->google_id ?: $googleId,
                'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?: now(),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ]);
        } else {
            $regulerLevel = MemberLevel::orderBy('sort_order')->first();
            $ref = 'LK' . random_int(10000, 99999);
            while (User::where('referral_code', $ref)->exists()) {
                $ref = 'LK' . random_int(10000, 99999);
            }

            $user = User::create([
                'name' => $googleUser->getName() ?: 'Member Google',
                'email' => $email,
                'role' => User::ROLE_MEMBER,
                'member_level_id' => $regulerLevel?->id,
                'referral_code' => $ref,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
        }

        if ($user->two_factor_enabled) {
            if ($user->two_factor_method === 'email_otp') {
                try {
                    $this->otpService->sendOtp($user->email, 'login_2fa', $user, $request->ip());
                } catch (\Throwable $e) {
                    return redirect()->route('login')->withErrors(['identity' => $e->getMessage()]);
                }
            }

            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id' => $user->id,
                '2fa_purpose' => 'login_2fa',
                '2fa_method' => $user->two_factor_method,
                '2fa_remember' => true,
            ]);

            return redirect()->route('otp.show');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->auditLog->record('login_google_success', 'User', $user->id, actor: $user, request: $request);

        return redirect()->intended(route($user->homeRoute()));
    }
}

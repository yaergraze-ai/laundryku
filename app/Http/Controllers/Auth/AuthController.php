<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MemberLevel;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function showMemberLogin()
    {
        return view('auth.member-login');
    }

    public function showPanelLogin()
    {
        return view('auth.panel-login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function memberLogin(Request $request)
    {
        // Honeypot anti-bot field
        if ($request->filled('website_url')) {
            abort(422, 'Permintaan tidak valid.');
        }

        $validated = $request->validate([
            'identity' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
        ]);

        $ipKey = 'login-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => "Terlalu banyak percobaan masuk. Coba kembali dalam {$seconds} detik."]);
        }

        $identity = trim($validated['identity']);
        $normalizedPhone = $this->normalizePhone($identity);

        $user = User::where('email', strtolower($identity))
            ->orWhere('phone', $identity)
            ->orWhere('phone', $normalizedPhone)
            ->first();

        return $this->attemptAuthenticate($request, $user, $validated['password'], false, $ipKey);
    }

    public function panelLogin(Request $request)
    {
        if ($request->filled('website_url')) {
            abort(422, 'Permintaan tidak valid.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string'],
        ]);

        $ipKey = 'panel-login-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 12)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan masuk panel. Coba kembali dalam {$seconds} detik."]);
        }

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        return $this->attemptAuthenticate($request, $user, $validated['password'], true, $ipKey);
    }

    private function attemptAuthenticate(Request $request, ?User $user, string $password, bool $panelMode, string $ipKey)
    {
        $errorField = $panelMode ? 'email' : 'identity';

        if (! $user) {
            RateLimiter::hit($ipKey, 300);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Kredensial tidak cocok dengan akun kami.']);
        }

        if ($panelMode && ! $user->isPanelUser()) {
            RateLimiter::hit($ipKey, 300);
            $this->auditLog->record('panel_login_blocked_member', 'User', $user->id, actor: $user, request: $request);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Portal ini khusus pegawai, kurir, admin, dan superadmin.']);
        }

        if (! $panelMode && $user->isPanelUser()) {
            RateLimiter::hit($ipKey, 300);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Akun operasional wajib masuk melalui halaman Panel Operasional.']);
        }

        if ($user->isLocked()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => "Akun terkunci sementara karena percobaan sandi berulang. Coba lagi dalam {$minutes} menit."]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Akun Anda berstatus nonaktif. Hubungi administrator.']);
        }

        if (! $user->password || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($ipKey, 300);
            $attempts = $user->failed_login_attempts + 1;
            $maxAttempts = max(3, (int) config('services.security.login_max_attempts', 5));
            $updates = ['failed_login_attempts' => $attempts];

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes(15);
                $this->auditLog->record('account_locked', 'User', $user->id, newValues: ['attempts' => $attempts], actor: $user, request: $request);
            } else {
                $this->auditLog->record('login_failed', 'User', $user->id, newValues: ['attempts' => $attempts], actor: $user, request: $request);
            }
            $user->update($updates);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Kredensial tidak cocok dengan akun kami.']);
        }

        // Reset lockout counter
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);
        RateLimiter::clear($ipKey);

        // Require email verification if not verified yet
        if (! $user->email_verified_at) {
            try {
                $this->otpService->sendOtp($user->email, 'verify_email', $user, $request->ip());
            } catch (\Throwable $e) {
                return back()->withErrors([$errorField => $e->getMessage()]);
            }

            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id' => $user->id,
                '2fa_purpose' => 'verify_email',
                '2fa_method' => 'email_otp',
                '2fa_remember' => (bool) $request->boolean('remember'),
            ]);

            return redirect()->route('otp.show')->with('info', 'Email Anda belum terverifikasi. Masukkan kode OTP yang dikirim ke email Anda.');
        }

        // Real 2FA Challenge when enabled on user profile
        if ($user->two_factor_enabled) {
            if ($user->two_factor_method === 'email_otp') {
                try {
                    $this->otpService->sendOtp($user->email, 'login_2fa', $user, $request->ip());
                } catch (\Throwable $e) {
                    return back()->withErrors([$errorField => $e->getMessage()]);
                }
            }

            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id' => $user->id,
                '2fa_purpose' => 'login_2fa',
                '2fa_method' => $user->two_factor_method,
                '2fa_remember' => (bool) $request->boolean('remember'),
            ]);

            return redirect()->route('otp.show');
        }

        Auth::login($user, (bool) $request->boolean('remember'));
        $request->session()->regenerate();
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->auditLog->record('login_success', 'User', $user->id, actor: $user, request: $request);

        return redirect()->intended(route($user->homeRoute()));
    }

    public function register(Request $request)
    {
        if ($request->filled('website_url')) {
            abort(422, 'Permintaan tidak valid.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(08|\+62)[0-9]{8,13}$/', 'unique:users,phone'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ], [
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau +62.',
            'password.min' => 'Kata sandi minimal 8 karakter dan wajib mengandung huruf besar, kecil, angka, serta simbol.',
        ]);

        $referrer = null;
        if (! empty($validated['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper(trim($validated['referral_code'])))
                ->where('role', User::ROLE_MEMBER)
                ->first();
            if (! $referrer) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['referral_code' => 'Kode referral tidak ditemukan.']);
            }
        }

        $regulerLevel = MemberLevel::orderBy('sort_order')->first();
        $generatedRef = strtoupper(Str::slug(Str::words($validated['name'], 1, ''), '')) . random_int(100, 999);
        while (User::where('referral_code', $generatedRef)->exists()) {
            $generatedRef = 'LK' . random_int(10000, 99999);
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'phone' => $this->normalizePhone($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'role' => User::ROLE_MEMBER,
            'member_level_id' => $regulerLevel?->id,
            'referral_code' => $generatedRef,
            'referred_by_user_id' => $referrer?->id,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        try {
            $this->otpService->sendOtp($user->email, 'register', $user, $request->ip());
        } catch (\Throwable $e) {
            // Keep account unverified; user can resend once SMTP configured
            $this->auditLog->record('register_otp_smtp_unconfigured', 'User', $user->id, newValues: ['error' => $e->getMessage()], actor: $user, request: $request);
            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id' => $user->id,
                '2fa_purpose' => 'register',
                '2fa_method' => 'email_otp',
                '2fa_remember' => false,
            ]);

            return redirect()->route('otp.show')->with('error', $e->getMessage());
        }

        $request->session()->regenerate();
        $request->session()->put([
            '2fa_pending_user_id' => $user->id,
            '2fa_purpose' => 'register',
            '2fa_method' => 'email_otp',
            '2fa_remember' => false,
        ]);

        return redirect()->route('otp.show')->with('success', 'Pendaftaran diterima! Kode OTP 6 digit telah dikirim ke email Anda.');
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->auditLog->record('logout', 'User', $user->id, actor: $user, request: $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar dengan aman.');
    }

    private function normalizePhone(string $raw): string
    {
        $clean = preg_replace('/[^0-9+]/', '', $raw);
        if (str_starts_with($clean, '+62')) {
            return '0' . substr($clean, 3);
        }

        return $clean;
    }
}

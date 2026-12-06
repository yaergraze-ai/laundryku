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
        ], [
            'identity.required' => 'Masukkan nomor WhatsApp atau email Anda.',
            'password.required' => 'Masukkan kata sandi Anda.',
        ]);

        $ipKey = 'login-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => "Terlalu banyak percobaan masuk. Tunggu {$seconds} detik lalu coba lagi."]);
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
        ], [
            'email.required' => 'Masukkan email pegawai Anda.',
            'email.email' => 'Format email sepertinya belum benar.',
            'password.required' => 'Masukkan kata sandi Anda.',
        ]);

        $ipKey = 'panel-login-ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 12)) {
            $seconds = RateLimiter::availableIn($ipKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Tunggu {$seconds} detik lalu coba lagi."]);
        }

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        return $this->attemptAuthenticate($request, $user, $validated['password'], true, $ipKey);
    }

    private function attemptAuthenticate(Request $request, ?User $user, string $password, bool $panelMode, string $ipKey)
    {
        $errorField = $panelMode ? 'email' : 'identity';

        if (! $user) {
            RateLimiter::hit($ipKey, 300);

            if ($panelMode) {
                $notFoundMessage = 'Email ini belum terdaftar sebagai akun pegawai.';
            } elseif (str_contains(trim((string) $request->input('identity', '')), '@')) {
                $notFoundMessage = 'Email ini belum terdaftar. Cek lagi penulisannya atau daftar dulu.';
            } else {
                $notFoundMessage = 'Nomor WhatsApp ini belum terdaftar. Cek lagi nomornya atau daftar dulu.';
            }

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => $notFoundMessage]);
        }

        if ($panelMode && ! $user->isPanelUser()) {
            RateLimiter::hit($ipKey, 300);
            $this->auditLog->record('panel_login_blocked_member', 'User', $user->id, actor: $user, request: $request);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Akun member tidak bisa masuk di sini. Gunakan halaman Masuk Member.']);
        }

        if (! $panelMode && $user->isPanelUser()) {
            RateLimiter::hit($ipKey, 300);

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Akun pegawai masuknya lewat halaman Panel Operasional.']);
        }

        if ($user->isLocked()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => "Akun sedang dikunci sementara karena salah sandi berulang. Coba lagi dalam {$minutes} menit atau reset lewat Lupa kata sandi."]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors([$errorField => 'Akun Anda sedang nonaktif. Hubungi admin outlet jika butuh bantuan.']);
        }

        if (! $user->password || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($ipKey, 300);

            if (! $user->password && $user->google_id) {
                return back()
                    ->withInput($request->except('password'))
                    ->withErrors(['password' => 'Akun ini daftar pakai Google. Klik "Lanjutkan dengan Google" atau buat kata sandi lewat Lupa kata sandi.']);
            }

            $attempts = $user->failed_login_attempts + 1;
            $maxAttempts = max(3, (int) config('services.security.login_max_attempts', 5));
            $updates = ['failed_login_attempts' => $attempts];

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes(15);
                $this->auditLog->record('account_locked', 'User', $user->id, newValues: ['attempts' => $attempts], actor: $user, request: $request);
                $passwordMessage = 'Kata sandi salah berulang kali. Demi keamanan, akun dikunci sementara selama 15 menit.';
            } else {
                $this->auditLog->record('login_failed', 'User', $user->id, newValues: ['attempts' => $attempts], actor: $user, request: $request);
                $remaining = $maxAttempts - $attempts;
                $passwordMessage = $remaining <= 2
                    ? "Kata sandi salah. Sisa {$remaining} kali kesempatan sebelum akun dikunci sementara."
                    : 'Kata sandi yang Anda masukkan salah. Coba cek lagi atau klik Lupa kata sandi.';
            }
            $user->update($updates);

            return back()
                ->withInput($request->except('password'))
                ->withErrors(['password' => $passwordMessage]);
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

            return redirect()->route('otp.show')->with('info', 'Email Anda belum diverifikasi. Masukkan kode OTP 6 digit yang baru saja kami kirim ke email Anda.');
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

        $merged = [];
        if ($request->filled('email')) {
            $merged['email'] = strtolower(trim((string) $request->input('email')));
        }
        if ($request->filled('phone') && preg_match('/^(?:\+62|08)[0-9\s\-]{8,18}$/', trim((string) $request->input('phone')))) {
            $merged['phone'] = $this->normalizePhone((string) $request->input('phone'));
        }
        if ($merged !== []) {
            $request->merge($merged);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(08|\+62)[0-9]{8,13}$/', 'unique:users,phone'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 huruf.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp kurang tepat. Gunakan awalan 08 atau +62.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar di akun lain. Coba masuk atau pakai nomor lain.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email sepertinya belum benar. Cek lagi tanda @ dan domainnya.',
            'email.unique' => 'Email ini sudah terdaftar. Langsung masuk saja atau pakai email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama. Coba ketik ulang.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $referrer = null;
        if (! empty($validated['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper(trim($validated['referral_code'])))
                ->where('role', User::ROLE_MEMBER)
                ->first();
            if (! $referrer) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['referral_code' => 'Kode referral tidak ditemukan. Kosongkan saja kalau tidak punya.']);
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

        return redirect()->route('otp.show')->with('success', 'Pendaftaran berhasil! Masukkan kode OTP 6 digit yang sudah dikirim ke email Anda.');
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

        return redirect()->route('home')->with('success', 'Anda sudah keluar dari akun.');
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

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OtpService;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtpVerificationController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly TotpService $totpService,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function show(Request $request)
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);
        $purpose = (string) $request->session()->get('2fa_purpose', 'login_2fa');
        $method = (string) $request->session()->get('2fa_method', 'email_otp');
        $cooldown = $method === 'email_otp'
            ? $this->otpService->resendCooldownRemaining($user->email, $purpose)
            : 0;

        return view('auth.verify-otp', compact('user', 'purpose', 'method', 'cooldown'));
    }

    public function verify(Request $request)
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'otp_code.regex' => 'Masukkan lengkap 6 digit angka kode OTP.',
        ]);

        $user = User::findOrFail($userId);
        $purpose = (string) $request->session()->get('2fa_purpose', 'login_2fa');
        $method = (string) $request->session()->get('2fa_method', 'email_otp');
        $remember = (bool) $request->session()->get('2fa_remember', false);

        if ($method === 'totp') {
            $plainSecret = $this->totpService->decryptSecret($user->totp_secret);
            if (! $plainSecret || ! $this->totpService->verifyCode($plainSecret, $validated['otp_code'])) {
                return back()->withErrors(['otp_code' => 'Kode Google Authenticator salah atau sudah berganti. Masukkan kode terbaru di aplikasi.']);
            }
            $this->auditLog->record('totp_verified', 'User', $user->id, actor: $user, request: $request);
        } else {
            $result = $this->otpService->verifyOtp($user->email, $purpose, $validated['otp_code']);
            if (! $result['ok']) {
                return back()->withErrors(['otp_code' => $result['message']]);
            }
        }

        if (! $user->email_verified_at) {
            $user->update(['email_verified_at' => now()]);
        }

        $request->session()->forget(['2fa_pending_user_id', '2fa_purpose', '2fa_method', '2fa_remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->auditLog->record('login_2fa_completed', 'User', $user->id, actor: $user, request: $request);

        return redirect()->intended(route($user->homeRoute()))
            ->with('success', 'Verifikasi berhasil. Selamat datang kembali!');
    }

    public function resend(Request $request)
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);
        $purpose = (string) $request->session()->get('2fa_purpose', 'login_2fa');

        try {
            $this->otpService->sendOtp($user->email, $purpose, $user, $request->ip());
        } catch (\Throwable $e) {
            return back()->withErrors(['otp_code' => $e->getMessage()]);
        }

        return back()->with('success', "Kode OTP baru sudah dikirim ke {$user->email}. Cek kotak masuk atau folder spam.");
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:160'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $this->otpService->isSmtpConfigured()) {
            return back()->withInput()->withErrors([
                'email' => 'SMTP belum dikonfigurasi pada server (.env). Pengiriman OTP reset sandi membutuhkan konfigurasi SMTP asli.',
            ]);
        }

        if ($user) {
            try {
                $this->otpService->sendOtp($user->email, 'reset_password', $user, $request->ip());
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['email' => $e->getMessage()]);
            }
        }

        $request->session()->put('reset_password_email', $email);

        // Generic response to prevent email enumeration
        return redirect()->route('password.reset')
            ->with('success', 'Jika email terdaftar, kode OTP 6 digit telah dikirimkan ke kotak masuk Anda.');
    }

    public function showResetForm(Request $request)
    {
        $email = (string) $request->session()->get('reset_password_email', old('email', ''));

        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:160'],
            'otp_code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $email = strtolower(trim($validated['email']));
        $result = $this->otpService->verifyOtp($email, 'reset_password', $validated['otp_code']);
        if (! $result['ok']) {
            return back()->withInput($request->only('email'))->withErrors(['otp_code' => $result['message']]);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        // Invalidate all existing sessions across devices
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $request->session()->forget('reset_password_email');
        $this->auditLog->record('password_reset_success', 'User', $user->id, actor: $user, request: $request);

        return redirect()->route($user->isPanelUser() ? 'panel.login' : 'login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan sandi baru Anda.');
    }
}

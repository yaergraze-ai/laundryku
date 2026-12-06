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
        ], [
            'email.required' => 'Masukkan email akun Anda.',
            'email.email' => 'Format email sepertinya belum benar.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()->withInput()->withErrors([
                'email' => 'Email ini belum terdaftar. Cek lagi penulisannya atau daftar akun baru.',
            ]);
        }

        if (! $this->otpService->isSmtpConfigured()) {
            return back()->withInput()->withErrors([
                'email' => 'Layanan kirim email sedang belum aktif. Hubungi admin outlet untuk bantu reset kata sandi.',
            ]);
        }

        try {
            $this->otpService->sendOtp($user->email, 'reset_password', $user, $request->ip());
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        $request->session()->put('reset_password_email', $email);

        return redirect()->route('password.reset')
            ->with('success', "Kode OTP 6 digit sudah dikirim ke {$email}. Cek kotak masuk atau folder spam.");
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
        ], [
            'email.required' => 'Masukkan email akun Anda.',
            'email.email' => 'Format email sepertinya belum benar.',
            'otp_code.required' => 'Masukkan kode OTP 6 digit dari email.',
            'otp_code.regex' => 'Masukkan lengkap 6 digit angka kode OTP dari email.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();
        if (! $user) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Email ini tidak terdaftar di akun mana pun.',
            ]);
        }

        $result = $this->otpService->verifyOtp($email, 'reset_password', $validated['otp_code']);
        if (! $result['ok']) {
            return back()->withInput($request->only('email'))->withErrors(['otp_code' => $result['message']]);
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
            ->with('success', 'Kata sandi berhasil diganti. Silakan masuk pakai kata sandi baru Anda.');
    }
}

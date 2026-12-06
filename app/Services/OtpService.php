<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class OtpService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function isSmtpConfigured(): bool
    {
        $mailer = config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $user = trim((string) config('mail.mailers.smtp.username'));
        $pass = trim((string) config('mail.mailers.smtp.password'));

        if ($mailer === 'array' || $mailer === 'log') {
            // Allow testing harnesses to use Mail::fake() / array driver cleanly.
            return true;
        }

        return $mailer === 'smtp'
            && $host !== ''
            && ! in_array(strtolower($host), ['mailpit', 'localhost'], true)
            && $user !== ''
            && strtolower($user) !== 'null'
            && $pass !== ''
            && strtolower($pass) !== 'null';
    }

    public function sendOtp(string $email, string $purpose, ?User $user = null, ?string $ip = null): OtpCode
    {
        $normalizedEmail = strtolower(trim($email));

        if (! $this->isSmtpConfigured()) {
            throw new RuntimeException(
                'Konfigurasi SMTP belum lengkap. Isi MAIL_HOST, MAIL_PORT, MAIL_USERNAME, dan MAIL_PASSWORD (mis. Gmail App Password) di file .env agar OTP real dapat dikirim.'
            );
        }

        $resendKey = "otp-resend:{$purpose}:{$normalizedEmail}";
        if (RateLimiter::tooManyAttempts($resendKey, 1)) {
            $seconds = RateLimiter::availableIn($resendKey);
            throw new RuntimeException("Tunggu {$seconds} detik sebelum meminta ulang kode OTP.");
        }

        $ipKey = 'otp-ip:' . ($ip ?? '127.0.0.1');
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = RateLimiter::availableIn($ipKey);
            throw new RuntimeException("Terlalu banyak permintaan OTP dari IP ini. Coba lagi dalam {$seconds} detik.");
        }

        // Invalidate previous unconsumed OTPs for same email & purpose
        OtpCode::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = max(1, (int) config('services.security.otp_expiry_minutes', 5));
        $maxAttempts = max(3, (int) config('services.security.otp_max_attempts', 5));

        $otpRecord = OtpCode::create([
            'user_id' => $user?->id,
            'email' => $normalizedEmail,
            'purpose' => $purpose,
            'code_hash' => $this->hashCode($plainCode),
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'ip_address' => $ip,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);

        $purposeLabel = match ($purpose) {
            'register' => 'Verifikasi Pendaftaran',
            'login_2fa' => 'Verifikasi Login 2FA',
            'reset_password' => 'Reset Kata Sandi',
            'verify_email' => 'Verifikasi Email',
            default => 'Keamanan Akun',
        };

        try {
            Mail::to($normalizedEmail)->send(new OtpCodeMail(
                recipientName: $user?->name ?? 'Pelanggan LaundryKu',
                code: $plainCode,
                purposeLabel: $purposeLabel,
                expiryMinutes: $expiryMinutes,
            ));
        } catch (\Throwable $e) {
            $otpRecord->delete();
            throw new RuntimeException('Gagal mengirim email OTP melalui SMTP: ' . $e->getMessage());
        }

        RateLimiter::hit($resendKey, 60);
        RateLimiter::hit($ipKey, 900);

        $this->auditLog->record(
            action: 'otp_sent',
            targetType: 'OtpCode',
            targetId: $otpRecord->id,
            newValues: ['email' => $normalizedEmail, 'purpose' => $purpose],
            actor: $user,
        );

        return $otpRecord;
    }

    /**
     * @return array{ok: bool, message: string, otp?: OtpCode}
     */
    public function verifyOtp(string $email, string $purpose, string $inputCode): array
    {
        $normalizedEmail = strtolower(trim($email));
        $sanitizedCode = preg_replace('/\D/', '', $inputCode);

        $otp = OtpCode::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            return ['ok' => false, 'message' => 'Kode OTP tidak ditemukan atau sudah digunakan. Silakan minta kode baru.'];
        }

        if ($otp->isExpired()) {
            $otp->update(['consumed_at' => now()]);

            return ['ok' => false, 'message' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.'];
        }

        if ($otp->attempts >= $otp->max_attempts) {
            $otp->update(['consumed_at' => now()]);

            return ['ok' => false, 'message' => 'Batas percobaan OTP terlampaui (5x salah). Silakan minta kode OTP baru.'];
        }

        if (strlen($sanitizedCode) !== 6 || ! hash_equals($otp->code_hash, $this->hashCode($sanitizedCode))) {
            $otp->increment('attempts');
            $remaining = max(0, $otp->max_attempts - $otp->fresh()->attempts);

            if ($remaining === 0) {
                $otp->update(['consumed_at' => now()]);
                $this->auditLog->record(
                    action: 'otp_locked_max_attempts',
                    targetType: 'OtpCode',
                    targetId: $otp->id,
                    newValues: ['email' => $normalizedEmail, 'purpose' => $purpose],
                    actor: $otp->user,
                );

                return ['ok' => false, 'message' => 'Kode OTP diblokir setelah 5 kali salah. Silakan minta kode OTP baru.'];
            }

            return ['ok' => false, 'message' => "Kode OTP tidak sesuai. Sisa percobaan: {$remaining} kali."];
        }

        $otp->update(['consumed_at' => now()]);

        $this->auditLog->record(
            action: 'otp_verified',
            targetType: 'OtpCode',
            targetId: $otp->id,
            newValues: ['email' => $normalizedEmail, 'purpose' => $purpose],
            actor: $otp->user,
        );

        return ['ok' => true, 'message' => 'Kode OTP terverifikasi.', 'otp' => $otp];
    }

    public function resendCooldownRemaining(string $email, string $purpose): int
    {
        $resendKey = 'otp-resend:' . $purpose . ':' . strtolower(trim($email));

        return RateLimiter::tooManyAttempts($resendKey, 1)
            ? RateLimiter::availableIn($resendKey)
            : 0;
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}

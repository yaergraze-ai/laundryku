<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

class TotpService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function encryptSecret(string $secret): string
    {
        return Crypt::encryptString($secret);
    }

    public function decryptSecret(?string $encrypted): ?string
    {
        if (! $encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    public function qrCodeSvg(User $user, string $plainSecret): string
    {
        $otpAuthUrl = $this->google2fa->getQRCodeUrl(
            config('app.name', 'LaundryKu'),
            $user->email,
            $plainSecret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(190, 2),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        return $writer->writeString($otpAuthUrl);
    }

    public function verifyCode(string $plainSecret, string $code): bool
    {
        $clean = preg_replace('/\D/', '', $code);
        if (strlen($clean) !== 6) {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($plainSecret, $clean, 1);
    }
}

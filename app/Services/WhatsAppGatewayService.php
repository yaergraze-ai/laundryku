<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppGatewayService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.whatsapp.enabled', false);
    }

    public function isConfigured(): bool
    {
        $url = trim((string) config('services.whatsapp.api_url'));
        $token = trim((string) config('services.whatsapp.api_token'));

        return $url !== '' && $token !== '' && ! str_contains(strtolower($token), 'placeholder');
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?: '';
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    public function send(string $phone, string $message): array
    {
        if (! $this->isConfigured()) {
            return [
                'sent' => false,
                'reason' => 'WHATSAPP_API_TOKEN belum diisi pada file .env.',
            ];
        }

        $target = $this->normalizePhone($phone);
        if (strlen($target) < 9) {
            return [
                'sent' => false,
                'reason' => 'Nomor WhatsApp tujuan tidak valid.',
            ];
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'Authorization' => (string) config('services.whatsapp.api_token'),
                    'Accept' => 'application/json',
                ])
                ->asForm()
                ->post((string) config('services.whatsapp.api_url'), [
                    'target' => $target,
                    'message' => $message,
                ]);

            if (! $response->successful()) {
                return [
                    'sent' => false,
                    'reason' => "Gateway merespons HTTP {$response->status()}",
                ];
            }

            return [
                'sent' => true,
                'target' => $target,
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'reason' => 'Gagal menghubungi WhatsApp Gateway: ' . $e->getMessage(),
            ];
        }
    }
}

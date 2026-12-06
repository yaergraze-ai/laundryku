<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RealtimeBroadcaster
{
    public static function signRoomToken(string $room, int $ttlSeconds = 43200): string
    {
        $exp = time() + max(60, $ttlSeconds);
        $secret = (string) config('services.realtime.internal_secret', 'laundryku-local-socket-secret-2026');
        $sig = hash_hmac('sha256', "{$room}:{$exp}", $secret);

        return "{$exp}.{$sig}";
    }

    public function emit(string $event, array $rooms, array $data): bool
    {
        $url = rtrim((string) config('services.realtime.socket_url', ''), '/');
        if ($url === '') {
            return false;
        }
        $secret = (string) config('services.realtime.internal_secret', '');

        try {
            $resp = Http::timeout(1)
                ->withHeaders(['X-Internal-Secret' => $secret])
                ->post($url . '/internal/emit', [
                    'event' => $event,
                    'rooms' => $rooms,
                    'data' => $data,
                ]);

            return $resp->ok();
        } catch (\Throwable) {
            return false;
        }
    }

    public function healthStatus(): array
    {
        $url = rtrim((string) config('services.realtime.socket_url', ''), '/');
        if ($url === '') {
            return ['online' => false, 'url' => '', 'detail' => null];
        }
        try {
            $resp = Http::timeout(1)->get($url . '/health');
            if ($resp->ok()) {
                return ['online' => true, 'url' => $url, 'detail' => $resp->json()];
            }
        } catch (\Throwable) {
            // offline
        }

        return ['online' => false, 'url' => $url, 'detail' => null];
    }
}

<?php

namespace App\Services;

use App\Models\Outlet;
use App\Models\Service;
use Illuminate\Support\Facades\Http;

class RustEngineClient
{
    public function __construct(
        private readonly PricingService $phpFallback,
    ) {
    }

    public function healthStatus(): array
    {
        $url = rtrim((string) config('services.rust_engine.url', 'http://127.0.0.1:8085'), '/');
        $enabled = (bool) config('services.rust_engine.enabled', true);

        if ($enabled) {
            try {
                $resp = Http::timeout(1)->get($url . '/health');
                if ($resp->ok() && ($resp->json('engine') === 'laundryku-rust')) {
                    return [
                        'online' => true,
                        'mode' => 'rust-native',
                        'url' => $url,
                        'version' => $resp->json('version', '1.0.0'),
                    ];
                }
            } catch (\Throwable) {
                // fallback
            }
        }

        return [
            'online' => false,
            'mode' => 'php-fallback',
            'url' => $url,
            'version' => null,
        ];
    }

    public function calculateQuick(Outlet $outlet, Service $service, float $qty, ?float $targetLat = null, ?float $targetLng = null): array
    {
        $url = rtrim((string) config('services.rust_engine.url', 'http://127.0.0.1:8085'), '/');
        if (config('services.rust_engine.enabled', true)) {
            try {
                $resp = Http::timeout(1)->post($url . '/calculate', [
                    'outlet_lat' => $outlet->latitude,
                    'outlet_lng' => $outlet->longitude,
                    'target_lat' => $targetLat ?? $outlet->latitude,
                    'target_lng' => $targetLng ?? $outlet->longitude,
                    'qty' => $qty,
                    'min_qty' => (float) $service->min_qty,
                    'unit_price' => (float) $service->price,
                    'max_radius_km' => (float) $outlet->max_radius_km,
                    'unit' => $service->unit,
                ]);
                if ($resp->ok() && isset($resp->json()['billable_qty'])) {
                    return $resp->json();
                }
            } catch (\Throwable) {
                // Fallback to authoritative PHP PricingService
            }
        }

        $billable = $this->phpFallback->roundQty($qty, $service);
        $dist = ($targetLat !== null && $targetLng !== null)
            ? $this->phpFallback->calculateDistanceKm($outlet->latitude, $outlet->longitude, $targetLat, $targetLng)
            : 0.0;
        $ship = $this->phpFallback->shippingFeeByDistance($dist, $outlet);

        return [
            'engine' => 'php-fallback',
            'billable_qty' => $billable,
            'subtotal_services' => (int) round($billable * $service->price),
            'distance_km' => $dist,
            'within_radius' => $ship['within_radius'],
            'shipping_fee' => $ship['fee_per_trip'],
        ];
    }
}

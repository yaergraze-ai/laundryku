<?php

namespace App\Http\Controllers;

use App\Models\AutoPromo;
use App\Models\GlobalSetting;
use App\Models\MemberLevel;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Review;
use App\Models\Service;
use App\Models\Voucher;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PublicController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
    ) {
    }

    public function home()
    {
        $outlet = Outlet::active()->first();
        $featuredOrder = Order::with(['outlet', 'items'])
            ->where('ticket_code', 'LDR-261205-0042')
            ->first()
            ?? Order::with(['outlet', 'items'])->latest('id')->first();

        $recommendedServices = Service::with('outlet')
            ->active()
            ->when($outlet, fn ($q) => $q->where('outlet_id', $outlet->id))
            ->where('is_recommended', true)
            ->take(4)
            ->get();

        $activeVouchers = Voucher::active()->orderByDesc('discount_value')->take(3)->get();
        $autoPromos = AutoPromo::where('is_active', true)->take(2)->get();
        $memberLevels = MemberLevel::orderBy('sort_order')->get();
        $reviews = Review::with(['user', 'outlet'])
            ->where('is_published', true)
            ->latest('id')
            ->take(3)
            ->get();

        $outlets = Outlet::active()->get();

        return view('public.home', compact(
            'outlet',
            'outlets',
            'featuredOrder',
            'recommendedServices',
            'activeVouchers',
            'autoPromos',
            'memberLevels',
            'reviews'
        ));
    }

    public function services(Request $request)
    {
        $outlets = Outlet::active()->get();
        $selectedOutletId = (int) ($request->query('outlet_id') ?: ($outlets->first()?->id ?? 1));
        $selectedOutlet = $outlets->firstWhere('id', $selectedOutletId) ?? $outlets->first();

        $services = $selectedOutlet
            ? $selectedOutlet->services()->where('is_active', true)->orderBy('id')->get()
            : collect();
        $addons = $selectedOutlet
            ? $selectedOutlet->addons()->where('is_active', true)->orderBy('id')->get()
            : collect();

        return view('public.services', compact('outlets', 'selectedOutlet', 'services', 'addons'));
    }

    public function estimatePrice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'qty' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
        ]);

        $outlet = Outlet::active()->findOrFail($validated['outlet_id']);
        $service = Service::where('outlet_id', $outlet->id)->where('is_active', true)->findOrFail($validated['service_id']);

        $breakdown = $this->pricing->calculateBreakdown([
            'outlet' => $outlet,
            'service' => $service,
            'qty' => (float) $validated['qty'],
            'addon_ids' => $validated['addon_ids'] ?? [],
        ]);

        return response()->json([
            'billable_qty' => $breakdown['billable_qty'],
            'unit' => $service->unit,
            'subtotal_services' => $breakdown['subtotal_services'],
            'subtotal_addons' => $breakdown['subtotal_addons'],
            'total_amount' => $breakdown['total_amount'],
            'note' => "Min. {$service->min_qty} {$service->unit} · Estimasi selesai {$service->estimated_hours} jam di {$outlet->name}.",
        ]);
    }

    public function serviceArea()
    {
        $outlets = Outlet::active()->get();
        $primaryOutlet = $outlets->first();
        $tiers = [
            '0 - 2 km' => (int) GlobalSetting::getValue('shipping_tier_2km', 3000),
            '2 - 5 km' => (int) GlobalSetting::getValue('shipping_tier_5km', 7000),
            '5 - 8 km' => (int) GlobalSetting::getValue('shipping_tier_8km', 12000),
        ];

        return view('public.service-area', compact('outlets', 'primaryOutlet', 'tiers'));
    }

    /**
     * Curated Cirebon reference landmarks for resilient offline/fallback geocoding.
     */
    private function localCirebonSpots(): array
    {
        return [
            [
                'key' => 'plumbon',
                'lat' => -6.7058,
                'lng' => 108.4744,
                'label' => 'Jl. Raya Plumbon, Kec. Plumbon, Kab. Cirebon, Jawa Barat 45155',
                'street' => 'Jl. Raya Plumbon',
                'village' => 'Plumbon',
                'district' => 'Plumbon',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45155',
            ],
            [
                'key' => 'karangmulya',
                'lat' => -6.7165,
                'lng' => 108.4852,
                'label' => 'Desa Karangmulya, Kec. Plumbon, Kab. Cirebon, Jawa Barat 45155',
                'street' => 'Jl. Karangmulya',
                'village' => 'Karangmulya',
                'district' => 'Plumbon',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45155',
            ],
            [
                'key' => 'kedungdawa',
                'lat' => -6.7192,
                'lng' => 108.5110,
                'label' => 'Desa Kedungdawa, Kec. Kedawung, Kab. Cirebon, Jawa Barat 45153',
                'street' => 'Jl. Kedungdawa',
                'village' => 'Kedungdawa',
                'district' => 'Kedawung',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45153',
            ],
            [
                'key' => 'weru',
                'lat' => -6.7095,
                'lng' => 108.4981,
                'label' => 'Desa Weru Lor, Kec. Weru, Kab. Cirebon, Jawa Barat 45154',
                'street' => 'Jl. Fatahillah',
                'village' => 'Weru Lor',
                'district' => 'Weru',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45154',
            ],
            [
                'key' => 'kesambi',
                'lat' => -6.7320,
                'lng' => 108.5523,
                'label' => 'Jl. Kesambi Raya, Kec. Kesambi, Kota Cirebon, Jawa Barat 45134',
                'street' => 'Jl. Kesambi Raya',
                'village' => 'Kesambi',
                'district' => 'Kesambi',
                'city' => 'Kota Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45134',
            ],
            [
                'key' => 'palimanan',
                'lat' => -6.7105,
                'lng' => 108.4368,
                'label' => 'Pasar Palimanan, Kec. Palimanan, Kab. Cirebon, Jawa Barat 45161',
                'street' => 'Jl. Raya Palimanan',
                'village' => 'Pegagan',
                'district' => 'Palimanan',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45161',
            ],
            [
                'key' => 'sumber',
                'lat' => -6.7595,
                'lng' => 108.4819,
                'label' => 'Alun-Alun Sumber, Kec. Sumber, Kab. Cirebon, Jawa Barat 45611',
                'street' => 'Jl. R. Dewi Sartika',
                'village' => 'Sumber',
                'district' => 'Sumber',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45611',
            ],
            [
                'key' => 'harjamukti',
                'lat' => -6.7485,
                'lng' => 108.5542,
                'label' => 'Perumnas Harjamukti, Kec. Harjamukti, Kota Cirebon, Jawa Barat 45143',
                'street' => 'Jl. Jend. Ahmad Yani',
                'village' => 'Larangan',
                'district' => 'Harjamukti',
                'city' => 'Kota Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45143',
            ],
            [
                'key' => 'kejaksan',
                'lat' => -6.7064,
                'lng' => 108.5570,
                'label' => 'Stasiun Kejaksan, Kec. Kejaksan, Kota Cirebon, Jawa Barat 45123',
                'street' => 'Jl. Siliwangi',
                'village' => 'Kebonbaru',
                'district' => 'Kejaksan',
                'city' => 'Kota Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45123',
            ],
            [
                'key' => 'talun',
                'lat' => -6.7540,
                'lng' => 108.5162,
                'label' => 'Kec. Talun (Cirebon Selatan), Kab. Cirebon, Jawa Barat 45171',
                'street' => 'Jl. Pangeran Cakrabuana',
                'village' => 'Kecomberan',
                'district' => 'Talun',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45171',
            ],
            [
                'key' => 'tengah tani',
                'lat' => -6.7104,
                'lng' => 108.5236,
                'label' => 'Kec. Tengah Tani, Kab. Cirebon, Jawa Barat 45174',
                'street' => 'Jl. Ir. H. Juanda',
                'village' => 'Battembat',
                'district' => 'Tengah Tani',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45174',
            ],
            [
                'key' => 'arjawinangun',
                'lat' => -6.6476,
                'lng' => 108.4139,
                'label' => 'Kec. Arjawinangun, Kab. Cirebon, Jawa Barat 45162',
                'street' => 'Jl. By Pass Arjawinangun',
                'village' => 'Arjawinangun',
                'district' => 'Arjawinangun',
                'city' => 'Kab. Cirebon',
                'province' => 'Jawa Barat',
                'postcode' => '45162',
            ],
        ];
    }

    private function formatNominatimItem(array $hit): array
    {
        $addr = is_array($hit['address'] ?? null) ? $hit['address'] : [];
        $road = (string) ($addr['road'] ?? $addr['residential'] ?? $addr['pedestrian'] ?? '');
        $house = (string) ($addr['house_number'] ?? '');
        $street = trim($road . ($house !== '' ? ' No. ' . $house : ''));

        return [
            'lat' => (float) ($hit['lat'] ?? 0),
            'lng' => (float) ($hit['lon'] ?? $hit['lng'] ?? 0),
            'label' => (string) ($hit['display_name'] ?? $street),
            'street' => $street,
            'village' => (string) ($addr['village'] ?? $addr['suburb'] ?? $addr['hamlet'] ?? ''),
            'district' => (string) ($addr['city_district'] ?? $addr['subdistrict'] ?? $addr['district'] ?? $addr['county'] ?? ''),
            'city' => (string) ($addr['city'] ?? $addr['regency'] ?? $addr['town'] ?? $addr['municipality'] ?? ''),
            'province' => (string) ($addr['state'] ?? 'Jawa Barat'),
            'postcode' => (string) ($addr['postcode'] ?? ''),
        ];
    }

    public function geocode(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['message' => 'Masukkan minimal 3 karakter alamat/kelurahan.'], 422);
        }

        try {
            $resp = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'LaundryKu-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q . ', Cirebon, Indonesia',
                    'format' => 'json',
                    'addressdetails' => 1,
                    'limit' => 5,
                ]);

            if ($resp->ok() && is_array($resp->json()) && ! empty($resp->json()[0])) {
                $results = collect($resp->json())
                    ->take(5)
                    ->map(fn ($hit) => $this->formatNominatimItem((array) $hit))
                    ->values()
                    ->all();
                $first = $results[0];

                return response()->json([
                    'lat' => $first['lat'],
                    'lng' => $first['lng'],
                    'label' => $first['label'],
                    'results' => $results,
                ]);
            }
        } catch (\Throwable) {
            // Fall through to local reference points
        }

        $lower = strtolower($q);
        $localMatches = collect($this->localCirebonSpots())
            ->filter(fn ($spot) => str_contains($lower, $spot['key'])
                || str_contains(strtolower($spot['label']), $lower)
                || str_contains(strtolower($spot['district']), $lower)
                || str_contains(strtolower($spot['village']), $lower))
            ->map(function ($spot) {
                unset($spot['key']);
                return $spot;
            })
            ->values()
            ->all();

        if (! empty($localMatches)) {
            $first = $localMatches[0];

            return response()->json([
                'lat' => $first['lat'],
                'lng' => $first['lng'],
                'label' => $first['label'],
                'results' => $localMatches,
            ]);
        }

        return response()->json(['message' => 'Alamat tidak ditemukan secara otomatis. Geser pin peta ke titik lokasi Anda.'], 404);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        try {
            $resp = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'LaundryKu-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $lat,
                    'lon' => $lng,
                    'format' => 'json',
                    'addressdetails' => 1,
                ]);

            if ($resp->ok() && ! empty($resp->json()['display_name'])) {
                $item = $this->formatNominatimItem((array) $resp->json());
                $item['lat'] = $lat;
                $item['lng'] = $lng;

                return response()->json($item);
            }
        } catch (\Throwable) {
            // Fall through to nearest Cirebon landmark
        }

        $spots = $this->localCirebonSpots();
        $nearest = $spots[0];
        $minDist = INF;
        foreach ($spots as $spot) {
            $dist = $this->pricing->calculateDistanceKm($lat, $lng, $spot['lat'], $spot['lng']);
            if ($dist < $minDist) {
                $minDist = $dist;
                $nearest = $spot;
            }
        }
        unset($nearest['key']);
        $nearest['lat'] = $lat;
        $nearest['lng'] = $lng;

        return response()->json($nearest);
    }

    public function checkShipping(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $outlet = Outlet::active()->findOrFail($validated['outlet_id']);
        $distance = $this->pricing->calculateDistanceKm(
            $outlet->latitude,
            $outlet->longitude,
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        $check = $this->pricing->shippingFeeByDistance($distance, $outlet);

        return response()->json(array_merge(['distance_km' => $distance], $check));
    }

    public function trackOrder(Request $request)
    {
        $ticket = strtoupper(trim((string) $request->query('tiket', '')));
        $last4 = preg_replace('/\D/', '', (string) $request->query('telepon4', ''));

        $order = null;
        $error = null;

        if ($ticket !== '') {
            if (strlen($last4) !== 4) {
                $error = 'Masukkan 4 digit terakhir nomor WhatsApp pemesan untuk menjaga privasi.';
            } else {
                $candidate = Order::with(['outlet', 'items', 'statusHistories'])
                    ->where('ticket_code', $ticket)
                    ->first();

                if (! $candidate || substr(preg_replace('/\D/', '', $candidate->customer_phone), -4) !== $last4) {
                    $error = 'Tiket atau 4 digit terakhir WhatsApp tidak cocok.';
                } else {
                    $order = $candidate;
                }
            }
        }

        return view('public.track', compact('ticket', 'last4', 'order', 'error'));
    }

    public function reviews(Request $request)
    {
        $outlets = Outlet::active()->get();
        $outletId = (int) ($request->query('outlet_id') ?: ($outlets->first()?->id ?? 1));
        $selectedOutlet = $outlets->firstWhere('id', $outletId) ?? $outlets->first();
        $serviceFilter = trim((string) $request->query('layanan', ''));
        $starFilter = (string) $request->query('bintang', '');

        $baseQuery = Review::with(['user', 'outlet', 'order.items'])
            ->where('is_published', true)
            ->when($selectedOutlet, fn ($q) => $q->where('outlet_id', $selectedOutlet->id));

        $allOutletReviews = (clone $baseQuery)->get();
        $totalReviews = $allOutletReviews->count();
        $avgRating = $totalReviews > 0 ? round($allOutletReviews->avg('rating'), 1) : 0.0;

        $trackedTags = ['Wangi & Bersih', 'Tepat Waktu', 'Lipatan Rapi', 'Kurir Ramah'];
        $tagStats = [];
        foreach ($trackedTags as $tag) {
            $hits = $allOutletReviews->filter(fn ($r) => is_array($r->tags) && in_array($tag, $r->tags, true))->count();
            $tagStats[] = [
                'label' => $tag,
                'pct' => $totalReviews > 0 ? (int) round(($hits / $totalReviews) * 100) : 0,
            ];
        }

        $query = clone $baseQuery;
        if ($serviceFilter !== '') {
            $query->whereHas('order.items', fn ($q) => $q->where('service_code', $serviceFilter));
        }
        if ($starFilter === '5') {
            $query->where('rating', 5);
        } elseif ($starFilter === '4') {
            $query->where('rating', 4);
        } elseif ($starFilter === 'low') {
            $query->where('rating', '<=', 3);
        }

        $reviews = $query->latest('id')->paginate(10)->withQueryString();
        $services = $selectedOutlet
            ? $selectedOutlet->services()->where('is_active', true)->orderBy('id')->get()
            : collect();

        return view('public.reviews', compact(
            'outlets',
            'selectedOutlet',
            'services',
            'serviceFilter',
            'starFilter',
            'totalReviews',
            'avgRating',
            'tagStats',
            'reviews'
        ));
    }

    public function faq()
    {
        $policy = GlobalSetting::getValue('compensation_policy');
        $freeMin = (int) GlobalSetting::getValue('free_shipping_min_spend', 75000);
        $freeKm = (int) GlobalSetting::getValue('free_shipping_max_km', 5);

        return view('public.faq', compact('policy', 'freeMin', 'freeKm'));
    }
}

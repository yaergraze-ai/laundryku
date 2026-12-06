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

    public function geocode(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['message' => 'Masukkan minimal 3 karakter alamat/kelurahan.'], 422);
        }

        // Known local Cirebon fallback landmarks so map search still succeeds offline
        $localSpots = [
            'plumbon' => ['lat' => -6.7058, 'lng' => 108.4744, 'label' => 'Plumbon, Kabupaten Cirebon'],
            'karangmulya' => ['lat' => -6.7165, 'lng' => 108.4852, 'label' => 'Karangmulya, Plumbon'],
            'kedungdawa' => ['lat' => -6.7192, 'lng' => 108.5110, 'label' => 'Kedungdawa, Cirebon'],
            'weru' => ['lat' => -6.7095, 'lng' => 108.4981, 'label' => 'Weru Lor, Cirebon'],
            'kesambi' => ['lat' => -6.7320, 'lng' => 108.5523, 'label' => 'Kesambi, Kota Cirebon'],
            'palimanan' => ['lat' => -6.7105, 'lng' => 108.4368, 'label' => 'Palimanan, Cirebon'],
        ];

        try {
            $resp = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'LaundryKu-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q . ', Cirebon, Indonesia',
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if ($resp->ok() && ! empty($resp->json()[0])) {
                $hit = $resp->json()[0];

                return response()->json([
                    'lat' => (float) $hit['lat'],
                    'lng' => (float) $hit['lon'],
                    'label' => $hit['display_name'] ?? $q,
                ]);
            }
        } catch (\Throwable) {
            // Fall through to local reference points
        }

        $lower = strtolower($q);
        foreach ($localSpots as $key => $spot) {
            if (str_contains($lower, $key)) {
                return response()->json($spot);
            }
        }

        return response()->json(['message' => 'Alamat tidak ditemukan secara otomatis. Silakan klik titik lokasi langsung di peta.'], 404);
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

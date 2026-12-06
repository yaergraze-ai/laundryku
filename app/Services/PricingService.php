<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\AutoPromo;
use App\Models\GlobalSetting;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;

class PricingService
{
    public function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    public function shippingFeeByDistance(float $distanceKm, Outlet $outlet): array
    {
        if ($distanceKm > $outlet->max_radius_km) {
            return [
                'within_radius' => false,
                'fee_per_trip' => 0,
                'message' => "Lokasi berjarak {$distanceKm} km (di luar radius {$outlet->max_radius_km} km {$outlet->name}). Pilih metode antar sendiri ke outlet.",
            ];
        }

        $tier2 = (int) GlobalSetting::getValue('shipping_tier_2km', 3000);
        $tier5 = (int) GlobalSetting::getValue('shipping_tier_5km', 7000);
        $tier8 = (int) GlobalSetting::getValue('shipping_tier_8km', 12000);

        $fee = match (true) {
            $distanceKm <= 2.0 => $tier2,
            $distanceKm <= 5.0 => $tier5,
            default => $tier8,
        };

        return [
            'within_radius' => true,
            'fee_per_trip' => $fee,
            'message' => "Dalam jangkauan {$outlet->name} ({$distanceKm} km · ongkir Rp" . number_format($fee, 0, ',', '.') . '/jalan).',
        ];
    }

    public function roundQty(float $rawQty, Service $service): float
    {
        $qty = max((float) $service->min_qty, $rawQty);
        if ($service->unit === 'kg') {
            return ceil($qty * 2) / 2;
        }

        return ceil($qty);
    }

    /**
     * Authoritative server-side breakdown used by Calculator, Wizard preview, Order creation, and Weighing recalculation.
     */
    public function calculateBreakdown(array $params): array
    {
        /** @var Outlet $outlet */
        $outlet = $params['outlet'];
        /** @var Service $service */
        $service = $params['service'];
        /** @var ?User $member */
        $member = $params['member'] ?? null;

        $billableQty = $this->roundQty((float) ($params['qty'] ?? $service->min_qty), $service);
        $subtotalServices = (int) round($billableQty * $service->price);

        $addonIds = $params['addon_ids'] ?? [];
        $addons = Addon::where('outlet_id', $outlet->id)
            ->where('is_active', true)
            ->whereIn('id', $addonIds)
            ->get();

        $addonLines = [];
        $subtotalAddons = 0;
        foreach ($addons as $addon) {
            $qtyMult = $addon->charge_type === 'per_kg' ? $billableQty : 1;
            $line = (int) round($addon->price * $qtyMult);
            $subtotalAddons += $line;
            $addonLines[] = [
                'addon' => $addon,
                'line_total' => $line,
            ];
        }

        $grossOrder = $subtotalServices + $subtotalAddons;

        $pickupMethod = $params['pickup_method'] ?? 'self_dropoff';
        $returnMethod = $params['return_method'] ?? 'self_pickup';
        $distanceKm = (float) ($params['distance_km'] ?? 0);

        $shippingCheck = $this->shippingFeeByDistance($distanceKm, $outlet);
        $baseTripFee = $shippingCheck['within_radius'] ? $shippingCheck['fee_per_trip'] : 0;

        $pickupFee = $pickupMethod === 'pickup_courier' ? $baseTripFee : 0;
        $deliveryFee = $returnMethod === 'delivery_courier' ? $baseTripFee : 0;

        // Global free shipping rule
        $freeShipMin = (int) GlobalSetting::getValue('free_shipping_min_spend', 75000);
        $freeShipMaxKm = (float) GlobalSetting::getValue('free_shipping_max_km', 5);
        $freeShippingApplied = false;
        if ($grossOrder >= $freeShipMin && $distanceKm <= $freeShipMaxKm && ($pickupFee > 0 || $deliveryFee > 0)) {
            $pickupFee = 0;
            $deliveryFee = 0;
            $freeShippingApplied = true;
        }

        // Member discount
        $memberDiscount = 0;
        $memberLevelName = null;
        $memberDiscountPercent = 0;
        if ($member && $member->memberLevel) {
            $memberLevelName = $member->memberLevel->name;
            $memberDiscountPercent = (float) $member->memberLevel->discount_percent;
            $memberDiscount = (int) floor($grossOrder * ($memberDiscountPercent / 100));
        }

        // Active Auto Promo (day-of-week based)
        $todayIso = (int) now()->isoWeekday();
        $autoPromo = AutoPromo::where('is_active', true)
            ->where(function ($q) use ($outlet) {
                $q->whereNull('outlet_id')->orWhere('outlet_id', $outlet->id);
            })
            ->get()
            ->first(function (AutoPromo $promo) use ($todayIso, $grossOrder) {
                $days = array_map('intval', $promo->active_days ?? []);

                return in_array($todayIso, $days, true) && $grossOrder >= $promo->min_spend;
            });

        $autoPromoDiscount = 0;
        if ($autoPromo) {
            $rawAuto = (int) floor($grossOrder * ($autoPromo->discount_percent / 100));
            $autoPromoDiscount = min($rawAuto, $autoPromo->max_discount);
        }

        // Voucher check
        $voucherCode = strtoupper(trim((string) ($params['voucher_code'] ?? '')));
        $voucher = null;
        $voucherError = null;
        $voucherDiscount = 0;
        if ($voucherCode !== '') {
            $voucherResult = $this->evaluateVoucher(
                code: $voucherCode,
                outlet: $outlet,
                member: $member,
                grossOrder: $grossOrder,
                shippingTotal: $pickupFee + $deliveryFee
            );
            $voucher = $voucherResult['voucher'];
            $voucherError = $voucherResult['error'];
            $voucherDiscount = $voucherResult['discount'];

            if ($voucher && ! $voucher->can_stack_member_discount) {
                $memberDiscount = 0;
            }
        }

        // Cap combined promo/member/voucher discount to global max_discount_percent
        $maxDiscountPercent = (float) GlobalSetting::getValue('max_discount_percent', 30);
        $maxDiscountCap = (int) floor($grossOrder * ($maxDiscountPercent / 100));

        // Free shipping voucher discounts shipping rather than order subtotal
        $shippingDiscount = ($voucher && $voucher->discount_type === 'free_shipping') ? $voucherDiscount : 0;
        $orderVoucherDiscount = ($voucher && $voucher->discount_type !== 'free_shipping') ? $voucherDiscount : 0;

        $totalOrderDiscounts = $memberDiscount + $autoPromoDiscount + $orderVoucherDiscount;
        if ($totalOrderDiscounts > $maxDiscountCap) {
            $excess = $totalOrderDiscounts - $maxDiscountCap;
            if ($orderVoucherDiscount >= $excess) {
                $orderVoucherDiscount -= $excess;
            } else {
                $remainingExcess = $excess - $orderVoucherDiscount;
                $orderVoucherDiscount = 0;
                $autoPromoDiscount = max(0, $autoPromoDiscount - $remainingExcess);
            }
        }

        $manualDiscount = max(0, (int) ($params['manual_discount'] ?? 0));
        $netShipping = max(0, ($pickupFee + $deliveryFee) - $shippingDiscount);

        $beforePoints = max(0, ($grossOrder + $netShipping) - ($memberDiscount + $autoPromoDiscount + $orderVoucherDiscount + $manualDiscount));

        // Points redemption: 1 point = Rp100, multiples of 10, max max_points_percent of bill
        $requestedPoints = max(0, (int) ($params['points_to_redeem'] ?? 0));
        $pointsRedeemed = 0;
        $pointsDiscount = 0;
        if ($member && $requestedPoints >= 10 && $beforePoints > 0) {
            $maxPointsPct = (float) GlobalSetting::getValue('max_points_percent', 50);
            $maxPointValue = (int) floor($beforePoints * ($maxPointsPct / 100));
            $maxPointsByRule = (int) floor($maxPointValue / 100);
            $usablePoints = min($requestedPoints, $member->points, $maxPointsByRule);
            $usablePoints = (int) (floor($usablePoints / 10) * 10);
            if ($usablePoints >= 10) {
                $pointsRedeemed = $usablePoints;
                $pointsDiscount = $usablePoints * 100;
            }
        }

        $finalTotal = max(0, $beforePoints - $pointsDiscount);

        // DP requirement for new/first-time member with high bill
        $dpThreshold = (int) GlobalSetting::getValue('new_member_dp_threshold', 150000);
        $isNewMember = $member ? $member->orders()->where('status', '!=', 'dibatalkan')->count() === 0 : true;
        $dpRequired = $isNewMember && $finalTotal >= $dpThreshold;

        return [
            'billable_qty' => $billableQty,
            'subtotal_services' => $subtotalServices,
            'subtotal_addons' => $subtotalAddons,
            'addon_lines' => $addonLines,
            'gross_order' => $grossOrder,
            'distance_km' => $distanceKm,
            'within_radius' => $shippingCheck['within_radius'],
            'shipping_message' => $shippingCheck['message'],
            'pickup_fee' => $pickupFee,
            'delivery_fee' => $deliveryFee,
            'free_shipping_applied' => $freeShippingApplied,
            'member_level_name' => $memberLevelName,
            'member_discount_percent' => $memberDiscountPercent,
            'member_discount_amount' => $memberDiscount,
            'auto_promo' => $autoPromo,
            'auto_promo_amount' => $autoPromoDiscount,
            'voucher' => $voucher,
            'voucher_error' => $voucherError,
            'voucher_discount_amount' => $orderVoucherDiscount + $shippingDiscount,
            'shipping_discount' => $shippingDiscount,
            'manual_discount_amount' => $manualDiscount,
            'points_redeemed' => $pointsRedeemed,
            'points_discount_amount' => $pointsDiscount,
            'total_amount' => $finalTotal,
            'dp_required' => $dpRequired,
        ];
    }

    public function evaluateVoucher(string $code, Outlet $outlet, ?User $member, int $grossOrder, int $shippingTotal): array
    {
        $voucher = Voucher::where('code', $code)->first();
        if (! $voucher || ! $voucher->is_active) {
            return ['voucher' => null, 'discount' => 0, 'error' => 'Kode voucher tidak ditemukan atau sedang nonaktif.'];
        }

        $today = now()->toDateString();
        if (($voucher->valid_from && $voucher->valid_from->toDateString() > $today) || $voucher->valid_until->toDateString() < $today) {
            return ['voucher' => null, 'discount' => 0, 'error' => 'Masa berlaku voucher sudah habis atau belum dimulai.'];
        }

        if ($voucher->outlet_id !== null && $voucher->outlet_id !== $outlet->id) {
            return ['voucher' => null, 'discount' => 0, 'error' => "Voucher {$voucher->code} tidak berlaku di {$outlet->name}."];
        }

        if ($voucher->quota_used >= $voucher->quota_total) {
            return ['voucher' => null, 'discount' => 0, 'error' => 'Kuota pemakaian voucher sudah habis.'];
        }

        if ($grossOrder < $voucher->min_spend) {
            return ['voucher' => null, 'discount' => 0, 'error' => 'Minimal belanja untuk voucher ini Rp' . number_format($voucher->min_spend, 0, ',', '.') . '.'];
        }

        if ($member) {
            if ($voucher->first_order_only) {
                $existingCount = Order::where('user_id', $member->id)->where('status', '!=', 'dibatalkan')->count();
                if ($existingCount > 0) {
                    return ['voucher' => null, 'discount' => 0, 'error' => 'Voucher ini khusus untuk pesanan pertama member baru.'];
                }
            }

            $memberUsed = VoucherUsage::where('voucher_id', $voucher->id)->where('user_id', $member->id)->count();
            if ($memberUsed >= $voucher->per_member_limit) {
                return ['voucher' => null, 'discount' => 0, 'error' => 'Batas penggunaan voucher per member sudah tercapai.'];
            }
        }

        $discount = match ($voucher->discount_type) {
            'percent' => min((int) floor($grossOrder * ($voucher->discount_value / 100)), $voucher->max_discount ?? $grossOrder),
            'fixed' => min($voucher->discount_value, $grossOrder),
            'free_shipping' => min($shippingTotal, $voucher->max_discount ?? $voucher->discount_value),
            default => 0,
        };

        return ['voucher' => $voucher, 'discount' => $discount, 'error' => null];
    }
}

<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\Voucher;
use App\Services\OrderWorkflowService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderWizardController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly OrderWorkflowService $workflow,
    ) {
    }

    public function create(Request $request)
    {
        $member = $request->user()->load(['memberLevel', 'addresses']);
        $outlets = Outlet::active()->get();
        $selectedOutletId = (int) ($request->query('outlet_id') ?: ($member->preferred_outlet_id ?: ($outlets->first()?->id ?? 1)));
        $selectedOutlet = $outlets->firstWhere('id', $selectedOutletId) ?? $outlets->first();

        $services = $selectedOutlet
            ? Service::where('outlet_id', $selectedOutlet->id)->where('is_active', true)->orderBy('id')->get()
            : collect();
        $addons = $selectedOutlet
            ? Addon::where('outlet_id', $selectedOutlet->id)->where('is_active', true)->orderBy('id')->get()
            : collect();

        $preselectedServiceId = (int) $request->query('service_id', 0);
        $today = now()->toDateString();

        $pickupSlots = $selectedOutlet
            ? TimeSlot::where('outlet_id', $selectedOutlet->id)
                ->where('slot_type', 'pickup')
                ->whereDate('slot_date', $today)
                ->orderBy('time_range')
                ->get()
            : collect();

        $deliverySlots = $selectedOutlet
            ? TimeSlot::where('outlet_id', $selectedOutlet->id)
                ->where('slot_type', 'delivery')
                ->whereDate('slot_date', now()->addDays(2)->toDateString())
                ->orderBy('time_range')
                ->get()
            : collect();

        $vouchers = Voucher::active()->get();

        return view('member.wizard', compact(
            'member',
            'outlets',
            'selectedOutlet',
            'services',
            'addons',
            'preselectedServiceId',
            'pickupSlots',
            'deliverySlots',
            'vouchers'
        ));
    }

    public function slots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'type' => ['required', 'in:pickup,delivery'],
            'date' => ['required', 'date'],
        ]);

        $slots = TimeSlot::where('outlet_id', $validated['outlet_id'])
            ->where('slot_type', $validated['type'])
            ->whereDate('slot_date', $validated['date'])
            ->orderBy('time_range')
            ->get()
            ->map(fn (TimeSlot $s) => [
                'id' => $s->id,
                'time_range' => $s->time_range,
                'quota' => $s->quota,
                'remaining' => $s->remainingQuota(),
                'available' => $s->isAvailable(),
            ]);

        return response()->json(['slots' => $slots]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'estimated_qty' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
            'pickup_method' => ['required', 'in:pickup_courier,self_dropoff'],
            'return_method' => ['required', 'in:delivery_courier,self_pickup'],
            'pickup_lat' => ['nullable', 'numeric'],
            'pickup_lng' => ['nullable', 'numeric'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'points_to_redeem' => ['nullable', 'integer', 'min:0'],
        ]);

        $outlet = Outlet::active()->findOrFail($validated['outlet_id']);
        $service = Service::where('outlet_id', $outlet->id)->where('is_active', true)->findOrFail($validated['service_id']);
        $member = $request->user()->load('memberLevel');

        $distanceKm = 0.0;
        if (($validated['pickup_method'] === 'pickup_courier' || $validated['return_method'] === 'delivery_courier')
            && ! empty($validated['pickup_lat']) && ! empty($validated['pickup_lng'])) {
            $distanceKm = $this->pricing->calculateDistanceKm(
                $outlet->latitude,
                $outlet->longitude,
                (float) $validated['pickup_lat'],
                (float) $validated['pickup_lng']
            );
        }

        $breakdown = $this->pricing->calculateBreakdown([
            'outlet' => $outlet,
            'service' => $service,
            'member' => $member,
            'qty' => (float) $validated['estimated_qty'],
            'addon_ids' => $validated['addon_ids'] ?? [],
            'pickup_method' => $validated['pickup_method'],
            'return_method' => $validated['return_method'],
            'distance_km' => $distanceKm,
            'voucher_code' => $validated['voucher_code'] ?? '',
            'points_to_redeem' => (int) ($validated['points_to_redeem'] ?? 0),
        ]);

        return response()->json([
            'service_name' => $service->name,
            'unit' => $service->unit,
            'billable_qty' => $breakdown['billable_qty'],
            'subtotal_services' => $breakdown['subtotal_services'],
            'subtotal_addons' => $breakdown['subtotal_addons'],
            'pickup_fee' => $breakdown['pickup_fee'],
            'delivery_fee' => $breakdown['delivery_fee'],
            'member_discount_amount' => $breakdown['member_discount_amount'],
            'auto_promo_amount' => $breakdown['auto_promo_amount'],
            'voucher_discount_amount' => $breakdown['voucher_discount_amount'],
            'voucher_error' => $breakdown['voucher_error'],
            'points_discount_amount' => $breakdown['points_discount_amount'],
            'total_amount' => $breakdown['total_amount'],
            'dp_required' => $breakdown['dp_required'],
            'within_radius' => $breakdown['within_radius'],
            'shipping_message' => $breakdown['shipping_message'],
        ]);
    }

    public function store(Request $request)
    {
        $needsCourierAddress = ($request->input('pickup_method') === 'pickup_courier')
            || ($request->input('return_method') === 'delivery_courier');

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'estimated_qty' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
            'pickup_method' => ['required', 'in:pickup_courier,self_dropoff'],
            'return_method' => ['required', 'in:delivery_courier,self_pickup'],
            'pickup_address' => [Rule::requiredIf($needsCourierAddress), 'nullable', 'string', 'max:500'],
            'pickup_note' => ['nullable', 'string', 'max:255'],
            'pickup_lat' => [Rule::requiredIf($needsCourierAddress), 'nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => [Rule::requiredIf($needsCourierAddress), 'nullable', 'numeric', 'between:-180,180'],
            'pickup_slot_id' => ['required_if:pickup_method,pickup_courier', 'nullable', 'integer', 'exists:time_slots,id'],
            'delivery_slot_id' => ['nullable', 'integer', 'exists:time_slots,id'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'points_to_redeem' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['required', 'in:qris,va_bca,bank_transfer,ewallet,cod,cash'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $order = $this->workflow->createOnlineOrder($request->user(), $validated);
        } catch (\PDOException $e) {
            report($e);

            return back()->withInput()->withErrors(['wizard' => 'Terjadi gangguan saat membuat pesanan. Silakan coba lagi.']);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['wizard' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['wizard' => 'Terjadi gangguan saat membuat pesanan. Silakan coba lagi.']);
        }

        if (in_array($order->payment_method, ['qris', 'va_bca', 'bank_transfer', 'ewallet'], true)) {
            return redirect()->route('member.orders.pay', $order)
                ->with('success', "Pesanan {$order->ticket_code} berhasil dibuat! Silakan selesaikan pembayaran.");
        }

        return redirect()->route('member.orders.show', $order)
            ->with('success', "Pesanan {$order->ticket_code} berhasil dibuat!");
    }
}

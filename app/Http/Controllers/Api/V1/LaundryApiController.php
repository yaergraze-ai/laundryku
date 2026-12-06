<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\Voucher;
use App\Services\MidtransCoreService;
use App\Services\RealtimeBroadcaster;
use App\Services\RustEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaundryApiController extends Controller
{
    public function __construct(
        private readonly RustEngineClient $rustEngine,
        private readonly RealtimeBroadcaster $realtime,
        private readonly MidtransCoreService $midtrans,
    ) {
    }

    public function health(): JsonResponse
    {
        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'status' => $dbOk ? 'ok' : 'degraded',
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'database' => $dbOk ? 'connected' : 'error',
            'rust_engine' => $this->rustEngine->healthStatus(),
            'socketio' => $this->realtime->healthStatus(),
            'midtrans_core' => [
                'configured' => $this->midtrans->isConfigured(),
                'environment' => config('services.midtrans.is_production') ? 'production' : 'sandbox',
            ],
        ]);
    }

    public function services(Request $request): JsonResponse
    {
        $outlets = Outlet::active()->get(['id', 'code', 'name', 'address', 'latitude', 'longitude', 'max_radius_km', 'open_time', 'close_time']);
        $outletId = (int) ($request->query('outlet_id') ?: ($outlets->first()?->id ?? 1));

        $services = Service::where('outlet_id', $outletId)->where('is_active', true)->orderBy('id')->get();
        $addons = Addon::where('outlet_id', $outletId)->where('is_active', true)->orderBy('id')->get();
        $vouchers = Voucher::active()->get(['code', 'name', 'description', 'discount_type', 'discount_value', 'min_spend', 'valid_until']);

        return response()->json([
            'outlets' => $outlets,
            'active_outlet_id' => $outletId,
            'services' => $services,
            'addons' => $addons,
            'vouchers' => $vouchers,
        ]);
    }

    public function track(Request $request, string $ticket): JsonResponse
    {
        $last4 = preg_replace('/\D/', '', (string) $request->query('telepon4', ''));
        if (strlen($last4) !== 4) {
            return response()->json(['message' => 'Parameter ?telepon4=XXXX (4 digit terakhir WhatsApp) wajib disertakan.'], 422);
        }

        $order = Order::with(['outlet:id,name,code', 'items:id,order_id,service_name,unit,estimated_qty,final_qty,line_total', 'statusHistories'])
            ->where('ticket_code', strtoupper(trim($ticket)))
            ->first();

        if (! $order || substr(preg_replace('/\D/', '', $order->customer_phone), -4) !== $last4) {
            return response()->json(['message' => 'Tiket atau 4 digit terakhir WhatsApp tidak cocok.'], 404);
        }

        return response()->json([
            'ticket_code' => $order->ticket_code,
            'outlet' => $order->outlet?->name,
            'customer_masked' => $order->maskedCustomerName(),
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_status' => $order->payment_status,
            'payment_label' => $order->paymentStatusLabel(),
            'progress_step' => $order->currentProgressStep(),
            'total_amount' => $order->total_amount,
            'estimated_finish_at' => $order->estimated_finish_at?->toIso8601String(),
            'items' => $order->items,
            'timeline' => $order->statusHistories->map(function ($h) use ($order) {
                $actor = $h->changed_by_name ?? 'Sistem';
                if (($order->user_id && $h->changed_by_user_id === $order->user_id) || strcasecmp($actor, $order->customer_name) === 0) {
                    $actor = $order->maskedCustomerName();
                }

                return [
                    'status' => $h->status,
                    'title' => $h->title,
                    'note' => $h->note,
                    'actor' => $actor,
                    'at' => $h->created_at?->toIso8601String(),
                ];
            }),
        ]);
    }
}

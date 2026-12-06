<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\MidtransCoreService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransCoreService $midtrans,
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->midtrans->verifyWebhookSignature($payload)) {
            $this->auditLog->record(
                action: 'midtrans_webhook_invalid_signature',
                targetType: 'Payment',
                targetId: null,
                newValues: [
                    'order_id' => $payload['order_id'] ?? null,
                    'status_code' => $payload['status_code'] ?? null,
                ],
                request: $request
            );

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        if (str_starts_with((string) ($payload['order_id'] ?? ''), 'payment_notif_test_')) {
            return response()->json([
                'ok' => true,
                'test_notification' => true,
            ]);
        }

        try {
            $payment = $this->midtrans->handleNotification($payload);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Transaksi pembayaran tidak ditemukan.'], 404);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal memproses notifikasi pembayaran.'], 500);
        }

        return response()->json([
            'ok' => true,
            'midtrans_order_id' => $payment->midtrans_order_id,
            'payment_status' => $payment->status,
        ]);
    }
}

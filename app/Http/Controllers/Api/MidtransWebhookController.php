<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\MidtransCoreService;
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

        try {
            $payment = $this->midtrans->handleNotification($payload);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json([
            'ok' => true,
            'midtrans_order_id' => $payment->midtrans_order_id,
            'payment_status' => $payment->status,
        ]);
    }
}

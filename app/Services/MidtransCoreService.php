<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransCoreService
{
    public const SUPPORTED_CHANNELS = [
        'qris' => 'QRIS (Semua E-Wallet & Mobile Banking)',
        'va_bca' => 'BCA Virtual Account',
        'va_bni' => 'BNI Virtual Account',
        'va_bri' => 'BRI Virtual Account',
        'va_mandiri' => 'Mandiri Bill Payment',
        'va_permata' => 'Permata Virtual Account',
        'gopay' => 'GoPay / QRIS Deeplink',
    ];

    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
        private readonly RealtimeBroadcaster $realtime,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim((string) config('services.midtrans.server_key')) !== '';
    }

    public function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function charge(Order $order, string $channel): Payment
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException(
                'Kredensial Midtrans Core API belum diisi di .env (MIDTRANS_SERVER_KEY kosong). Isi Server Key & Client Key Midtrans Sandbox/Production di .env, atau gunakan tab Transfer Manual / COD.'
            );
        }

        if (! array_key_exists($channel, self::SUPPORTED_CHANNELS)) {
            throw new RuntimeException('Kanal pembayaran Midtrans tidak dikenali.');
        }

        $grossAmount = (int) ($order->remainingAmount() ?: $order->total_amount);
        if ($grossAmount < 100) {
            throw new RuntimeException('Nominal tagihan minimal Rp100 untuk pembayaran Midtrans.');
        }

        $midtransOrderId = $order->ticket_code . '-M' . now()->format('His') . random_int(10, 99);

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => mb_substr(trim((string) $order->customer_name) ?: 'Pelanggan', 0, 50),
                'email' => filter_var($order->customer_email, FILTER_VALIDATE_EMAIL) ? $order->customer_email : 'pelanggan@laundryku.test',
                'phone' => preg_replace('/[^0-9+]/', '', (string) $order->customer_phone) ?: '081200000000',
            ],
            'item_details' => [
                [
                    'id' => 'ORD-' . $order->id,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr('LaundryKu ' . $order->ticket_code, 0, 50),
                ],
            ],
        ];

        $methodMap = 'qris';
        switch ($channel) {
            case 'qris':
                $payload['payment_type'] = 'qris';
                $payload['qris'] = ['acquirer' => 'gopay'];
                $methodMap = 'qris';
                break;
            case 'va_bca':
                $payload['payment_type'] = 'bank_transfer';
                $payload['bank_transfer'] = ['bank' => 'bca'];
                $methodMap = 'va_bca';
                break;
            case 'va_bni':
                $payload['payment_type'] = 'bank_transfer';
                $payload['bank_transfer'] = ['bank' => 'bni'];
                $methodMap = 'bank_transfer';
                break;
            case 'va_bri':
                $payload['payment_type'] = 'bank_transfer';
                $payload['bank_transfer'] = ['bank' => 'bri'];
                $methodMap = 'bank_transfer';
                break;
            case 'va_permata':
                $payload['payment_type'] = 'permata';
                $methodMap = 'bank_transfer';
                break;
            case 'va_mandiri':
                $payload['payment_type'] = 'echannel';
                $payload['echannel'] = [
                    'bill_info1' => 'LaundryKu',
                    'bill_info2' => $order->ticket_code,
                ];
                $methodMap = 'bank_transfer';
                break;
            case 'gopay':
                $payload['payment_type'] = 'gopay';
                $payload['gopay'] = [
                    'enable_callback' => true,
                    'callback_url' => route('member.orders.pay', $order),
                ];
                $methodMap = 'ewallet';
                break;
        }

        $serverKey = trim((string) config('services.midtrans.server_key'));
        $response = Http::timeout(15)
            ->withBasicAuth($serverKey, '')
            ->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'application/json'])
            ->post($this->baseUrl() . '/v2/charge', $payload);

        $body = $response->json() ?? [];
        $statusCode = (string) ($body['status_code'] ?? '');
        if (! $response->successful() || ! in_array($statusCode, ['200', '201'], true)) {
            throw new RuntimeException('Midtrans Core API error: ' . ($body['status_message'] ?? $response->body()));
        }

        // Parse Core API fields (VA number, biller/bill_key, QRIS actions, deeplink)
        $vaBank = null;
        $vaNumber = null;
        if (! empty($body['va_numbers'][0])) {
            $vaBank = strtoupper((string) ($body['va_numbers'][0]['bank'] ?? ''));
            $vaNumber = (string) ($body['va_numbers'][0]['va_number'] ?? '');
        } elseif (! empty($body['permata_va_number'])) {
            $vaBank = 'PERMATA';
            $vaNumber = (string) $body['permata_va_number'];
        }

        $qrisUrl = null;
        $deeplinkUrl = null;
        foreach ($body['actions'] ?? [] as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code') {
                $qrisUrl = $action['url'] ?? null;
            }
            if (($action['name'] ?? '') === 'deeplink-redirect') {
                $deeplinkUrl = $action['url'] ?? null;
            }
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'midtrans_core',
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_transaction_id' => $body['transaction_id'] ?? null,
            'midtrans_payment_type' => $body['payment_type'] ?? $channel,
            'va_bank' => $vaBank ?: (! empty($body['bill_key']) ? 'MANDIRI' : null),
            'va_number' => $vaNumber,
            'biller_code' => $body['biller_code'] ?? null,
            'bill_key' => $body['bill_key'] ?? null,
            'qris_url' => $qrisUrl,
            'qris_string' => $body['qr_string'] ?? null,
            'deeplink_url' => $deeplinkUrl,
            'expires_at' => ! empty($body['expiry_time']) ? now()->parse($body['expiry_time']) : now()->addHours(24),
            'raw_gateway_response' => $body,
            'method' => $methodMap,
            'amount' => $grossAmount,
            'status' => 'pending',
            'reference_code' => $midtransOrderId,
        ]);

        $order->update([
            'payment_method' => $methodMap,
            'payment_status' => 'pending_verification',
        ]);

        $this->auditLog->record('midtrans_charge_created', 'Payment', $payment->id, newValues: ['channel' => $channel, 'midtrans_order_id' => $midtransOrderId, 'amount' => $grossAmount], actor: $order->user, outletId: $order->outlet_id);

        return $payment;
    }

    public function checkStatus(Payment $payment): array
    {
        if (! $this->isConfigured() || ! $payment->midtrans_order_id) {
            throw new RuntimeException('Tagihan Midtrans Core API tidak valid atau Server Key belum dikonfigurasi.');
        }

        $serverKey = trim((string) config('services.midtrans.server_key'));
        $resp = Http::timeout(10)
            ->withBasicAuth($serverKey, '')
            ->get($this->baseUrl() . '/v2/' . urlencode($payment->midtrans_order_id) . '/status');

        $body = $resp->json() ?? [];
        if (! $resp->successful()) {
            throw new RuntimeException('Gagal mengecek status Midtrans: ' . ($body['status_message'] ?? $resp->status()));
        }

        $this->syncGatewayState($payment, $body);

        return $body;
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        $candidateKeys = array_values(array_unique(array_filter([
            trim((string) config('services.midtrans.server_key')),
            trim((string) config('services.midtrans.signature_key')),
        ], static fn (string $k): bool => $k !== '')));

        if ($candidateKeys === []) {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = strtolower(trim((string) ($payload['signature_key'] ?? '')));

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        foreach ($candidateKeys as $key) {
            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $key);
            if (hash_equals($expected, $signatureKey)) {
                return true;
            }
        }

        return false;
    }

    public function handleNotification(array $payload): Payment
    {
        $midtransOrderId = (string) ($payload['order_id'] ?? '');
        $payment = Payment::where('midtrans_order_id', $midtransOrderId)->firstOrFail();

        return $this->syncGatewayState($payment, $payload);
    }

    private function syncGatewayState(Payment $payment, array $body): Payment
    {
        $notifyData = null;

        $synced = DB::transaction(function () use ($payment, $body, &$notifyData) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);
            $order = Order::with('user.memberLevel')->lockForUpdate()->findOrFail($lockedPayment->order_id);

            if ($lockedPayment->status === 'verified') {
                return $lockedPayment->fresh();
            }

            $trxStatus = (string) ($body['transaction_status'] ?? 'pending');
            $fraudStatus = (string) ($body['fraud_status'] ?? 'accept');

            $isSettled = ($trxStatus === 'capture' && $fraudStatus === 'accept') || $trxStatus === 'settlement';
            $isFailed = in_array($trxStatus, ['deny', 'cancel', 'expire', 'failure'], true);

            $lockedPayment->update([
                'midtrans_transaction_id' => $body['transaction_id'] ?? $lockedPayment->midtrans_transaction_id,
                'raw_gateway_response' => $body,
                'status' => $isSettled ? 'verified' : ($isFailed ? 'rejected' : 'pending'),
                'verified_at' => $isSettled ? now() : $lockedPayment->verified_at,
                'rejection_reason' => $isFailed ? "Midtrans status: {$trxStatus}" : null,
            ]);

            if ($isSettled && $order->payment_status !== 'paid') {
                $newPaid = $order->paid_amount + $lockedPayment->amount;
                $order->update([
                    'paid_amount' => min($order->total_amount, $newPaid),
                    'payment_status' => $newPaid >= $order->total_amount ? 'paid' : 'dp_paid',
                ]);

                $this->workflow->tryAwardCompletionRewards($order->fresh(['user.memberLevel']));
                $notifyData = [
                    'order' => $order->fresh('user'),
                    'amount' => $lockedPayment->amount,
                    'trx_status' => $trxStatus,
                    'payment_id' => $lockedPayment->id,
                ];
            } elseif ($isFailed && $order->payment_status === 'pending_verification') {
                $hasOtherPending = Payment::where('order_id', $order->id)
                    ->where('id', '!=', $lockedPayment->id)
                    ->where('status', 'pending')
                    ->exists();
                if (! $hasOtherPending) {
                    $order->update(['payment_status' => $order->paid_amount > 0 ? 'dp_paid' : 'unpaid']);
                }
            }

            return $lockedPayment->fresh();
        });

        if ($notifyData) {
            $order = $notifyData['order'];
            if ($order->user) {
                $this->notifier->notify(
                    $order->user,
                    'pesanan',
                    "Pembayaran Midtrans {$order->ticket_code} Lunas!",
                    'Pembayaran sebesar Rp' . number_format($notifyData['amount'], 0, ',', '.') . ' telah terkonfirmasi otomatis.',
                    route('member.orders.show', $order)
                );
            }

            $this->auditLog->record(
                'midtrans_webhook_settled',
                'Payment',
                $notifyData['payment_id'],
                newValues: ['order' => $order->ticket_code, 'trx_status' => $notifyData['trx_status']],
                actor: $order->user,
                outletId: $order->outlet_id
            );

            $this->realtime->emit(
                'payment:updated',
                ['ticket:' . $order->ticket_code, 'outlet:' . $order->outlet_id, ...($order->user_id ? ['user:' . $order->user_id] : [])],
                [
                    'ticket_code' => $order->ticket_code,
                    'payment_status' => $order->payment_status,
                    'payment_label' => $order->paymentStatusLabel(),
                    'midtrans_status' => $notifyData['trx_status'],
                ]
            );
        }

        return $synced;
    }
}

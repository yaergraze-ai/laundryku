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
        'qris' => 'QRIS (Semua E-Wallet & M-Banking)',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'va_bca' => 'BCA Virtual Account',
        'va_mandiri' => 'Mandiri Bill Payment',
        'va_bni' => 'BNI Virtual Account',
        'va_bri' => 'BRI Virtual Account',
        'va_permata' => 'Permata Virtual Account',
        'va_cimb' => 'CIMB Niaga Virtual Account',
        'va_bsi' => 'BSI Virtual Account',
        'alfamart' => 'Alfamart',
        'indomaret' => 'Indomaret',
        'akulaku' => 'Akulaku PayLater',
        'kredivo' => 'Kredivo PayLater',
    ];

    public const CHANNEL_GROUPS = [
        'QRIS & E-Wallet' => ['qris', 'gopay', 'shopeepay'],
        'Virtual Account Bank' => ['va_bca', 'va_mandiri', 'va_bni', 'va_bri', 'va_permata', 'va_cimb', 'va_bsi'],
        'Minimarket / Gerai Retail' => ['alfamart', 'indomaret'],
        'PayLater / Cicilan' => ['akulaku', 'kredivo'],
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
            case 'gopay':
                $payload['payment_type'] = 'gopay';
                $payload['gopay'] = [
                    'enable_callback' => true,
                    'callback_url' => route('member.orders.pay', $order),
                ];
                $methodMap = 'ewallet';
                break;
            case 'shopeepay':
                $payload['payment_type'] = 'shopeepay';
                $payload['shopeepay'] = [
                    'callback_url' => route('member.orders.pay', $order),
                ];
                $methodMap = 'ewallet';
                break;
            case 'va_bca':
            case 'va_bni':
            case 'va_bri':
            case 'va_cimb':
            case 'va_bsi':
                $bank = substr($channel, 3);
                $payload['payment_type'] = 'bank_transfer';
                $payload['bank_transfer'] = ['bank' => $bank];
                $methodMap = $channel === 'va_bca' ? 'va_bca' : 'bank_transfer';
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
            case 'alfamart':
            case 'indomaret':
                $payload['payment_type'] = 'cstore';
                $payload['cstore'] = [
                    'store' => $channel,
                    'message' => mb_substr('Pembayaran LaundryKu ' . $order->ticket_code, 0, 50),
                ];
                $methodMap = 'bank_transfer';
                break;
            case 'akulaku':
                $payload['payment_type'] = 'akulaku';
                $methodMap = 'ewallet';
                break;
            case 'kredivo':
                $payload['payment_type'] = 'kredivo';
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

        // Parse Core API fields (VA number, C-Store payment_code, biller/bill_key, QRIS actions, deeplink/redirect)
        $vaBank = null;
        $vaNumber = null;
        if (! empty($body['va_numbers'][0])) {
            $vaBank = strtoupper((string) ($body['va_numbers'][0]['bank'] ?? ''));
            $vaNumber = (string) ($body['va_numbers'][0]['va_number'] ?? '');
        } elseif (! empty($body['permata_va_number'])) {
            $vaBank = 'PERMATA';
            $vaNumber = (string) $body['permata_va_number'];
        } elseif (! empty($body['payment_code'])) {
            $vaBank = strtoupper((string) ($body['store'] ?? $channel));
            $vaNumber = (string) $body['payment_code'];
        } elseif (! empty($body['bill_key'])) {
            $vaBank = 'MANDIRI';
        } else {
            $vaBank = strtoupper($channel);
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
        if (! $deeplinkUrl && ! empty($body['redirect_url'])) {
            $deeplinkUrl = (string) $body['redirect_url'];
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'midtrans_core',
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_transaction_id' => $body['transaction_id'] ?? null,
            'midtrans_payment_type' => $body['payment_type'] ?? $channel,
            'va_bank' => $vaBank,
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

    /**
     * Build copyable codes and verified Midtrans Sandbox Simulator guidance for a charge.
     *
     * @return array{
     *     is_sandbox: bool,
     *     channel_label: string,
     *     simulator_url: string,
     *     simulator_cta: string,
     *     instruction: string,
     *     copy_fields: array<int, array{label: string, value: string, button: string}>
     * }
     */
    public function simulatorInfo(Payment $payment): array
    {
        $isSandbox = ! (bool) config('services.midtrans.is_production');
        $paymentType = strtolower(trim((string) $payment->midtrans_payment_type));
        $bank = strtoupper(trim((string) $payment->va_bank));
        $copyFields = [];

        if ($paymentType === 'cstore' || in_array($bank, ['ALFAMART', 'INDOMARET'], true)) {
            $storeLabel = $bank === 'INDOMARET' ? 'Indomaret' : 'Alfamart';
            if ($payment->va_number) {
                $copyFields[] = [
                    'label' => "Kode Pembayaran ({$storeLabel})",
                    'value' => (string) $payment->va_number,
                    'button' => 'Salin Kode Bayar',
                ];
            }

            return [
                'is_sandbox' => $isSandbox,
                'channel_label' => $storeLabel,
                'simulator_url' => $bank === 'INDOMARET'
                    ? 'https://simulator.sandbox.midtrans.com/indomaret/phoenix/index'
                    : 'https://simulator.sandbox.midtrans.com/alfamart/index',
                'simulator_cta' => "Buka Simulator {$storeLabel}",
                'instruction' => "Salin kode pembayaran di atas, buka Simulator {$storeLabel}, lalu tempel kode bayarnya.",
                'copy_fields' => $copyFields,
            ];
        }

        if ($paymentType === 'echannel' || ($payment->biller_code && $payment->bill_key)) {
            if ($payment->biller_code) {
                $copyFields[] = [
                    'label' => 'Biller Code',
                    'value' => (string) $payment->biller_code,
                    'button' => 'Salin Biller Code',
                ];
            }
            if ($payment->bill_key) {
                $copyFields[] = [
                    'label' => 'Bill Key',
                    'value' => (string) $payment->bill_key,
                    'button' => 'Salin Bill Key',
                ];
            }

            return [
                'is_sandbox' => $isSandbox,
                'channel_label' => 'Mandiri Bill Payment',
                'simulator_url' => 'https://simulator.sandbox.midtrans.com/openapi/va/index?bank=mandiri',
                'simulator_cta' => 'Buka Simulator Mandiri Bill',
                'instruction' => 'Salin Biller Code dan Bill Key di atas, lalu tempel keduanya di Simulator Mandiri.',
                'copy_fields' => $copyFields,
            ];
        }

        if ($paymentType === 'qris' || $bank === 'QRIS') {
            if ($payment->qris_url) {
                $copyFields[] = [
                    'label' => 'URL Gambar QRIS (Paste ke Simulator QRIS)',
                    'value' => (string) $payment->qris_url,
                    'button' => 'Salin URL QRIS',
                ];
            }
            if ($payment->qris_string) {
                $copyFields[] = [
                    'label' => 'Kode String QRIS',
                    'value' => (string) $payment->qris_string,
                    'button' => 'Salin QR String',
                ];
            }

            return [
                'is_sandbox' => $isSandbox,
                'channel_label' => 'QRIS Instant',
                'simulator_url' => 'https://simulator.sandbox.midtrans.com/v2/qris/index',
                'simulator_cta' => 'Buka Simulator QRIS',
                'instruction' => 'Salin URL Gambar QRIS di atas, buka Simulator QRIS, lalu tempel URL tersebut untuk simulasi bayar.',
                'copy_fields' => $copyFields,
            ];
        }

        if ($paymentType === 'gopay' || $bank === 'GOPAY') {
            if ($payment->deeplink_url) {
                $copyFields[] = [
                    'label' => 'Link Simulator GoPay',
                    'value' => (string) $payment->deeplink_url,
                    'button' => 'Salin Link',
                ];
            }
            if ($payment->qris_url) {
                $copyFields[] = [
                    'label' => 'URL Gambar QR GoPay',
                    'value' => (string) $payment->qris_url,
                    'button' => 'Salin URL QR',
                ];
            }

            return [
                'is_sandbox' => $isSandbox,
                'channel_label' => 'GoPay',
                'simulator_url' => $payment->deeplink_url ?: 'https://simulator.sandbox.midtrans.com/v2/deeplink/index',
                'simulator_cta' => 'Buka Simulator GoPay',
                'instruction' => 'Klik Buka Simulator GoPay (atau salin link/URL QR-nya), lalu selesaikan simulasi pembayaran.',
                'copy_fields' => $copyFields,
            ];
        }

        if (in_array($paymentType, ['shopeepay', 'akulaku', 'kredivo'], true)
            || in_array($bank, ['SHOPEEPAY', 'AKULAKU', 'KREDIVO'], true)) {
            $resolvedType = in_array($paymentType, ['shopeepay', 'akulaku', 'kredivo'], true)
                ? $paymentType
                : strtolower($bank);
            $label = match ($resolvedType) {
                'shopeepay' => 'ShopeePay',
                'akulaku' => 'Akulaku PayLater',
                'kredivo' => 'Kredivo PayLater',
                default => strtoupper($resolvedType),
            };
            if ($payment->deeplink_url) {
                $copyFields[] = [
                    'label' => "Link Simulator {$label}",
                    'value' => (string) $payment->deeplink_url,
                    'button' => 'Salin Link',
                ];
            }

            return [
                'is_sandbox' => $isSandbox,
                'channel_label' => $label,
                'simulator_url' => $payment->deeplink_url ?: 'https://simulator.sandbox.midtrans.com/',
                'simulator_cta' => "Buka Simulator {$label}",
                'instruction' => "Klik Buka Simulator {$label} (atau salin link di atas) untuk menyelesaikan simulasi pembayaran.",
                'copy_fields' => $copyFields,
            ];
        }

        $vaUrls = [
            'BCA' => 'https://simulator.sandbox.midtrans.com/bca/va/index',
            'BNI' => 'https://simulator.sandbox.midtrans.com/bni/va/index',
            'BRI' => 'https://simulator.sandbox.midtrans.com/openapi/va/index?bank=bri',
            'PERMATA' => 'https://simulator.sandbox.midtrans.com/openapi/va/index?bank=permata',
            'CIMB' => 'https://simulator.sandbox.midtrans.com/openapi/va/index?bank=cimb',
            'BSI' => 'https://simulator.sandbox.midtrans.com/openapi/va/index?bank=bsi',
        ];
        $displayBank = $bank !== '' ? $bank : 'Bank';
        if ($payment->va_number) {
            $copyFields[] = [
                'label' => "Nomor Virtual Account ({$displayBank})",
                'value' => (string) $payment->va_number,
                'button' => 'Salin Nomor VA',
            ];
        }

        return [
            'is_sandbox' => $isSandbox,
            'channel_label' => "{$displayBank} Virtual Account",
            'simulator_url' => $vaUrls[$bank] ?? 'https://simulator.sandbox.midtrans.com/',
            'simulator_cta' => "Buka Simulator {$displayBank} VA",
            'instruction' => "Salin nomor Virtual Account di atas, buka simulator {$displayBank}, lalu tempel untuk simulasi bayar.",
            'copy_fields' => $copyFields,
        ];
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

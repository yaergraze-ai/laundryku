<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MidtransCoreService;
use App\Services\NotificationService;
use App\Services\SecureUploadService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploader,
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
        private readonly MidtransCoreService $midtrans,
    ) {
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load(['outlet', 'items', 'addons', 'payments']);

        $amountToPay = $order->remainingAmount() ?: $order->total_amount;
        $activeMidtrans = $order->payments
            ->where('gateway', 'midtrans_core')
            ->where('status', 'pending')
            ->sortByDesc('id')
            ->first();

        $qrisSvg = '';
        if ($activeMidtrans && ! $activeMidtrans->qris_url && $activeMidtrans->qris_string) {
            $renderer = new ImageRenderer(new RendererStyle(180, 2), new SvgImageBackEnd());
            $qrisSvg = (new Writer($renderer))->writeString($activeMidtrans->qris_string);
        }

        $midtransConfigured = $this->midtrans->isConfigured();
        $midtransIsSandbox = ! (bool) config('services.midtrans.is_production');
        $midtransChannels = MidtransCoreService::SUPPORTED_CHANNELS;
        $midtransChannelGroups = MidtransCoreService::CHANNEL_GROUPS;
        $midtransChannelMeta = MidtransCoreService::CHANNEL_META;
        $simulatorInfo = $activeMidtrans ? $this->midtrans->simulatorInfo($activeMidtrans) : null;
        $defaultChannel = match ($order->payment_method) {
            'va_bca' => 'va_bca',
            'ewallet' => 'gopay',
            'bank_transfer' => 'va_bni',
            default => 'qris',
        };
        if ($simulatorInfo && ! empty($simulatorInfo['channel_key'])) {
            $defaultChannel = $simulatorInfo['channel_key'];
        }

        return view('member.orders.payment', compact(
            'order',
            'qrisSvg',
            'amountToPay',
            'activeMidtrans',
            'midtransConfigured',
            'midtransIsSandbox',
            'midtransChannels',
            'midtransChannelGroups',
            'midtransChannelMeta',
            'simulatorInfo',
            'defaultChannel'
        ));
    }

    public function chargeMidtrans(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($order->status === 'dibatalkan') {
            return back()->withErrors(['midtrans' => 'Pesanan yang dibatalkan tidak dapat dibayar.']);
        }

        if ($order->payment_status === 'paid' || $order->remainingAmount() <= 0) {
            return redirect()->route('member.orders.show', $order)
                ->with('info', 'Pesanan ini sudah lunas.');
        }

        $validated = $request->validate([
            'channel' => ['required', 'in:' . implode(',', array_keys(MidtransCoreService::SUPPORTED_CHANNELS))],
        ]);

        try {
            $payment = $this->midtrans->charge($order, $validated['channel']);
        } catch (\PDOException $e) {
            report($e);

            return back()->withErrors(['midtrans' => 'Terjadi gangguan saat membuat tagihan Midtrans. Silakan coba lagi.']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['midtrans' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['midtrans' => 'Terjadi gangguan saat membuat tagihan Midtrans. Silakan coba lagi.']);
        }

        return redirect()->route('member.orders.pay', $order)
            ->with('midtrans_channel', $validated['channel'])
            ->with('success', "Tagihan Midtrans Core API ({$payment->midtrans_order_id}) berhasil dibuat. Silakan selesaikan pembayaran.");
    }

    public function checkMidtransStatus(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $payment = $order->payments()->where('gateway', 'midtrans_core')->latest('id')->first();
        if (! $payment) {
            return back()->withErrors(['midtrans' => 'Belum ada transaksi Midtrans Core API untuk pesanan ini.']);
        }

        try {
            $result = $this->midtrans->checkStatus($payment);
        } catch (\PDOException $e) {
            report($e);

            return back()->withErrors(['midtrans' => 'Terjadi gangguan saat memeriksa status pembayaran Midtrans. Silakan coba lagi.']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['midtrans' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['midtrans' => 'Terjadi gangguan saat memeriksa status pembayaran Midtrans. Silakan coba lagi.']);
        }

        $trxStatus = strtolower((string) ($result['transaction_status'] ?? 'pending'));
        $fraudStatus = strtolower((string) ($result['fraud_status'] ?? 'accept'));

        if (($trxStatus === 'capture' && $fraudStatus === 'accept') || $trxStatus === 'settlement') {
            return redirect()->route('member.orders.pay', $order)
                ->with('success', 'Pembayaran sudah diterima! Pesanan Anda sekarang Lunas.');
        }

        if (in_array($trxStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            return redirect()->route('member.orders.pay', $order)
                ->with('warning', 'Tagihan ini sudah kedaluwarsa atau dibatalkan. Silakan pilih metode pembayaran di bawah untuk membuat tagihan baru.');
        }

        return redirect()->route('member.orders.pay', $order)
            ->with('info', 'Status pembayaran masih menunggu. Jika Anda baru selesai membayar, coba klik cek status lagi beberapa detik lagi.');
    }

    public function store(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($order->status === 'dibatalkan') {
            return back()->withErrors(['payment' => 'Pesanan yang dibatalkan tidak dapat dibayar.']);
        }

        if ($order->payment_status === 'paid' || $order->remainingAmount() <= 0) {
            return redirect()->route('member.orders.show', $order)
                ->with('info', 'Pesanan ini sudah lunas.');
        }

        $validated = $request->validate([
            'method' => ['required', 'in:qris,va_bca,bank_transfer,ewallet,cod'],
            'reference_code' => ['nullable', 'string', 'max:80'],
            'proof_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if (in_array($validated['method'], ['bank_transfer', 'qris', 'ewallet'], true)
            && ! $request->hasFile('proof_photo')
            && empty($validated['reference_code'])) {
            return back()->withErrors(['proof_photo' => 'Unggah foto bukti transfer atau isi kode referensi pembayaran.']);
        }

        $proofPath = null;
        if ($request->hasFile('proof_photo')) {
            try {
                $proofPath = $this->uploader->storeSafeImage($request->file('proof_photo'), 'payments');
            } catch (\Throwable $e) {
                return back()->withErrors(['proof_photo' => $e->getMessage()]);
            }
        }

        $amount = $order->remainingAmount();
        $order->update(['payment_method' => $validated['method']]);

        if ($validated['method'] === 'cod') {
            return redirect()->route('member.orders.show', $order)
                ->with('success', 'Metode COD dipilih. Pembayaran akan diterima oleh kurir saat pengantaran.');
        }

        Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'manual',
            'method' => $validated['method'],
            'amount' => $amount,
            'status' => 'pending',
            'reference_code' => $validated['reference_code'] ?: ('PAY-' . strtoupper(substr(md5((string) microtime(true)), 0, 8))),
            'proof_photo_path' => $proofPath,
        ]);

        $order->update(['payment_status' => 'pending_verification']);

        $this->auditLog->record(
            action: 'payment_proof_uploaded',
            targetType: 'Order',
            targetId: $order->id,
            newValues: ['method' => $validated['method'], 'amount' => $amount],
            actor: $request->user(),
            outletId: $order->outlet_id,
            request: $request
        );

        $this->notifier->notify(
            user: $request->user(),
            category: 'pesanan',
            title: "Bukti bayar {$order->ticket_code} diterima",
            message: 'Staf outlet kami akan segera memverifikasi pembayaran Anda.',
            linkUrl: route('member.orders.show', $order)
        );

        $this->notifier->notifyRoles(
            roles: [User::ROLE_STAFF, User::ROLE_ADMIN],
            outletId: $order->outlet_id,
            category: 'pesanan',
            title: "Bukti bayar baru: {$order->ticket_code}",
            message: "Pelanggan {$request->user()->name} mengunggah bukti pembayaran Rp" . number_format($amount, 0, ',', '.') . ' untuk diverifikasi.',
            linkUrl: route('panel.handover')
        );

        return redirect()->route('member.orders.show', $order)
            ->with('success', 'Konfirmasi pembayaran terkirim dan sedang menunggu verifikasi staf outlet.');
    }
}

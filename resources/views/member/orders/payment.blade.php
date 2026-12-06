@extends('layouts.member')
@section('title', 'Pembayaran & Struk Digital — LaundryKu')
@section('body-attrs')data-socket-ticket="{{ $order->ticket_code }}"@endsection

@section('content')
<div class="mb-3">
    <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke detail pesanan</a>
    <h1 class="mt-2" style="font-size:clamp(1.65rem, 3vw, 2rem);">Pembayaran &amp; Struk Digital</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Pilih pembayaran instan (QRIS, Virtual Account, GoPay) atau konfirmasi manual.</p>
</div>

<div class="neu-grid-2">
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.35rem;">Pembayaran instan</h2>
                <span class="neu-badge {{ $midtransConfigured ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                    {{ $midtransConfigured ? 'Tersedia' : 'Perlu Konfigurasi' }}
                </span>
            </div>

            @if($activeMidtrans)
                <div class="neu-well mb-3">
                    <div class="flex-between mb-2">
                        <strong class="font-mono">{{ $activeMidtrans->midtrans_order_id }}</strong>
                        <span class="neu-badge neu-badge-ochre">Menunggu Pembayaran</span>
                    </div>

                    @if($activeMidtrans->va_number)
                        <div class="neu-promo-code-well mb-2">
                            <span>{{ $activeMidtrans->va_bank }} VA: {{ $activeMidtrans->va_number }}</span>
                            <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $activeMidtrans->va_number }}">Salin VA</button>
                        </div>
                    @endif

                    @if($activeMidtrans->biller_code && $activeMidtrans->bill_key)
                        <div class="neu-well-sm mb-2 font-mono">
                            Biller Code: <strong>{{ $activeMidtrans->biller_code }}</strong> · Bill Key: <strong>{{ $activeMidtrans->bill_key }}</strong>
                        </div>
                    @endif

                    @if($activeMidtrans->qris_url)
                        <div style="text-align:center;margin:12px 0;">
                            <img src="{{ $activeMidtrans->qris_url }}" alt="QRIS Midtrans" style="width:185px;height:185px;border-radius:12px;background:#FFF;padding:6px;">
                        </div>
                    @elseif($activeMidtrans->qris_string)
                        <div style="text-align:center;margin:12px 0;">
                            <div style="display:inline-block;padding:10px;background:#FFF;border-radius:12px;">{!! $qrisSvg !!}</div>
                        </div>
                    @endif

                    @if($activeMidtrans->deeplink_url)
                        <a href="{{ $activeMidtrans->deeplink_url }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage mb-2" style="width:100%;">
                            Buka Aplikasi GoPay
                        </a>
                    @endif

                    <div class="text-muted mb-2" style="font-size:0.8rem;">
                        Berlaku hingga: {{ $activeMidtrans->expires_at?->translatedFormat('d M Y H.i') }} WIB
                    </div>

                    <form method="POST" action="{{ route('member.orders.pay.status', $order) }}">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-slate" style="width:100%;">Cek Status Pembayaran</button>
                    </form>
                </div>
            @endif

            @if($order->payment_status !== 'paid')
                <form method="POST" action="{{ route('member.orders.pay.midtrans', $order) }}">
                    @csrf
                    <div class="neu-field">
                        <span class="neu-label">Pilih kanal pembayaran instan</span>
                        <div class="neu-grid-2" style="gap:10px;">
                            @foreach($midtransChannels as $chKey => $chLabel)
                                <label class="neu-radio-card" style="padding:11px 14px;">
                                    <span class="flex-gap">
                                        <input type="radio" name="channel" value="{{ $chKey }}" {{ $loop->first ? 'checked' : '' }}>
                                        <strong>{{ $chLabel }}</strong>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">
                        Bayar Sekarang — Rp{{ number_format($amountToPay, 0, ',', '.') }}
                    </button>
                </form>
            @else
                <div class="neu-alert neu-alert-success" style="margin-bottom:0;">
                    Pesanan ini sudah lunas terverifikasi.
                </div>
            @endif
        </div>

        {{-- Manual Transfer / COD Fallback --}}
        <div class="neu-card">
            <h2 style="font-size:1.25rem;margin-bottom:10px;">Atau Konfirmasi Transfer Manual / COD</h2>
            <form method="POST" action="{{ route('member.orders.pay.store', $order) }}" enctype="multipart/form-data">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="manual-method">Metode manual</label>
                    <select id="manual-method" name="method" class="neu-select">
                        <option value="bank_transfer">Transfer Bank ({{ $order->outlet?->bank_name }} {{ $order->outlet?->bank_account_number }})</option>
                        <option value="qris">QRIS Outlet</option>
                        <option value="ewallet">E-Wallet Outlet</option>
                        <option value="cod">Bayar COD ke Kurir</option>
                    </select>
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="pay-ref">Kode Referensi / Nama Pengirim</label>
                    <input id="pay-ref" type="text" name="reference_code" class="neu-input font-mono" placeholder="Contoh: BCA-BUDI-1234">
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="pay-proof">Unggah Bukti Transfer (JPG/PNG/WebP maks. 3 MB)</label>
                    <input id="pay-proof" type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" class="neu-input">
                </div>

                <button type="submit" class="neu-btn neu-btn-ghost" style="width:100%;">Kirim Bukti Manual / Pilih COD</button>
            </form>
        </div>
    </div>

    {{-- Digital Receipt & QR Preview --}}
    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.35rem;">Struk Digital <span class="font-mono">#{{ $order->ticket_code }}</span></h2>
            <span class="neu-badge {{ $order->payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                {{ $order->paymentStatusLabel() }}
            </span>
        </div>

        <div class="neu-well mb-3" style="text-align:center;">
            <div style="display:inline-block;padding:12px;background:#FFFFFF;border-radius:14px;">
                {!! $qrisSvg !!}
            </div>
            <div class="neu-hint mt-2">
                Tagihan: <strong class="font-mono">Rp{{ number_format($amountToPay, 0, ',', '.') }}</strong> · {{ $order->outlet?->bank_name }} {{ $order->outlet?->bank_account_number }}
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:8px;font-size:0.92rem;">
            @foreach($order->items as $item)
                <div class="flex-between">
                    <span>{{ $item->service_name }} ({{ $item->final_qty ?? $item->estimated_qty }} {{ $item->unit }})</span>
                    <strong class="font-mono">Rp{{ number_format($item->line_total, 0, ',', '.') }}</strong>
                </div>
            @endforeach
            @foreach($order->addons as $ad)
                <div class="flex-between text-secondary">
                    <span>{{ $ad->addon_name }}</span>
                    <span class="font-mono">Rp{{ number_format($ad->line_total, 0, ',', '.') }}</span>
                </div>
            @endforeach
            @if($order->voucher_discount_amount + $order->member_discount_amount + $order->auto_promo_amount + $order->points_discount_amount > 0)
                <div class="flex-between text-sage">
                    <span>Total Diskon &amp; Poin</span>
                    <span class="font-mono">-Rp{{ number_format($order->voucher_discount_amount + $order->member_discount_amount + $order->auto_promo_amount + $order->points_discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

        <div class="neu-ticket-divider"></div>

        <div class="flex-between mb-3">
            <strong style="font-size:1.05rem;">Total Pembayaran</strong>
            <strong class="font-mono text-terracotta" style="font-size:1.4rem;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</strong>
        </div>

        <div style="display:flex;flex-direction:column;gap:10px;">
            <a href="{{ route('member.orders.pdf', $order) }}" class="neu-btn neu-btn-primary">
                @include('partials.icon', ['name' => 'download', 'size' => 17]) Unduh Struk PDF
            </a>
            <button type="button" class="neu-btn neu-btn-ghost" data-print-page>Cetak Struk</button>
        </div>
    </div>
</div>
@endsection

@extends('layouts.member')
@section('title', 'Pembayaran & Struk Digital — LaundryKu')
@section('body-attrs')data-socket-ticket="{{ $order->ticket_code }}"@endsection

@section('content')
<div class="mb-3">
    <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke detail pesanan</a>
    <h1 class="mt-2" style="font-size:clamp(1.65rem, 3vw, 2rem);">Pembayaran &amp; Struk Digital</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Pilih pembayaran instan (QRIS, Virtual Account, E-Wallet, Minimarket, PayLater) atau konfirmasi manual.</p>
</div>

<div class="neu-grid-2">
    <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
        <div class="neu-card">
            <div class="flex-between mb-2" style="gap:8px;flex-wrap:wrap;">
                <h2 style="font-size:1.35rem;margin:0;">Pembayaran instan</h2>
                <div class="flex-gap" style="gap:6px;">
                    @if($midtransConfigured && $midtransIsSandbox)
                        <span class="neu-badge neu-badge-slate">Sandbox Mode</span>
                    @endif
                    <span class="neu-badge {{ $midtransConfigured ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                        {{ $midtransConfigured ? 'Tersedia' : 'Perlu Konfigurasi' }}
                    </span>
                </div>
            </div>

            @if($activeMidtrans && $simulatorInfo)
                <div class="neu-well mb-3">
                    <div class="neu-pay-bill-hero mb-3">
                        <div class="flex-gap" style="gap:10px;align-items:center;min-width:0;flex:1 1 200px;">
                            @include('partials.payment-logo', ['code' => $simulatorInfo['channel_key'], 'size' => 'lg'])
                            <div style="min-width:0;">
                                <strong style="display:block;font-size:1rem;line-height:1.25;">{{ $simulatorInfo['channel_label'] }}</strong>
                                <div class="text-muted font-mono" style="font-size:0.75rem;word-break:break-all;">
                                    {{ $activeMidtrans->midtrans_order_id }}
                                </div>
                            </div>
                        </div>
                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
                            <span class="neu-badge neu-badge-ochre">Menunggu Pembayaran</span>
                            <strong class="font-mono text-terracotta" style="font-size:1.05rem;">
                                Rp{{ number_format($activeMidtrans->amount ?: $amountToPay, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>

                    @if(in_array($simulatorInfo['display_mode'], ['qris', 'gopay'], true))
                        <div class="neu-qr-stage mb-2">
                            @if($activeMidtrans->qris_url)
                                <img src="{{ $activeMidtrans->qris_url }}" alt="QR {{ $simulatorInfo['channel_label'] }}" style="width:190px;height:190px;border-radius:12px;background:#FFF;padding:6px;display:block;margin:0 auto;">
                            @elseif($qrisSvg !== '')
                                <div style="display:inline-block;padding:8px;background:#FFF;border-radius:12px;">{!! $qrisSvg !!}</div>
                            @endif
                            <p class="text-secondary mt-2" style="font-size:0.82rem;margin-bottom:0;">
                                {{ $simulatorInfo['display_mode'] === 'gopay'
                                    ? 'Scan QR lewat aplikasi GoPay atau gunakan tombol simulator di bawah.'
                                    : 'Scan QR dengan e-wallet atau mobile banking berlogo QRIS.' }}
                            </p>
                        </div>

                        <div class="neu-pay-actions-row mb-2">
                            @if($simulatorInfo['midtrans_copy_code'] !== '')
                                <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $simulatorInfo['midtrans_copy_code'] }}">
                                    Salin Kode Midtrans
                                </button>
                            @endif
                            @if($simulatorInfo['is_sandbox'])
                                <a href="{{ $simulatorInfo['simulator_url'] }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage neu-btn-sm">
                                    {{ $simulatorInfo['simulator_cta'] }}
                                </a>
                            @elseif($activeMidtrans->deeplink_url)
                                <a href="{{ $activeMidtrans->deeplink_url }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage neu-btn-sm">
                                    Buka Aplikasi GoPay
                                </a>
                            @endif
                        </div>
                    @elseif(in_array($simulatorInfo['display_mode'], ['va', 'mandiri_bill', 'cstore'], true))
                        @foreach($simulatorInfo['copy_fields'] as $field)
                            <div class="neu-pay-code-card mb-2">
                                <div style="min-width:0;flex:1 1 190px;">
                                    <span class="neu-copy-label">{{ $field['label'] }}</span>
                                    <div class="neu-pay-code-value font-mono">{{ $field['value'] }}</div>
                                </div>
                                <button type="button" class="neu-btn neu-btn-primary neu-btn-xs" data-copy="{{ $field['value'] }}">{{ $field['button'] }}</button>
                            </div>
                        @endforeach

                        @if($simulatorInfo['is_sandbox'])
                            <div class="neu-sandbox-box mb-2">
                                <div class="flex-between mb-1" style="gap:8px;flex-wrap:wrap;">
                                    <strong style="font-size:0.84rem;">Uji Bayar Midtrans Simulator</strong>
                                    <span class="neu-badge neu-badge-slate">Sandbox</span>
                                </div>
                                <p class="text-secondary" style="font-size:0.8rem;margin:0 0 10px;">{{ $simulatorInfo['instruction'] }}</p>
                                <a href="{{ $simulatorInfo['simulator_url'] }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage" style="width:100%;">
                                    {{ $simulatorInfo['simulator_cta'] }}
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="neu-sandbox-box mb-2">
                            <p class="text-secondary" style="font-size:0.82rem;margin:0 0 10px;">{{ $simulatorInfo['instruction'] }}</p>
                            <div class="neu-pay-actions-row">
                                <a href="{{ $simulatorInfo['simulator_url'] }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage" style="flex:1 1 200px;">
                                    {{ $simulatorInfo['is_sandbox'] ? $simulatorInfo['simulator_cta'] : 'Lanjutkan ke ' . $simulatorInfo['channel_label'] }}
                                </a>
                                @if($simulatorInfo['midtrans_copy_code'] !== '')
                                    <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $simulatorInfo['midtrans_copy_code'] }}">
                                        Salin Kode Midtrans
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if(! empty($simulatorInfo['steps']))
                        <details class="neu-pay-steps mt-2 mb-2">
                            <summary>Cara bayar via {{ $simulatorInfo['channel_label'] }}</summary>
                            <ol>
                                @foreach($simulatorInfo['steps'] as $stepText)
                                    <li>{{ $stepText }}</li>
                                @endforeach
                            </ol>
                        </details>
                    @endif

                    <div class="flex-between mb-2" style="gap:8px;flex-wrap:wrap;font-size:0.8rem;">
                        <span class="text-muted">Berlaku hingga: {{ $activeMidtrans->expires_at?->translatedFormat('d M Y H.i') }} WIB</span>
                        <button type="button" class="neu-btn neu-btn-ghost neu-btn-xs" data-copy="{{ $activeMidtrans->midtrans_order_id }}">Salin ID Transaksi</button>
                    </div>

                    <form method="POST" action="{{ route('member.orders.pay.status', $order) }}">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-slate" style="width:100%;">Cek Status Pembayaran</button>
                    </form>
                </div>
            @endif

            @if($order->payment_status !== 'paid')
                @php $selectedChannel = old('channel', session('midtrans_channel', $defaultChannel ?? 'qris')); @endphp
                <form method="POST" action="{{ route('member.orders.pay.midtrans', $order) }}">
                    @csrf
                    <div class="neu-field">
                        <span class="neu-label">Pilih metode pembayaran instan ({{ count($midtransChannels) }} metode)</span>
                        @foreach($midtransChannelGroups as $groupLabel => $groupKeys)
                            <div class="neu-channel-group mb-3">
                                <div class="neu-channel-group-title">{{ $groupLabel }}</div>
                                <div class="neu-grid-2" style="gap:10px;">
                                    @foreach($groupKeys as $chKey)
                                        @if(isset($midtransChannels[$chKey]))
                                            @php $meta = $midtransChannelMeta[$chKey] ?? ['label' => $midtransChannels[$chKey], 'subtitle' => '']; @endphp
                                            <label class="neu-pay-option">
                                                <input type="radio" name="channel" value="{{ $chKey }}" {{ $selectedChannel === $chKey ? 'checked' : '' }}>
                                                @include('partials.payment-logo', ['code' => $chKey])
                                                <span style="min-width:0;flex:1;">
                                                    <strong style="display:block;font-size:0.9rem;line-height:1.25;">{{ $meta['label'] }}</strong>
                                                    @if($meta['subtitle'])
                                                        <span class="text-muted" style="display:block;font-size:0.74rem;line-height:1.3;">{{ $meta['subtitle'] }}</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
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
        <details class="neu-card neu-manual-collapse">
            <summary>Atau Konfirmasi Transfer Manual / COD</summary>
            <form method="POST" action="{{ route('member.orders.pay.store', $order) }}" enctype="multipart/form-data" style="margin-top:14px;">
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
        </details>
    </div>

    {{-- Digital Receipt --}}
    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.35rem;">Struk Digital <span class="font-mono">#{{ $order->ticket_code }}</span></h2>
            <span class="neu-badge {{ $order->payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                {{ $order->paymentStatusLabel() }}
            </span>
        </div>

        <div class="neu-well mb-3">
            <div class="flex-between mb-2" style="gap:10px;flex-wrap:wrap;">
                <div>
                    <div class="text-muted" style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;">Ringkasan Tagihan</div>
                    <strong class="font-mono text-terracotta" style="font-size:1.35rem;">Rp{{ number_format($amountToPay, 0, ',', '.') }}</strong>
                </div>
                @if($simulatorInfo)
                    @include('partials.payment-logo', ['code' => $simulatorInfo['channel_key']])
                @else
                    @include('partials.payment-logo', ['code' => $order->payment_method ?: 'qris'])
                @endif
            </div>
            <div class="text-secondary" style="font-size:0.82rem;">
                Rekening outlet: <strong>{{ $order->outlet?->bank_name }}</strong> · <span class="font-mono">{{ $order->outlet?->bank_account_number }}</span>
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

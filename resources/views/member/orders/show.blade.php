@extends('layouts.member')
@section('title', 'Detail Pesanan ' . $order->ticket_code . ' — LaundryKu')
@section('body-attrs')data-socket-ticket="{{ $order->ticket_code }}"@endsection

@section('content')
<div class="flex-between mb-3">
    <a href="{{ route('member.orders.index') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke riwayat pesanan</a>
    <div class="flex-gap">
        <a href="{{ route('member.orders.pay', $order) }}" class="neu-btn neu-btn-ochre neu-btn-sm">
            Pembayaran &amp; Struk Digital
        </a>
        <a href="{{ route('member.orders.pdf', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">
            @include('partials.icon', ['name' => 'download', 'size' => 16]) Unduh struk PDF
        </a>
    </div>
</div>

@if($order->weight_diff_alert)
    <div class="neu-alert neu-alert-warning flex-between">
        <span>
            Terdapat selisih timbangan lebih dari 20% antara perkiraan awal dan berat aktual di outlet. Tagihan sudah diperbarui sesuai berat final.
        </span>
        @if($order->needsWeightConfirmation())
            <a href="{{ route('member.orders.weight-confirm', $order) }}" class="neu-btn neu-btn-ochre neu-btn-sm">
                Konfirmasi berat
            </a>
        @endif
    </div>
@endif

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:22px;">
        @include('partials.ticket-card', ['order' => $order, 'masked' => false])

        @if($order->pickup_method === 'pickup_courier' || $order->return_method === 'delivery_courier' || $order->courierTasks->isNotEmpty())
            <div class="neu-card">
                <h2 style="font-size:1.35rem;margin-bottom:10px;">Info Kurir &amp; Bukti Jemput/Antar</h2>
                @if($order->courierTasks->isEmpty())
                    <p class="text-secondary" style="margin:0;">
                        Tugas pengantaran kurir akan diterbitkan otomatis setelah cucian selesai disetrika.
                    </p>
                @else
                    <div class="neu-row-list">
                        @foreach($order->courierTasks as $ct)
                            <div class="neu-row-item" style="align-items:flex-start;">
                                <div>
                                    <div class="flex-gap">
                                        <strong>{{ $ct->typeLabel() }}</strong>
                                        <span class="neu-badge {{ $ct->status === 'completed' ? 'neu-badge-sage' : ($ct->status === 'failed' ? 'neu-badge-rust' : 'neu-badge-ochre') }}">
                                            {{ $ct->statusLabel() }}
                                        </span>
                                    </div>
                                    <div class="text-secondary mt-1" style="font-size:0.86rem;">
                                        @if($ct->courier)
                                            Kurir: <strong>{{ $ct->courier->name }}</strong>
                                            @if($ct->courier->vehicle_type || $ct->courier->vehicle_plate)
                                                · {{ $ct->courier->vehicle_type ?? 'Armada' }} {{ $ct->courier->vehicle_plate ? '(' . $ct->courier->vehicle_plate . ')' : '' }}
                                            @endif
                                        @else
                                            Menunggu kurir outlet mengambil orderan dari Bursa Orderan.
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size:0.78rem;">
                                        Jadwal: {{ $ct->scheduled_date?->format('d/m/Y') }} ({{ $ct->time_range }})
                                        @if($ct->receiver_name) · Penerima: {{ $ct->receiver_name }} @endif
                                    </div>
                                </div>
                                <div class="flex-gap">
                                    @if($ct->courier?->phone)
                                        @php $cWa = preg_replace('/^0/', '62', preg_replace('/\D/', '', $ct->courier->phone)); @endphp
                                        <a href="https://wa.me/{{ $cWa }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage neu-btn-xs">WhatsApp Kurir</a>
                                    @endif
                                    @if($ct->proof_photo_path)
                                        <a href="{{ route('secure.file', ['folder' => 'courier_proofs', 'filename' => basename($ct->proof_photo_path)]) }}" target="_blank" class="neu-btn neu-btn-ghost neu-btn-xs">Lihat Foto Bukti</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="neu-card">
            <h2 style="font-size:1.35rem;margin-bottom:10px;">Riwayat status</h2>
            <div class="neu-row-list">
                @foreach($order->statusHistories as $hist)
                    <div class="neu-row-item">
                        <div>
                            <strong>{{ $hist->title }}</strong>
                            @if($hist->note)
                                <div class="text-secondary" style="font-size:0.86rem;">{{ $hist->note }}</div>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size:0.78rem;text-align:right;">
                            {{ $hist->created_at->translatedFormat('d M Y, H.i') }} WIB<br>
                            oleh {{ $hist->changed_by_name ?? 'Sistem' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="neu-card">
            <h2 style="font-size:1.35rem;margin-bottom:14px;">Ringkasan harga</h2>
            <div style="display:flex;flex-direction:column;gap:8px;font-size:0.9rem;">
                @foreach($order->items as $item)
                    <div class="flex-between">
                        <span>{{ $item->service_name }} ({{ $item->final_qty ?? $item->estimated_qty }} {{ $item->unit }} x Rp{{ number_format($item->unit_price, 0, ',', '.') }})</span>
                        <strong class="font-mono">Rp{{ number_format($item->line_total, 0, ',', '.') }}</strong>
                    </div>
                @endforeach
                @foreach($order->addons as $ad)
                    <div class="flex-between text-secondary">
                        <span>+ {{ $ad->addon_name }}</span>
                        <span class="font-mono">Rp{{ number_format($ad->line_total, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                @if($order->pickup_fee + $order->delivery_fee > 0)
                    <div class="flex-between text-secondary">
                        <span>Ongkir jemput/antar</span>
                        <span class="font-mono">Rp{{ number_format($order->pickup_fee + $order->delivery_fee, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($order->member_discount_amount > 0)
                    <div class="flex-between text-sage"><span>Diskon member</span><span class="font-mono">-Rp{{ number_format($order->member_discount_amount, 0, ',', '.') }}</span></div>
                @endif
                @if($order->auto_promo_amount > 0)
                    <div class="flex-between text-sage"><span>Promo otomatis</span><span class="font-mono">-Rp{{ number_format($order->auto_promo_amount, 0, ',', '.') }}</span></div>
                @endif
                @if($order->voucher_discount_amount > 0)
                    <div class="flex-between text-sage"><span>Diskon voucher</span><span class="font-mono">-Rp{{ number_format($order->voucher_discount_amount, 0, ',', '.') }}</span></div>
                @endif
                @if($order->points_discount_amount > 0)
                    <div class="flex-between text-sage"><span>Tukar poin</span><span class="font-mono">-Rp{{ number_format($order->points_discount_amount, 0, ',', '.') }}</span></div>
                @endif
            </div>
            <div class="neu-ticket-divider"></div>
            <div class="flex-between">
                <strong>Total</strong>
                <strong class="font-mono text-terracotta" style="font-size:1.35rem;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</strong>
            </div>
            <div class="flex-between mt-1 text-secondary" style="font-size:0.84rem;">
                <span>Sudah dibayar</span>
                <span class="font-mono">Rp{{ number_format($order->paid_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="neu-card" style="display:flex;flex-direction:column;gap:10px;">
            @if($order->payment_status !== 'paid' && $order->status !== 'dibatalkan')
                <a href="{{ route('member.orders.pay', $order) }}" class="neu-btn neu-btn-primary">Bayar / Upload Bukti Transfer</a>
            @endif

            @if($order->status === 'selesai' && !$order->review)
                <a href="{{ route('member.orders.review', $order) }}" class="neu-btn neu-btn-sage">Beri Ulasan &amp; Rating</a>
            @elseif($order->review)
                <div class="neu-well-sm">
                    <strong>Ulasan Anda ({{ $order->review->rating }}/5):</strong>
                    <div class="text-secondary" style="font-size:0.85rem;">"{{ $order->review->comment }}"</div>
                </div>
            @endif

            @if($order->canBeCancelledByMember())
                <form method="POST" action="{{ route('member.orders.cancel', $order) }}" data-confirm="Batalkan pesanan ini? Poin, voucher, dan kuota slot akan dikembalikan otomatis.">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-danger" style="width:100%;">Batalkan Pesanan</button>
                </form>
            @endif

            <a href="{{ route('member.orders.chat', $order) }}" class="neu-btn neu-btn-slate">Chat Outlet Tentang Pesanan Ini</a>
            <a href="{{ route('member.orders.complaint', $order) }}" class="neu-btn neu-btn-ghost">Ajukan komplain / laporkan kendala</a>
        </div>
    </div>
</div>
@endsection

@extends('layouts.panel')
@section('title', 'Scan QR Tiket Cucian — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Scan QR label tiket</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            Pindai label QR 58mm melalui kamera HP/webcam atau ketik kode tiket untuk memperbarui tahap secara cepat di {{ $outlet->name }}.
        </p>
    </div>
    @if(auth()->user()->role === 'courier')
        <a href="{{ route('panel.kurir.tugas') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Tugas &amp; bursa kurir</a>
    @else
        <a href="{{ route('panel.kanban') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Papan kanban</a>
    @endif
</div>

<div class="neu-split-7-5" data-qr-scanner data-lookup-base="{{ url('/panel/api/scan') }}/">
    <div class="neu-card">
        <h2 style="font-size:1.2rem;margin-bottom:10px;">Pemindai kamera &amp; input tiket</h2>

        <form id="qr-manual-form" class="mb-3">
            <label class="neu-label" for="qr-manual-input">Kode tiket atau hasil pemindai barcode USB</label>
            <div class="neu-inline-group">
                <input id="qr-manual-input" type="text" class="neu-input font-mono" placeholder="Contoh: LDR-261205-0042" autocomplete="off" required>
                <button type="submit" class="neu-btn neu-btn-primary">Cari Tiket</button>
            </div>
        </form>

        <div class="flex-gap mb-2">
            <button id="qr-cam-start" type="button" class="neu-btn neu-btn-slate neu-btn-sm">Aktifkan Kamera QR</button>
            <button id="qr-cam-stop" type="button" class="neu-btn neu-btn-danger neu-btn-sm is-hidden">Hentikan Kamera</button>
        </div>

        <video id="qr-camera-video" playsinline muted class="is-hidden" style="width:100%;max-height:260px;border-radius:14px;background:#2C2825;object-fit:cover;"></video>
        <div id="qr-cam-status" class="neu-alert neu-alert-info mt-2" style="margin-bottom:0;">
            Klik "Aktifkan Kamera QR" atau pilih salah satu tiket cepat di bawah untuk uji pemindaian.
        </div>

        @if($recentTickets->isNotEmpty())
            <div class="mt-3">
                <span class="neu-label">Tiket aktif di outlet (klik untuk simulasi scan):</span>
                <div class="flex-gap mt-1">
                    @foreach($recentTickets as $rt)
                        <button type="button" class="neu-btn neu-btn-ghost neu-btn-xs font-mono" data-qr-sample="{{ $rt->ticket_code }}">
                            {{ $rt->ticket_code }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.2rem;margin-bottom:10px;">Hasil pemindaian tiket</h2>

        <div id="qr-empty-state" class="neu-empty-bar">
            Belum ada tiket yang dipindai. Arahkan kamera ke label 58mm atau pilih kode tiket di samping.
        </div>

        <div id="qr-scan-result" class="is-hidden">
            <div class="flex-between mb-2">
                <strong id="qr-res-ticket" class="font-mono" style="font-size:1.25rem;">-</strong>
                <span id="qr-res-outlet" class="text-muted" style="font-size:0.82rem;">-</span>
            </div>

            <div class="neu-well-sm mb-3">
                <div id="qr-res-customer" style="font-weight:700;">-</div>
                <div id="qr-res-summary" class="text-secondary mt-1" style="font-size:0.86rem;">-</div>
                <div class="flex-gap mt-2">
                    <span id="qr-res-status" class="neu-badge neu-badge-slate">-</span>
                    <span id="qr-res-pay" class="neu-badge neu-badge-ochre">-</span>
                    <strong id="qr-res-total" class="font-mono text-terracotta">Rp0</strong>
                </div>
            </div>

            <div id="qr-res-note" class="neu-alert neu-alert-info mb-3 is-hidden"></div>

            <div class="flex-gap">
                <button id="qr-claim-btn" type="button" class="neu-btn neu-btn-primary neu-btn-sm is-hidden">Ambil Orderan</button>
                <button id="qr-advance-btn" type="button" class="neu-btn neu-btn-primary neu-btn-sm is-hidden">Pindah tahap</button>
                <a id="qr-label-link" href="#" class="neu-btn neu-btn-ghost neu-btn-sm is-hidden">Cetak Label 58mm</a>
                <a id="qr-handover-link" href="#" class="neu-btn neu-btn-sage neu-btn-sm is-hidden">Serah Terima</a>
                <a id="qr-courier-link" href="#" class="neu-btn neu-btn-slate neu-btn-sm is-hidden">Detail Tugas Kurir</a>
                <a id="qr-manage-link" href="#" class="neu-btn neu-btn-ghost neu-btn-sm is-hidden">Kelola Pesanan</a>
            </div>
        </div>
    </div>
</div>
@endsection

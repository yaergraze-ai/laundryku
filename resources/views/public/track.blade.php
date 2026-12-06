@extends('layouts.public')
@section('title', 'Cek Status Cucian — LaundryKu')
@section('body-attrs')
@if($order)data-socket-ticket="{{ $order->ticket_code }}"@endif
@endsection

@section('content')
<section class="neu-section-sm">
    <div class="neu-container" style="max-width:780px;">
        <h1 style="font-size:2.1rem;margin-bottom:6px;">Cek status cucian</h1>
        <p class="text-secondary mb-3">Masukkan nomor tiket dan 4 digit terakhir nomor WhatsApp pemesan untuk melihat tahap proses.</p>

        <div class="neu-card mb-4">
            <form method="GET" action="{{ route('public.track') }}">
                <div class="neu-track-form">
                    <div class="neu-field" style="margin-bottom:0;">
                        <label class="neu-label" for="tiket-input">Nomor tiket</label>
                        <input id="tiket-input" type="text" name="tiket" class="neu-input font-mono" value="{{ $ticket }}" placeholder="LDR-261205-0042" required>
                    </div>
                    <div class="neu-field" style="margin-bottom:0;">
                        <label class="neu-label" for="wa4-input">4 digit akhir WA</label>
                        <input id="wa4-input" type="text" name="telepon4" maxlength="4" class="neu-input font-mono" value="{{ $last4 }}" placeholder="7890" required>
                    </div>
                    <button type="submit" class="neu-btn neu-btn-primary">Cari tiket</button>
                </div>
                <div class="flex-between mt-2">
                    <span class="neu-hint">Alamat lengkap disembunyikan demi privasi pemilik pesanan.</span>
                    <a href="{{ route('public.track', ['tiket' => 'LDR-261205-0042', 'telepon4' => '7890']) }}" style="font-size:0.82rem;font-weight:700;">
                        Coba tiket contoh (LDR-261205-0042)
                    </a>
                </div>
            </form>
        </div>

        @if($error)
            <div class="neu-alert neu-alert-error">{{ $error }}</div>
        @endif

        @if($order)
            @include('partials.ticket-card', ['order' => $order, 'masked' => true])

            <div class="neu-card mt-4">
                <h2 style="font-size:1.4rem;margin-bottom:10px;">Riwayat tahapan</h2>
                <div class="neu-row-list">
                    @foreach($order->statusHistories as $hist)
                        <div class="neu-row-item">
                            <div>
                                <strong>{{ $hist->title }}</strong>
                                @if($hist->note)
                                    <div class="text-secondary" style="font-size:0.86rem;">{{ $hist->note }}</div>
                                @endif
                            </div>
                            @php
                                $actorDisplay = $hist->changed_by_name ?? 'Sistem';
                                if (($order->user_id && $hist->changed_by_user_id === $order->user_id) || strcasecmp($actorDisplay, $order->customer_name) === 0) {
                                    $actorDisplay = $order->maskedCustomerName();
                                }
                            @endphp
                            <div class="text-muted" style="font-size:0.78rem;text-align:right;">
                                {{ $hist->created_at->translatedFormat('d M Y, H.i') }} WIB<br>
                                oleh {{ $actorDisplay }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

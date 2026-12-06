@extends('layouts.member')
@section('title', 'Komplain Saya — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Pesanan, komplain &amp; ulasan</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Pantau tindak lanjut kendala cucian dan komunikasi langsung dengan admin outlet.</p>
    </div>
    @if($eligibleOrders->isNotEmpty())
        <a href="{{ route('member.orders.complaint', $eligibleOrders->first()) }}" class="neu-btn neu-btn-ochre neu-btn-sm">+ Ajukan komplain baru</a>
    @endif
</div>

<div class="neu-segmented mb-4" role="tablist" aria-label="Kategori aktivitas member">
    <a href="{{ route('member.orders.index') }}" class="neu-segmented-item">Riwayat pesanan</a>
    <a href="{{ route('member.complaints.index') }}" class="neu-segmented-item is-active">Komplain saya ({{ $complaintsCount }})</a>
    <a href="{{ route('member.reviews.index') }}" class="neu-segmented-item">Ulasan saya ({{ $reviewsCount }})</a>
</div>

@if($complaints->isEmpty())
    <div class="neu-card">
        <p class="text-secondary" style="margin:0 0 12px;">Belum ada laporan komplain. Jika ada kendala pada pesanan, Anda dapat melaporkannya dari detail pesanan.</p>
        @if($eligibleOrders->isNotEmpty())
            <a href="{{ route('member.orders.complaint', $eligibleOrders->first()) }}" class="neu-btn neu-btn-primary neu-btn-sm">Laporkan kendala</a>
        @endif
    </div>
@else
    <div class="neu-split-7-5">
        <div class="neu-inbox-scroll">
            @foreach($complaints as $c)
                @php $isSel = $selectedComplaint && $selectedComplaint->id === $c->id; @endphp
                <a href="{{ route('member.complaints.index', ['id' => $c->id]) }}" class="neu-card-compact neu-card-interactive" style="display:block;color:inherit;{{ $isSel ? 'border-color:var(--accent-terracotta);box-shadow:var(--neu-inset);' : '' }}">
                    <div class="flex-between mb-1">
                        <strong class="font-mono">{{ $c->codeLabel() }}</strong>
                        <span class="neu-badge {{ $c->status === 'resolved' ? 'neu-badge-sage' : ($c->status === 'rejected' ? 'neu-badge-rust' : 'neu-badge-ochre') }}">
                            {{ $c->statusLabel() }}
                        </span>
                    </div>
                    <strong style="font-size:0.92rem;display:block;">{{ $c->category }}</strong>
                    <div class="text-muted" style="font-size:0.78rem;">
                        Tiket {{ $c->order?->ticket_code }} · {{ $c->outlet?->name }} · {{ $c->created_at->translatedFormat('d M Y') }}
                    </div>
                    @if($c->resolution_note)
                        <div class="text-sage mt-1" style="font-size:0.78rem;">Solusi: {{ $c->resolutionTypeLabel() }}</div>
                    @endif
                </a>
            @endforeach
        </div>

        @if($selectedComplaint)
            <div class="neu-card">
                <div class="flex-between mb-2">
                    <div>
                        <strong class="font-mono" style="font-size:1.1rem;">{{ $selectedComplaint->codeLabel() }} · {{ $selectedComplaint->order?->ticket_code }}</strong>
                        <div class="text-muted" style="font-size:0.8rem;">Diajukan {{ $selectedComplaint->created_at->translatedFormat('d M Y, H.i') }} WIB</div>
                    </div>
                    <div class="flex-gap">
                        <a href="{{ $selectedComplaint->order ? route('member.orders.chat', $selectedComplaint->order) : route('member.chat') }}" class="neu-btn neu-btn-slate neu-btn-xs">Buka Chat Outlet</a>
                        <span class="neu-badge neu-badge-ochre">{{ $selectedComplaint->statusLabel() }}</span>
                    </div>
                </div>

                @php $step = $selectedComplaint->progressStep(); @endphp
                <div class="neu-complaint-steps mb-3">
                    @foreach([1 => 'Diterima', 2 => 'Ditinjau', 3 => 'Penanganan', 4 => 'Selesai'] as $n => $lbl)
                        <span class="neu-badge {{ $step > $n ? 'neu-badge-sage' : ($step === $n ? 'neu-badge-terracotta' : 'neu-badge-slate') }}">
                            {{ $n }}. {{ $lbl }}
                        </span>
                    @endforeach
                </div>

                @if($selectedComplaint->resolution_note)
                    <div class="neu-well-sm mb-3" style="border-left:3px solid var(--accent-sage);">
                        <strong>Keputusan {{ $selectedComplaint->outlet?->name }}:</strong> {{ $selectedComplaint->resolution_note }}
                    </div>
                @endif

                @if($selectedComplaint->photo_path)
                    <div class="mb-3">
                        <a href="{{ route('secure.file', ['folder' => 'complaints', 'filename' => basename($selectedComplaint->photo_path)]) }}" target="_blank" class="neu-btn neu-btn-ghost neu-btn-sm">Lihat foto bukti terlampir</a>
                    </div>
                @endif

                <div class="neu-chat-list mb-3">
                    @foreach($selectedComplaint->messages as $msg)
                        @php $isMine = $msg->sender_role === 'member'; @endphp
                        <div class="neu-chat-bubble {{ $isMine ? 'is-mine' : '' }}">
                            <div class="flex-between mb-1" style="font-size:0.78rem;">
                                <strong>{{ $msg->user?->name ?? ($isMine ? 'Anda' : 'Admin Outlet') }}</strong>
                                <span class="text-muted">{{ $msg->created_at->format('d/m H.i') }}</span>
                            </div>
                            <p style="margin:0;font-size:0.88rem;">{{ $msg->message }}</p>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('member.complaints.reply', $selectedComplaint) }}">
                    @csrf
                    <div class="neu-inline-group">
                        <input type="text" name="message" class="neu-input" placeholder="Tulis balasan ke admin outlet..." required>
                        <button type="submit" class="neu-btn neu-btn-primary">Kirim</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endif
@endsection

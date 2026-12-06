@extends('layouts.panel')
@section('title', 'Komplain Pelanggan — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Komplain &amp; laporan kendala</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Tindak lanjuti kendala pelanggan sesuai kebijakan ganti rugi {{ $outlet->name }}.</p>
    </div>
    <div class="flex-gap">
        <a href="{{ route('panel.chat') }}" class="neu-btn neu-btn-slate neu-btn-sm">Pusat Chat Pelanggan</a>
        <span class="neu-badge neu-badge-slate">{{ $outlet->name }}</span>
    </div>
</div>

<div class="neu-grid-4 mb-4">
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Komplain baru</div>
        <div class="font-mono text-rust mt-1" style="font-size:1.55rem;font-weight:700;">{{ $openCount }}</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Sedang investigasi</div>
        <div class="font-mono text-ochre mt-1" style="font-size:1.55rem;font-weight:700;">{{ $investigatingCount }}</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Selesai bulan ini</div>
        <div class="font-mono text-sage mt-1" style="font-size:1.55rem;font-weight:700;">{{ $resolvedMonthCount }}</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Total ganti rugi</div>
        <div class="font-mono mt-1" style="font-size:1.35rem;font-weight:700;">Rp{{ number_format($totalCompensationMonth, 0, ',', '.') }}</div>
    </div>
</div>

<form method="GET" action="{{ route('panel.complaints') }}" class="neu-filter-bar mb-3">
    <input type="text" name="q" value="{{ $q }}" class="neu-input neu-search-field" placeholder="Cari kode komplain, tiket, pelanggan...">
    <select name="status" class="neu-select" style="width:auto;">
        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua status</option>
        <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Laporan Diterima</option>
        <option value="investigating" {{ $status === 'investigating' ? 'selected' : '' }}>Sedang Investigasi</option>
        <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Diselesaikan</option>
        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
    </select>
    <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Filter</button>
    @if($q !== '' || $status !== 'all')
        <a href="{{ route('panel.complaints') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Reset</a>
    @endif
</form>

@if($complaints->isEmpty())
    <div class="neu-card"><p class="text-secondary" style="margin:0;">Tidak ada laporan komplain yang cocok dengan filter ini.</p></div>
@else
    <div class="neu-split-7-5">
        <div>
            <div class="neu-inbox-scroll">
                @foreach($complaints as $c)
                    @php $isSel = $selectedComplaint && $selectedComplaint->id === $c->id; @endphp
                    <a href="{{ route('panel.complaints', array_filter(['id' => $c->id, 'status' => $status !== 'all' ? $status : null, 'q' => $q ?: null])) }}" class="neu-card-compact neu-card-interactive" style="display:block;color:inherit;{{ $isSel ? 'border-color:var(--accent-terracotta);box-shadow:var(--neu-inset);' : '' }}">
                        <div class="flex-between mb-1">
                            <strong class="font-mono">{{ $c->codeLabel() }}</strong>
                            <span class="neu-badge {{ $c->status === 'resolved' ? 'neu-badge-sage' : ($c->status === 'rejected' ? 'neu-badge-rust' : 'neu-badge-ochre') }}">
                                {{ $c->statusLabel() }}
                            </span>
                        </div>
                        <strong style="font-size:0.92rem;display:block;">{{ $c->category }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">
                            {{ $c->user?->name }} · Tiket {{ $c->order?->ticket_code }} · {{ $c->created_at->translatedFormat('d M Y') }}
                        </div>
                        @if($c->claim_amount > 0)
                            <div class="flex-gap mt-1">
                                <span class="neu-badge neu-badge-slate font-mono">Klaim Rp{{ number_format($c->claim_amount, 0, ',', '.') }}</span>
                                @if($c->escalation_status !== 'none')
                                    <span class="neu-badge {{ $c->escalation_status === 'approved' ? 'neu-badge-sage' : 'neu-badge-rust' }}">Eskalasi {{ strtoupper($c->escalation_status) }}</span>
                                @endif
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-2">{{ $complaints->links() }}</div>
        </div>

        @if($selectedComplaint)
            <div class="neu-card">
                <div class="flex-between mb-2">
                    <div>
                        <strong class="font-mono" style="font-size:1.1rem;">{{ $selectedComplaint->codeLabel() }} · {{ $selectedComplaint->order?->ticket_code }}</strong>
                        <div class="text-muted" style="font-size:0.82rem;">Pelanggan: {{ $selectedComplaint->user?->name }} ({{ $selectedComplaint->user?->phone }})</div>
                    </div>
                    <div class="flex-gap">
                        <a href="{{ route('panel.complaints.chat', $selectedComplaint) }}" class="neu-btn neu-btn-slate neu-btn-xs">Lanjut di Chat Pelanggan</a>
                        <span class="neu-badge {{ $selectedComplaint->status === 'resolved' ? 'neu-badge-sage' : ($selectedComplaint->status === 'rejected' ? 'neu-badge-rust' : 'neu-badge-ochre') }}">
                            {{ $selectedComplaint->statusLabel() }}
                        </span>
                    </div>
                </div>

                @if($selectedComplaint->claim_amount >= 100000)
                    <div class="neu-alert {{ $selectedComplaint->escalation_status === 'approved' ? 'neu-alert-success' : 'neu-alert-warning' }} mb-3">
                        Klaim senilai <strong class="font-mono">Rp{{ number_format($selectedComplaint->claim_amount, 0, ',', '.') }}</strong> dieskalasi ke Superadmin Pusat (Status: {{ strtoupper($selectedComplaint->escalation_status) }}).
                    </div>
                @endif

                <div class="neu-well-sm mb-3">
                    <strong>Keluhan ({{ $selectedComplaint->category }}):</strong>
                    <p class="text-secondary" style="margin:6px 0 0;">{{ $selectedComplaint->description }}</p>
                    @if($selectedComplaint->photo_path)
                        <div class="mt-2">
                            <a href="{{ route('secure.file', ['folder' => 'complaints', 'filename' => basename($selectedComplaint->photo_path)]) }}" target="_blank" class="neu-btn neu-btn-ghost neu-btn-sm">Lihat foto bukti pelanggan</a>
                        </div>
                    @endif
                </div>

                @if($selectedComplaint->messages->isNotEmpty())
                    <div class="neu-chat-list mb-3">
                        @foreach($selectedComplaint->messages as $msg)
                            @php $isStaff = $msg->sender_role !== 'member'; @endphp
                            <div class="neu-chat-bubble {{ $isStaff ? 'is-mine' : '' }}">
                                <div class="flex-between mb-1" style="font-size:0.78rem;">
                                    <strong>{{ $msg->user?->name ?? ($isStaff ? 'Admin Outlet' : 'Pelanggan') }}</strong>
                                    <span class="text-muted">{{ $msg->created_at->format('d/m H.i') }}</span>
                                </div>
                                <p style="margin:0;font-size:0.88rem;">{{ $msg->message }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('panel.complaints.resolve', $selectedComplaint) }}">
                    @csrf
                    <div class="neu-field">
                        <label class="neu-label" for="cmp-status">Status penanganan</label>
                        <select id="cmp-status" name="status" class="neu-select">
                            <option value="open" {{ $selectedComplaint->status === 'open' ? 'selected' : '' }}>Laporan Diterima</option>
                            <option value="investigating" {{ $selectedComplaint->status === 'investigating' ? 'selected' : '' }}>Sedang Investigasi</option>
                            <option value="resolved" {{ $selectedComplaint->status === 'resolved' ? 'selected' : '' }}>Diselesaikan</option>
                            <option value="rejected" {{ $selectedComplaint->status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>

                    <div class="neu-field">
                        <span class="neu-label">Opsi solusi terstruktur</span>
                        <div class="neu-grid-2" style="gap:8px;">
                            @foreach([
                                'free_rewash' => 'Cuci ulang gratis',
                                'compensation' => 'Ganti rugi saldo/tunai',
                                'voucher' => 'Voucher kompensasi',
                                'rejected' => 'Tolak klaim',
                            ] as $val => $lbl)
                                <label class="neu-chip-check">
                                    <input type="radio" name="resolution_type" value="{{ $val }}" {{ ($selectedComplaint->resolution_type ?? 'free_rewash') === $val ? 'checked' : '' }}>
                                    {{ $lbl }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="neu-field">
                        <label class="neu-label" for="cmp-claim">Nominal klaim / ganti rugi (Rp)</label>
                        <input id="cmp-claim" type="number" name="claim_amount" min="0" max="5000000" step="1000" class="neu-input font-mono" value="{{ old('claim_amount', $selectedComplaint->claim_amount ?? 0) }}">
                        <span class="neu-hint">Klaim &ge; Rp100.000 otomatis meminta persetujuan Superadmin.</span>
                    </div>

                    <div class="neu-field">
                        <label class="neu-label" for="cmp-note">Catatan penyelesaian / pesan ke pelanggan</label>
                        <textarea id="cmp-note" name="resolution_note" rows="3" class="neu-textarea" placeholder="Tulis hasil verifikasi atau keputusan ganti rugi..." required>{{ old('resolution_note', $selectedComplaint->resolution_note) }}</textarea>
                    </div>

                    <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan Tindak Lanjut</button>
                </form>
            </div>
        @endif
    </div>
@endif
@endsection

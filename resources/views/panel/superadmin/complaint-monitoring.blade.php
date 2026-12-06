@extends('layouts.panel')
@section('title', 'Monitoring Komplain & Kualitas Pusat — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Monitoring komplain &amp; kualitas outlet</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Pantau respons komplain, rating pelanggan, dan eskalasi klaim di atas Rp100.000 seluruh cabang.</p>
</div>

<div class="neu-grid-4 mb-4">
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Komplain aktif pusat</div>
        <div class="font-mono mt-1" style="font-size:1.55rem;font-weight:700;">{{ $activeComplaintsCount }}</div>
        <div class="text-secondary" style="font-size:0.78rem;">Dari {{ $outletStats->count() }} cabang</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Rata-rata respons SLA</div>
        <div class="font-mono text-sage mt-1" style="font-size:1.55rem;font-weight:700;">{{ number_format($avgSlaHours, 1, ',', '.') }} jam</div>
        <div class="text-secondary" style="font-size:0.78rem;">Target maksimal 2,0 jam</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Rating gabungan</div>
        <div class="font-mono mt-1" style="font-size:1.55rem;font-weight:700;">{{ number_format($combinedRating, 1, ',', '.') }} ★</div>
        <div class="text-secondary" style="font-size:0.78rem;">Dari {{ $combinedReviewsCount }} ulasan member</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Klaim perlu eskalasi</div>
        <div class="font-mono text-rust mt-1" style="font-size:1.55rem;font-weight:700;">{{ $pendingEscalationCount }}</div>
        <div class="text-secondary" style="font-size:0.78rem;">Nominal &ge; Rp100.000</div>
    </div>
</div>

<div class="neu-card mb-4">
    <h2 style="font-size:1.25rem;margin-bottom:12px;">Ringkasan kualitas &amp; komplain per outlet</h2>
    <div class="neu-table-flat">
        <table class="neu-table">
            <thead>
                <tr>
                    <th>Outlet</th>
                    <th>Rating</th>
                    <th>Komplain aktif</th>
                    <th>Kepatuhan SLA</th>
                    <th>Ganti rugi (bln ini)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($outletStats as $row)
                    <tr>
                        <td>
                            <a href="{{ route('panel.complaints', ['outlet_id' => $row['outlet']->id]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">
                                {{ $row['outlet']->name }}
                            </a>
                        </td>
                        <td class="font-mono">{{ number_format($row['rating'], 1, ',', '.') }} ★ ({{ $row['review_count'] }})</td>
                        <td class="font-mono">{{ $row['active_complaints'] }}</td>
                        <td class="font-mono {{ $row['sla_compliance_pct'] >= 85 ? 'text-sage' : 'text-ochre' }}" style="font-weight:700;">{{ $row['sla_compliance_pct'] }}%</td>
                        <td class="font-mono">Rp{{ number_format($row['compensation_month'], 0, ',', '.') }}</td>
                        <td>
                            <span class="neu-badge {{ $row['healthy'] ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                                {{ $row['healthy'] ? 'Baik' : 'Perlu perhatian' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<h2 class="mb-2" style="font-size:1.25rem;">Daftar eskalasi klaim pusat</h2>
<div style="display:flex;flex-direction:column;gap:14px;">
    @forelse($escalatedComplaints as $c)
        <div class="neu-card" style="border-left:4px solid {{ $c->escalation_status === 'approved' ? 'var(--accent-sage)' : 'var(--accent-rust)' }};">
            <div class="flex-between mb-2">
                <div class="flex-gap">
                    <span class="neu-badge neu-badge-rust">Klaim &ge; Rp100.000</span>
                    <strong class="font-mono">{{ $c->codeLabel() }} · {{ $c->outlet?->name }}</strong>
                </div>
                <span class="neu-badge {{ $c->escalation_status === 'approved' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                    {{ strtoupper($c->escalation_status) }}
                </span>
            </div>
            <p class="text-secondary" style="margin:0 0 12px;">
                Tiket <strong class="font-mono">{{ $c->order?->ticket_code }}</strong> · {{ $c->category }} — "{{ $c->description }}" · Pengajuan: <strong class="font-mono text-rust">Rp{{ number_format($c->claim_amount, 0, ',', '.') }}</strong>
            </p>
            @if($c->escalation_status !== 'approved')
                <div class="flex-gap">
                    <form method="POST" action="{{ route('panel.superadmin.complaints.escalation', $c) }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <button type="submit" class="neu-btn neu-btn-primary neu-btn-sm">Setujui eskalasi</button>
                    </form>
                    <form method="POST" action="{{ route('panel.superadmin.complaints.escalation', $c) }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="decision" value="need_evidence">
                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Minta bukti tambahan</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="neu-card"><p class="text-secondary" style="margin:0;">Tidak ada eskalasi klaim yang menunggu persetujuan.</p></div>
    @endforelse
</div>
@endsection

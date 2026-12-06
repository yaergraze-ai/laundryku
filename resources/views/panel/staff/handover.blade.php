@extends('layouts.panel')
@section('title', 'Serah Terima & Verifikasi Bayar — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Serah terima &amp; verifikasi timbang</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Verifikasi transfer masuk, catat berat final timbangan outlet, dan selesaikan serah terima cucian.</p>
    </div>
    <span class="neu-badge neu-badge-slate">{{ $outlet->name }}</span>
</div>

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:12px;">
        <div class="neu-well-sm flex-gap">
            <span class="neu-badge {{ $pendingPayments->isNotEmpty() ? 'neu-badge-terracotta' : 'neu-badge-slate' }}">
                Transfer menunggu: {{ $pendingPayments->count() }}
            </span>
            <span class="neu-badge {{ $readyForPickup->isNotEmpty() ? 'neu-badge-sage' : 'neu-badge-slate' }}">
                Siap diambil: {{ $readyForPickup->count() }}
            </span>
            <span class="neu-badge {{ $unpaidOrders->isNotEmpty() ? 'neu-badge-ochre' : 'neu-badge-slate' }}">
                Belum lunas: {{ $unpaidOrders->count() }}
            </span>
        </div>

        @if($pendingPayments->isEmpty() && $readyForPickup->isEmpty() && $unpaidOrders->isEmpty())
            <div class="neu-empty-bar">
                Semua verifikasi transfer, pengambilan outlet, dan tagihan sudah terselesaikan.
            </div>
        @endif

        @if($pendingPayments->isNotEmpty())
            <div class="neu-card">
                <h2 style="font-size:1.15rem;margin-bottom:10px;">Bukti transfer menunggu verifikasi ({{ $pendingPayments->count() }})</h2>
                @foreach($pendingPayments as $pay)
                    <div class="neu-well-sm flex-between mb-2">
                        <div>
                            <strong class="font-mono">{{ $pay->order->ticket_code }}</strong> · {{ $pay->order->customer_name }}
                            <div class="text-secondary" style="font-size:0.84rem;">
                                {{ strtoupper($pay->method) }} · <strong class="font-mono">Rp{{ number_format($pay->amount, 0, ',', '.') }}</strong> · Ref: {{ $pay->reference_code }}
                            </div>
                            @if($pay->proof_photo_path)
                                <a href="{{ route('secure.file', ['folder' => 'payments', 'filename' => basename($pay->proof_photo_path)]) }}" target="_blank" class="neu-btn neu-btn-ghost neu-btn-sm mt-1">Lihat foto bukti</a>
                            @endif
                        </div>
                        <div class="flex-gap">
                            <form method="POST" action="{{ route('panel.handover.verify', $pay) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <button type="submit" class="neu-btn neu-btn-sage neu-btn-sm">Setujui Lunas</button>
                            </form>
                            <form method="POST" action="{{ route('panel.handover.verify', $pay) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="hidden" name="rejection_reason" value="Nominal atau bukti transfer tidak sesuai.">
                                <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Tolak</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($readyForPickup->isNotEmpty())
            <div class="neu-card">
                <h2 style="font-size:1.15rem;margin-bottom:10px;">Siap diambil di outlet ({{ $readyForPickup->count() }})</h2>
                @foreach($readyForPickup as $ord)
                    <div class="neu-well-sm flex-between mb-2">
                        <div>
                            <strong class="font-mono">{{ $ord->ticket_code }}</strong> · {{ $ord->customer_name }}
                            <div class="text-secondary" style="font-size:0.84rem;">{{ $ord->primaryItemSummary() }} · Tagihan Rp{{ number_format($ord->total_amount, 0, ',', '.') }} ({{ $ord->paymentStatusLabel() }})</div>
                        </div>
                        <form method="POST" action="{{ route('panel.handover.complete', $ord) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="neu-btn neu-btn-primary neu-btn-sm">Serahkan &amp; Selesai</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        @if($unpaidOrders->isNotEmpty())
            <div class="neu-card">
                <h2 style="font-size:1.15rem;margin-bottom:10px;">Pesanan berjalan belum lunas ({{ $unpaidOrders->count() }})</h2>
                @foreach($unpaidOrders as $ord)
                    <div class="neu-well-sm flex-between mb-2">
                        <div>
                            <strong class="font-mono">{{ $ord->ticket_code }}</strong> · {{ $ord->customer_name }}
                            <div class="text-secondary" style="font-size:0.84rem;">Sisa tagihan: <strong class="font-mono">Rp{{ number_format($ord->remainingAmount() ?: $ord->total_amount, 0, ',', '.') }}</strong></div>
                        </div>
                        <form method="POST" action="{{ route('panel.handover.cash', $ord) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="neu-btn neu-btn-sage neu-btn-sm">Catat Pelunasan Tunai</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.18rem;margin-bottom:10px;">Input &amp; verifikasi timbang ({{ $weighingCandidates->count() }})</h2>

        @if($weighingCandidates->isEmpty())
            <div class="neu-empty-bar">Tidak ada pesanan masuk yang menunggu penimbangan final.</div>
        @else
            @php
                $firstCand = $weighingCandidates->first();
                $firstEst = (float) $firstCand->items->sum('estimated_qty');
                $firstActual = (float) ($firstCand->items->sum('final_qty') ?: $firstEst);
                $firstUnit = $firstCand->items->first()?->unit ?? 'kg';
            @endphp
            <form id="handover-weigh-form" data-weigh-form method="POST" action="{{ url('/panel/kanban/' . $firstCand->id . '/timbang') }}">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="weigh-order-select">Pilih tiket pesanan</label>
                    <select id="weigh-order-select" data-weigh-select class="neu-select">
                        @foreach($weighingCandidates as $cand)
                            @php
                                $est = (float) $cand->items->sum('estimated_qty');
                                $act = (float) ($cand->items->sum('final_qty') ?: $est);
                                $unit = $cand->items->first()?->unit ?? 'kg';
                            @endphp
                            <option
                                value="{{ $cand->id }}"
                                data-action="{{ url('/panel/kanban/' . $cand->id . '/timbang') }}"
                                data-est="{{ $est }}"
                                data-actual="{{ $act }}"
                                data-unit="{{ $unit }}"
                                data-note="{{ $cand->weighing_note ?? '' }}"
                                data-needs-confirm="{{ $cand->needsWeightConfirmation() ? '1' : '0' }}"
                            >
                                {{ $cand->ticket_code }} · {{ $cand->customer_name }} (Est {{ $est }} {{ $unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="neu-well-sm mb-3" data-weigh-summary>
                    <div class="flex-between" style="font-size:0.84rem;">
                        <span class="text-secondary">Estimasi awal</span>
                        <strong class="font-mono"><span data-weigh-est-label>{{ number_format($firstEst, 1, '.', '') }}</span> <span data-weigh-unit-label>{{ $firstUnit }}</span></strong>
                    </div>
                </div>

                <div class="neu-alert neu-alert-warning mb-3 is-hidden" data-weigh-alert></div>

                <div class="neu-field">
                    <label class="neu-label" for="weigh-final-qty">Berat / jumlah final timbangan</label>
                    <input id="weigh-final-qty" data-weigh-qty type="number" name="final_qty" step="0.1" min="0.5" max="500" class="neu-input font-mono" value="{{ $firstActual }}" required>
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="weigh-note">Catatan staf penimbangan</label>
                    <textarea id="weigh-note" data-weigh-note name="weighing_note" rows="2" class="neu-textarea" placeholder="Contoh: Tambahan 2 selimut kecil dan jeans tebal...">{{ $firstCand->weighing_note }}</textarea>
                </div>

                <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan Berat Final</button>
            </form>
        @endif
    </div>
</div>
@endsection

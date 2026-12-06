@extends('layouts.panel')
@section('title', 'Kelola Pesanan & Penugasan Kurir — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Kelola pesanan dan penugasan kurir</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Tugaskan kurir berdasarkan beban aktif &amp; ETA, jadwalkan ulang tugas gagal, atau kelola pesanan.</p>
    </div>
    <span class="neu-badge neu-badge-slate">{{ $outlet->name }}</span>
</div>

@if($pendingAssignmentTasks->isNotEmpty())
    <div class="neu-split-7-5 mb-4">
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.15rem;margin:0;">Tugas menunggu kurir &amp; perlu reschedule ({{ $pendingAssignmentTasks->count() }})</h2>
                <span class="neu-badge neu-badge-ochre">Prioritas</span>
            </div>

            @foreach($pendingAssignmentTasks as $taskItem)
                <div class="neu-well-sm mb-2">
                    <div class="flex-between mb-1">
                        <div>
                            <strong class="font-mono">{{ $taskItem->order?->ticket_code }}</strong> · {{ $taskItem->order?->customer_name }}
                            <span class="neu-badge {{ $taskItem->status === 'failed' ? 'neu-badge-rust' : 'neu-badge-ochre' }}">{{ $taskItem->statusLabel() }}</span>
                        </div>
                        <span class="text-muted" style="font-size:0.78rem;">{{ $taskItem->typeLabel() }} · {{ $taskItem->scheduled_date?->format('d M') }} ({{ $taskItem->time_range }})</span>
                    </div>
                    @if($taskItem->failure_reason)
                        <div class="text-rust mb-2" style="font-size:0.82rem;">Kendala: {{ $taskItem->failure_reason }}</div>
                    @endif
                    @if($availableSlots->isNotEmpty())
                        <form method="POST" action="{{ route('panel.orders.reschedule-task', $taskItem) }}" class="flex-gap" style="margin:0;">
                            @csrf
                            <select name="time_slot_id" class="neu-select" style="min-height:36px;padding:4px 8px;font-size:0.82rem;flex:1;min-width:170px;" required>
                                @foreach($availableSlots as $slot)
                                    <option value="{{ $slot->id }}">{{ $slot->slot_date->translatedFormat('d M') }} · {{ $slot->time_range }}</option>
                                @endforeach
                            </select>
                            <select name="courier_id" class="neu-select" style="min-height:36px;padding:4px 8px;font-size:0.82rem;flex:1;min-width:160px;">
                                <option value="">Otomatis (beban terendah)</option>
                                @foreach($couriers as $c)
                                    <option value="{{ $c->id }}" {{ ($taskItem->courier_id === $c->id || (!$taskItem->courier_id && $c->is_recommended)) ? 'selected' : '' }}>
                                        {{ $c->name }} ({{ $c->active_tasks_count }} tugas · ±{{ $c->eta_minutes }} mnt){{ $c->is_recommended ? ' ★' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="neu-btn neu-btn-primary neu-btn-sm">Jadwalkan Ulang</button>
                        </form>
                    @else
                        <p class="text-muted" style="margin:0;font-size:0.82rem;">Buat slot waktu baru terlebih dahulu di menu Slot Waktu.</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="neu-card">
            <h2 style="font-size:1.15rem;margin-bottom:10px;">Kapasitas &amp; rekomendasi kurir</h2>
            @forelse($couriers as $c)
                <div class="neu-well-sm flex-between mb-2">
                    <div>
                        <strong>{{ $c->name }}</strong>
                        @if($c->is_recommended)
                            <span class="neu-badge neu-badge-sage">Rekomendasi</span>
                        @endif
                        <div class="text-muted" style="font-size:0.8rem;">{{ $c->phone }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div class="font-mono" style="font-weight:700;font-size:0.86rem;">{{ $c->active_tasks_count }} tugas aktif</div>
                        <div class="text-muted font-mono" style="font-size:0.78rem;">ETA ±{{ $c->eta_minutes }} mnt</div>
                    </div>
                </div>
            @empty
                <div class="neu-empty-bar">Belum ada kurir aktif di outlet ini.</div>
            @endforelse
        </div>
    </div>
@else
    <div class="neu-card-compact flex-between mb-3">
        <div class="text-secondary" style="font-size:0.86rem;">Semua penugasan kurir berjalan lancar tanpa kendala.</div>
        <div class="flex-gap">
            @foreach($couriers as $c)
                <span class="neu-badge {{ $c->is_recommended ? 'neu-badge-sage' : 'neu-badge-slate' }} font-mono">
                    {{ $c->name }}: {{ $c->active_tasks_count }} tugas (±{{ $c->eta_minutes }} mnt)
                </span>
            @endforeach
        </div>
    </div>
@endif

@php
    $filterLabels = [
        'today' => 'Pesanan masuk hari ini',
        'active' => 'Pesanan sedang diproses',
        'late_risk' => 'Pesanan berisiko terlambat (mendekati / lewat estimasi)',
        'unassigned' => 'Pesanan menunggu penugasan kurir',
        'unpaid' => 'Pesanan belum lunas',
    ];
@endphp

@if($filter !== '' && isset($filterLabels[$filter]))
    <div class="neu-alert neu-alert-info flex-between mb-3">
        <span>Filter aktif: <strong>{{ $filterLabels[$filter] }}</strong></span>
        <a href="{{ route('panel.orders') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Reset filter</a>
    </div>
@endif

<form method="GET" action="{{ route('panel.orders') }}" class="neu-filter-bar mb-3">
    <input type="hidden" name="filter" value="{{ $filter }}">
    <input type="text" name="q" value="{{ $q }}" class="neu-input neu-search-field" placeholder="Cari tiket, nama, atau telepon...">
    <select name="status" class="neu-select" style="width:auto;min-height:42px;">
        <option value="">Semua status</option>
        @foreach(\App\Models\Order::STATUS_LABELS as $k => $lbl)
            <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
        @endforeach
    </select>
    <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Terapkan</button>
</form>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Tiket</th>
                <th>Pelanggan</th>
                <th>Status</th>
                <th>Kurir / Penugasan</th>
                <th>Total</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $ord)
                <tr>
                    <td>
                        <strong class="font-mono">{{ $ord->ticket_code }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">{{ $ord->created_at->format('d M Y') }}</div>
                    </td>
                    <td>
                        <strong>{{ $ord->customer_name }}</strong>
                        <div class="text-muted font-mono" style="font-size:0.78rem;">{{ $ord->customer_phone }}</div>
                    </td>
                    <td>
                        <span class="neu-badge neu-badge-slate">{{ $ord->statusLabel() }}</span>
                        <div class="mt-1">
                            <span class="neu-badge {{ $ord->payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">{{ $ord->paymentStatusLabel() }}</span>
                        </div>
                    </td>
                    <td>
                        @foreach($ord->courierTasks as $ct)
                            <div style="font-size:0.82rem;margin-bottom:4px;">
                                <strong>{{ $ct->typeLabel() }}:</strong> {{ $ct->courier?->name ?? 'Belum diambil (Bursa)' }} ({{ $ct->statusLabel() }})
                            </div>
                        @endforeach
                        @php
                            $needsPickup = $ord->pickup_method === 'pickup_courier' && in_array($ord->status, ['menunggu_jemput', 'dijemput_kurir'], true);
                            $needsDelivery = $ord->return_method === 'delivery_courier' && in_array($ord->status, ['disetrika', 'siap_ambil', 'diantar_kurir'], true);
                            $hasPendingOrFailedTask = $ord->courierTasks->contains(fn ($ct) => in_array($ct->status, ['pending', 'failed'], true));
                            $showCourierAssign = ! in_array($ord->status, ['selesai', 'dibatalkan'], true) && ($needsPickup || $needsDelivery || $hasPendingOrFailedTask);
                        @endphp
                        @if($showCourierAssign)
                            <form method="POST" action="{{ route('panel.orders.assign-courier', $ord) }}" class="flex-gap mt-1" style="margin:0;">
                                @csrf
                                <input type="hidden" name="task_type" value="{{ in_array($ord->status, ['menunggu_jemput', 'dijemput_kurir'], true) ? 'pickup' : 'delivery' }}">
                                <select name="courier_id" class="neu-select" style="min-height:34px;padding:4px 8px;font-size:0.8rem;width:auto;">
                                    <option value="">Otomatis (beban terendah)</option>
                                    @foreach($couriers as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->active_tasks_count }} tugas · ±{{ $c->eta_minutes }} mnt){{ $c->is_recommended ? ' ★' : '' }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Tugaskan</button>
                            </form>
                        @elseif($ord->courierTasks->isEmpty())
                            <span class="text-muted" style="font-size:0.8rem;">
                                {{ ($ord->pickup_method === 'self_dropoff' && $ord->return_method === 'self_pickup') ? 'Ambil sendiri di outlet' : 'Sedang diproses di outlet' }}
                            </span>
                        @endif
                    </td>
                    <td class="font-mono" style="font-weight:700;">Rp{{ number_format($ord->total_amount, 0, ',', '.') }}</td>
                    <td>
                        <div class="flex-gap">
                            <a href="{{ route('panel.label', $ord) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Label</a>
                            @if($ord->status !== 'dibatalkan' && $ord->status !== 'selesai')
                                <form method="POST" action="{{ route('panel.orders.cancel', $ord) }}" data-confirm="Batalkan pesanan {{ $ord->ticket_code }}?" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted" style="text-align:center;">Tidak ada data pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@endsection

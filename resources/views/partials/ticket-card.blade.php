@php
    $masked = $masked ?? false;
    $step = $order->currentProgressStep();
    $stages = ['Jemput', 'Terima', 'Cuci', 'Setrika', 'Antar'];
    $detailUrl = $detailUrl ?? null;
@endphp
<div class="neu-ticket">
    <div class="flex-between mb-2">
        <span class="text-muted" style="font-size:0.85rem;font-weight:600;">
            {{ config('app.name', 'LaundryKu') }} · {{ $order->outlet?->name ?? 'Outlet' }}
        </span>
        <span class="neu-badge {{ $order->status === 'selesai' ? 'neu-badge-sage' : ($order->status === 'dibatalkan' ? 'neu-badge-rust' : 'neu-badge-slate') }}">
            @include('partials.icon', ['name' => 'sparkles', 'size' => 14])
            {{ $order->statusLabel() }}
        </span>
    </div>

    <div class="font-mono" style="font-size:1.45rem;font-weight:700;letter-spacing:0.02em;">
        {{ $order->ticket_code }}
    </div>
    <p class="text-secondary mt-1 mb-2" style="font-size:0.92rem;">
        {{ $masked ? $order->maskedCustomerName() : $order->customer_name }} · {{ $order->primaryItemSummary() }}
    </p>

    <div class="neu-rail" aria-label="Progres cucian">
        @foreach($stages as $idx => $label)
            @php
                $node = $idx + 1;
                $stateClass = $step > $node ? 'is-done' : ($step === $node ? 'is-current' : '');
            @endphp
            <div class="neu-rail-step {{ $stateClass }}">
                <div class="neu-rail-dot"></div>
                <span class="neu-rail-label">{{ $label }}</span>
            </div>
        @endforeach
    </div>

    <div class="flex-between mt-3">
        <div>
            <div class="text-muted" style="font-size:0.78rem;">Perkiraan selesai</div>
            <strong style="font-size:0.9rem;">
                {{ $order->estimated_finish_at ? $order->estimated_finish_at->translatedFormat('l, d M Y \p\u\k\u\l H.i') : 'Menunggu penimbangan' }}
            </strong>
        </div>
        <span class="neu-badge {{ $order->payment_status === 'paid' ? 'neu-badge-sage' : ($order->payment_status === 'pending_verification' ? 'neu-badge-ochre' : 'neu-badge-terracotta') }}">
            {{ $order->paymentStatusLabel() }}
        </span>
    </div>

    <div class="neu-ticket-divider"></div>

    <div class="flex-between">
        <div>
            <span class="text-muted" style="font-size:0.86rem;">Total</span>
            <strong class="font-mono" style="font-size:1.18rem;margin-left:8px;">
                Rp{{ number_format($order->total_amount, 0, ',', '.') }}
            </strong>
        </div>
        @if($detailUrl)
            <a href="{{ $detailUrl }}" class="neu-btn neu-btn-ghost neu-btn-sm">Lihat rincian</a>
        @endif
    </div>
</div>

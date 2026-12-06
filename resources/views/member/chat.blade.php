@extends('layouts.member')
@section('title', 'Chat dengan Outlet — LaundryKu')

@push('vite')
@vite(['resources/js/chat-center.jsx'])
@endpush

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.6rem, 2.8vw, 1.95rem);">Chat outlet &amp; bantuan pelanggan</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.9rem;">
            Tanya status cucian, atur jadwal antar, atau kirim foto langsung ke staf &amp; admin outlet.
        </p>
    </div>
    <a href="{{ route('member.orders.index') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Riwayat pesanan</a>
</div>

<div
    id="chat-center-root"
    data-mode="member"
    data-api-base="{{ url('/member/api/chat') }}"
    data-initial-id="{{ $initialConversationId }}"
    data-outlets='@json($outlets->map(fn ($o) => ["id" => $o->id, "name" => $o->name])->values())'
    data-orders='@json($recentOrders->map(fn ($o) => ["id" => $o->id, "ticket_code" => $o->ticket_code])->values())'
></div>
@endsection

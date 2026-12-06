@extends('layouts.panel')
@section('title', 'Chat Pelanggan — LaundryKu')

@push('vite')
@vite(['resources/js/chat-center.jsx'])
@endpush

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Pusat chat pelanggan</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            Kelola seluruh pertanyaan, balasan cepat, lampiran foto, dan tindak lanjut keluhan pelanggan {{ $outlet->name }} dalam satu tampilan rapi.
        </p>
    </div>
    <div class="flex-gap">
        <a href="{{ route('panel.kanban') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Antrean kanban</a>
        @if(auth()->user()->hasRole(['admin', 'super_admin']))
            <a href="{{ route('panel.complaints') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Daftar komplain</a>
        @endif
    </div>
</div>

<div
    id="chat-center-root"
    data-mode="panel"
    data-api-base="{{ url('/panel/api/chat') }}"
    data-initial-id="{{ $initialConversationId }}"
></div>
@endsection

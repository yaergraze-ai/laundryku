@extends('layouts.panel')
@section('title', 'Antrean Cucian — LaundryKu')

@push('vite')
@vite(['resources/js/kanban-dnd.jsx'])
@endpush

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Antrean cucian interaktif</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">Seret kartu ke tahap tujuan di atas atau klik Lanjut.</p>
    </div>
    <a href="{{ route('panel.walkin') }}" class="neu-btn neu-btn-ochre">+ Terima cucian</a>
</div>

<div id="kanban-dnd-root" data-api-url="{{ route('panel.api.kanban') }}"></div>
@endsection

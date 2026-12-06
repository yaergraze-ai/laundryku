@extends('layouts.panel')
@section('title', 'Slot Jemput & Antar — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Slot jemput dan antar</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Atur kuota atau tutup slot pada jam padat dan hari libur.</p>
    </div>
    <div class="flex-gap">
        <form method="GET" action="{{ route('panel.slots') }}" class="flex-gap" style="margin:0;">
            <select name="tanggal" class="neu-select" style="width:auto;min-height:42px;">
                @foreach($dates as $d)
                    <option value="{{ $d }}" {{ $d === $date ? 'selected' : '' }}>{{ \Carbon\Carbon::parse($d)->translatedFormat('l, d M Y') }}</option>
                @endforeach
            </select>
            <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Lihat</button>
        </form>
        <form method="POST" action="{{ route('panel.slots.generate') }}" style="margin:0;">
            @csrf
            <button type="submit" class="neu-btn neu-btn-primary">Buat slot 7 hari</button>
        </form>
    </div>
</div>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Jenis</th>
                <th>Rentang waktu</th>
                <th>Terisi / Kuota</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($slots as $s)
                <tr>
                    <td><strong>{{ $s->slot_type === 'pickup' ? 'Jemput' : 'Antar' }}</strong></td>
                    <td class="font-mono">{{ $s->time_range }}</td>
                    <td colspan="2">
                        <form method="POST" action="{{ route('panel.slots.update', $s) }}" class="flex-gap" style="margin:0;">
                            @csrf @method('PUT')
                            <span class="font-mono">{{ $s->booked_count }} /</span>
                            <input type="number" name="quota" value="{{ $s->quota }}" class="neu-input font-mono" style="width:80px;min-height:36px;padding:5px 8px;">
                            <select name="is_open" class="neu-select" style="width:auto;min-height:36px;padding:5px 10px;">
                                <option value="1" {{ $s->is_open ? 'selected' : '' }}>Buka</option>
                                <option value="0" {{ !$s->is_open ? 'selected' : '' }}>Tutup</option>
                            </select>
                            <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Simpan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted" style="text-align:center;">Belum ada slot pada tanggal ini. Klik "Buat slot 7 hari".</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

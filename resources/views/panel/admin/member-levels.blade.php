@extends('layouts.panel')
@section('title', 'Member & Level — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Member dan level</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Kelola syarat belanja, keuntungan tiap tingkat member, dan penyesuaian poin.</p>
</div>

<div class="neu-table-wrap mb-4">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Level</th>
                <th>Min. belanja (Rp)</th>
                <th>Diskon (%)</th>
                <th>Pengali Poin</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($levels as $lvl)
                <tr>
                    <td><strong>{{ $lvl->name }}</strong></td>
                    @if(auth()->user()->role === 'super_admin')
                        <td colspan="4">
                            <form method="POST" action="{{ route('panel.member-levels.update', $lvl) }}" class="flex-gap" style="margin:0;">
                                @csrf @method('PUT')
                                <input type="number" name="min_cumulative_spend" value="{{ $lvl->min_cumulative_spend }}" class="neu-input font-mono" style="width:150px;min-height:36px;padding:6px 10px;">
                                <input type="number" step="0.5" name="discount_percent" value="{{ $lvl->discount_percent }}" class="neu-input font-mono" style="width:90px;min-height:36px;padding:6px 10px;">
                                <input type="number" step="0.05" name="point_multiplier" value="{{ $lvl->point_multiplier }}" class="neu-input font-mono" style="width:90px;min-height:36px;padding:6px 10px;">
                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Ubah</button>
                            </form>
                        </td>
                    @else
                        <td class="font-mono">Rp{{ number_format($lvl->min_cumulative_spend, 0, ',', '.') }}</td>
                        <td class="font-mono">{{ $lvl->discount_percent }}%</td>
                        <td class="font-mono">{{ $lvl->point_multiplier }}x</td>
                        <td><span class="text-muted" style="font-size:0.78rem;">Diatur Pusat Superadmin</span></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Nama member</th>
                <th>WhatsApp</th>
                <th>Level</th>
                <th>Poin</th>
                <th>Total belanja</th>
                <th>Penyesuaian poin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($members as $m)
                <tr>
                    <td><strong>{{ $m->name }}</strong></td>
                    <td class="font-mono">{{ $m->phone }}</td>
                    <td><span class="neu-badge neu-badge-ochre">{{ $m->memberLevel?->name ?? 'Reguler' }}</span></td>
                    <td class="font-mono"><strong>{{ $m->points }}</strong></td>
                    <td class="font-mono">Rp{{ number_format($m->cumulative_spend, 0, ',', '.') }}</td>
                    <td>
                        <form method="POST" action="{{ route('panel.member-levels.points', $m) }}" class="flex-gap" style="margin:0;">
                            @csrf
                            <input type="number" name="points_delta" class="neu-input font-mono" style="width:90px;min-height:34px;padding:4px 8px;" placeholder="+50" required>
                            <input type="text" name="description" class="neu-input" style="width:160px;min-height:34px;padding:4px 8px;" placeholder="Catatan" required>
                            <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Sesuaikan</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $members->links() }}</div>
@endsection

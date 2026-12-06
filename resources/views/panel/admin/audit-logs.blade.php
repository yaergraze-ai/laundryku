@extends('layouts.panel')
@section('title', 'Log Audit Aktivitas Sensitif — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Log audit aktivitas sensitif</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Catatan perubahan harga, diskon manual, verifikasi bayar, login/OTP, dan perubahan akun.</p>
    </div>
    <form method="GET" action="{{ route('panel.audit-logs') }}" class="neu-filter-bar">
        <input type="text" name="aksi" value="{{ $actionFilter }}" class="neu-input neu-search-field" placeholder="Filter aksi (mis. manual_discount)">
        <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Cari</button>
    </form>
</div>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pelaku</th>
                <th>Aksi</th>
                <th>Perubahan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="font-mono" style="font-size:0.82rem;white-space:nowrap;">
                        {{ $log->created_at->format('d/m/Y H:i:s') }}<br>
                        <span class="text-muted">{{ $log->ip_address }}</span>
                    </td>
                    <td>
                        <strong>{{ $log->actor_name }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">{{ $log->actor_role }}</div>
                    </td>
                    <td><span class="neu-badge neu-badge-slate font-mono">{{ $log->action }}</span></td>
                    <td class="font-mono" style="font-size:0.78rem;">
                        {{ $log->target_type }} #{{ $log->target_id }}
                        @if($log->new_values)
                            <div class="text-secondary">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted" style="text-align:center;">Belum ada catatan audit.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection

@extends('layouts.panel')
@section('title', 'Kelola Akun Admin & Pengguna — Superadmin LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Kelola akun admin dan status pengguna</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Tetapkan admin per outlet, aktif/nonaktifkan akun, atau buka kunci akun yang terkena proteksi lockout.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-table-wrap">
        <table class="neu-table">
            <thead>
                <tr>
                    <th>Nama &amp; Email</th>
                    <th>Peran</th>
                    <th>Outlet</th>
                    <th>Status &amp; Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <strong>{{ $u->name }}</strong>
                            <div class="text-muted" style="font-size:0.8rem;">{{ $u->email }}</div>
                            @if($u->isLocked())
                                <span class="neu-badge neu-badge-rust" style="font-size:0.7rem;">Terkunci sementara</span>
                            @endif
                        </td>
                        <td><span class="neu-badge neu-badge-slate font-mono">{{ $u->role }}</span></td>
                        <td>{{ $u->outlet?->name ?? 'Global' }}</td>
                        <td>
                            <div class="flex-gap">
                                <form method="POST" action="{{ route('panel.superadmin.accounts.toggle', $u) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="neu-btn neu-btn-sm {{ $u->is_active ? 'neu-btn-sage' : 'neu-btn-danger' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                                @if($u->isLocked() || $u->failed_login_attempts > 0)
                                    <form method="POST" action="{{ route('panel.superadmin.accounts.unlock', $u) }}" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Buka Kunci</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:12px;">Tambah admin outlet</h2>
        <form method="POST" action="{{ route('panel.superadmin.accounts.store') }}">
            @csrf
            <div class="neu-field">
                <label class="neu-label" for="adm-name">Nama lengkap</label>
                <input id="adm-name" type="text" name="name" class="neu-input" required>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="adm-wa">Nomor WhatsApp</label>
                <input id="adm-wa" type="text" name="phone" class="neu-input font-mono" required>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="adm-email">Email</label>
                <input id="adm-email" type="email" name="email" class="neu-input" required>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="adm-outlet">Outlet</label>
                <select id="adm-outlet" name="outlet_id" class="neu-select">
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="adm-pass">Kata sandi awal (min. 8 + huruf besar/kecil/angka/simbol)</label>
                <input id="adm-pass" type="password" name="password" class="neu-input" required>
            </div>
            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Buat akun admin</button>
        </form>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection

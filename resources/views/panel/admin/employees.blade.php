@extends('layouts.panel')
@section('title', 'Pegawai Outlet — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Pegawai outlet</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Tambah dan kelola akun staf serta kurir untuk {{ $outlet->name }}.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-table-wrap">
        <table class="neu-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>Outlet</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                    <tr>
                        <td>
                            <strong>{{ $emp->name }}</strong>
                            <div class="text-muted" style="font-size:0.8rem;">{{ $emp->email }} · {{ $emp->phone }}</div>
                        </td>
                        <td><span class="neu-badge neu-badge-slate">{{ $emp->role }}</span></td>
                        <td>{{ $emp->outlet?->name }}</td>
                        <td>
                            <form method="POST" action="{{ route('panel.employees.toggle', $emp) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="neu-btn neu-btn-sm {{ $emp->is_active ? 'neu-btn-sage' : 'neu-btn-danger' }}">
                                    {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:12px;">Tambah akun pegawai</h2>
        <form method="POST" action="{{ route('panel.employees.store') }}">
            @csrf
            <div class="neu-field">
                <label class="neu-label" for="emp-name">Nama lengkap</label>
                <input id="emp-name" type="text" name="name" class="neu-input" required>
            </div>
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="emp-phone">WhatsApp</label>
                    <input id="emp-phone" type="text" name="phone" class="neu-input font-mono" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="emp-role">Peran</label>
                    <select id="emp-role" name="role" class="neu-select">
                        <option value="staff">Staf outlet</option>
                        <option value="courier">Kurir</option>
                    </select>
                </div>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="emp-email">Email login panel</label>
                <input id="emp-email" type="email" name="email" class="neu-input" required>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="emp-pass">Kata sandi awal (min. 8 + huruf besar/kecil/angka/simbol)</label>
                <input id="emp-pass" type="password" name="password" class="neu-input" required>
            </div>
            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Tambah pegawai</button>
        </form>
    </div>
</div>
@endsection

@php
    $user = auth()->user();
    $role = $user?->role;

    if (! $user) {
        $navItems = [
            ['label' => 'Beranda', 'icon' => 'store', 'url' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Layanan', 'icon' => 'sparkles', 'url' => route('public.services'), 'active' => request()->routeIs('public.services')],
            ['label' => 'Pesan', 'icon' => 'plus', 'url' => route('member.wizard'), 'fab' => true],
            ['label' => 'Lacak', 'icon' => 'ticket', 'url' => route('public.track'), 'active' => request()->routeIs('public.track')],
            ['label' => 'Masuk', 'icon' => 'users', 'url' => route('login'), 'active' => request()->routeIs('login')],
        ];
    } elseif ($role === 'member') {
        $navItems = [
            ['label' => 'Beranda', 'icon' => 'store', 'url' => route('member.dashboard'), 'active' => request()->routeIs('member.dashboard')],
            ['label' => 'Pesanan', 'icon' => 'ticket', 'url' => route('member.orders.index'), 'active' => request()->routeIs('member.orders*')],
            ['label' => 'Pesan', 'icon' => 'plus', 'url' => route('member.wizard'), 'fab' => true],
            ['label' => 'Poin', 'icon' => 'star', 'url' => route('member.points'), 'active' => request()->routeIs('member.points')],
            ['label' => 'Profil', 'icon' => 'users', 'url' => route('member.profile'), 'active' => request()->routeIs('member.profile*')],
        ];
    } elseif ($role === 'courier') {
        $navItems = [
            ['label' => 'Rute', 'icon' => 'truck', 'url' => route('panel.kurir.tugas'), 'active' => request()->routeIs('panel.kurir.tugas*')],
            ['label' => 'COD', 'icon' => 'wallet', 'url' => route('panel.kurir.cod'), 'active' => request()->routeIs('panel.kurir.cod*')],
            ['label' => 'Tugas', 'icon' => 'map-pin', 'url' => route('panel.kurir.tugas'), 'fab' => true],
            ['label' => 'Notif', 'icon' => 'bell', 'url' => route('panel.notifications'), 'active' => request()->routeIs('panel.notifications')],
            ['label' => 'Profil', 'icon' => 'users', 'url' => route('panel.profile'), 'active' => request()->routeIs('panel.profile*')],
        ];
    } elseif ($role === 'staff') {
        $navItems = [
            ['label' => 'Ringkas', 'icon' => 'dashboard', 'url' => route('panel.staff.overview'), 'active' => request()->routeIs('panel.staff*')],
            ['label' => 'Kanban', 'icon' => 'kanban', 'url' => route('panel.kanban'), 'active' => request()->routeIs('panel.kanban*')],
            ['label' => 'Walk-In', 'icon' => 'plus', 'url' => route('panel.walkin'), 'fab' => true],
            ['label' => 'Bayar', 'icon' => 'check', 'url' => route('panel.handover'), 'active' => request()->routeIs('panel.handover*')],
            ['label' => 'Profil', 'icon' => 'users', 'url' => route('panel.profile'), 'active' => request()->routeIs('panel.profile*')],
        ];
    } else {
        $navItems = [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('panel.dashboard'), 'active' => request()->routeIs('panel.dashboard')],
            ['label' => 'Kanban', 'icon' => 'kanban', 'url' => route('panel.kanban'), 'active' => request()->routeIs('panel.kanban*')],
            ['label' => 'Terima', 'icon' => 'plus', 'url' => route('panel.walkin'), 'fab' => true],
            ['label' => 'Pesanan', 'icon' => 'ticket', 'url' => route('panel.orders'), 'active' => request()->routeIs('panel.orders*')],
            ['label' => 'Laporan', 'icon' => 'chart', 'url' => route('panel.reports'), 'active' => request()->routeIs('panel.reports*')],
        ];
    }
@endphp

<nav class="neu-bottom-nav no-print" data-bottom-nav aria-label="Navigasi cepat mobile">
    @foreach($navItems as $item)
        @if(!empty($item['fab']))
            <a href="{{ $item['url'] }}" class="neu-bottom-fab-wrap" data-bottom-nav-tap aria-label="{{ $item['label'] }}">
                <span class="neu-bottom-fab">
                    @include('partials.icon', ['name' => $item['icon'], 'size' => 22])
                </span>
                <span class="neu-bottom-fab-label">{{ $item['label'] }}</span>
            </a>
        @else
            <a href="{{ $item['url'] }}" class="neu-bottom-nav-item {{ !empty($item['active']) ? 'is-active' : '' }}" data-bottom-nav-tap>
                <span class="neu-bottom-icon-pill">
                    @include('partials.icon', ['name' => $item['icon'], 'size' => 19])
                </span>
                <span class="neu-bottom-label">{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>

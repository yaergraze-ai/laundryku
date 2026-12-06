<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#B85D3B">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon-pwa.svg') }}">
    <title>@yield('title', 'Panel Operasional — LaundryKu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/neumorphism.css') }}?v={{ filemtime(public_path('css/neumorphism.css')) }}">
    @vite(['resources/js/main.js'])
    @stack('head')
    @stack('vite')
</head>
@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotificationCount();
    $allOutlets = $user->role === 'super_admin' ? \App\Models\Outlet::orderBy('id')->get() : collect();
    $activeOutletId = $user->role === 'super_admin'
        ? (int) (session('panel_outlet_id') ?: ($allOutlets->first()?->id ?? 1))
        : (int) ($user->outlet_id ?: 1);
    $activeOutlet = \App\Models\Outlet::find($activeOutletId);
    $unreadPanelChat = $user->hasRole(['staff', 'admin', 'super_admin'])
        ? (int) \App\Models\ChatConversation::where('outlet_id', $activeOutletId)->sum('unread_for_panel')
        : 0;
@endphp
<body
    data-socket-url="{{ config('services.realtime.socket_url') }}"
    data-socket-outlet="{{ $activeOutletId }}"
    data-socket-outlet-token="{{ \App\Services\RealtimeBroadcaster::signRoomToken('outlet:' . $activeOutletId) }}"
>
    <div class="neu-scroll-progress" aria-hidden="true"></div>
    <div class="neu-panel-shell">
        <div id="panel-sidebar-backdrop" class="neu-sidebar-backdrop no-print" data-close-sidebar></div>
        <aside id="panel-sidebar" class="neu-sidebar no-print">
            <div>
                <div class="flex-between" style="flex-wrap:nowrap;">
                    <a href="{{ route($user->homeRoute()) }}" class="neu-brand">
                        <span class="neu-brand-mark">@include('partials.icon', ['name' => 'droplet', 'size' => 20])</span>
                        <span>
                            {{ \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') }}
                            <span class="neu-brand-sub">{{ strtoupper(str_replace('_', ' ', $user->role)) }}</span>
                        </span>
                    </a>
                    <button type="button" class="neu-btn-icon neu-mobile-toggle" data-toggle-target="panel-sidebar" aria-label="Tutup sidebar">&times;</button>
                </div>

                @php
                    $isSuperAdmin = $user->role === 'super_admin';
                    $isAdmin = $user->role === 'admin';
                    $isMultiGroup = $isSuperAdmin || $isAdmin;

                    $isSuperGroupActive = request()->routeIs(['panel.superadmin*', 'panel.member-levels*', 'panel.audit-logs*']);
                    $isBranchGroupActive = request()->routeIs(['panel.orders*', 'panel.reports*', 'panel.expenses*', 'panel.employees*', 'panel.reviews*', 'panel.complaints*', 'panel.chat*', 'panel.kurir*']);
                    $isCatalogOpsActive = request()->routeIs(['panel.services*', 'panel.vouchers*', 'panel.auto-promos*', 'panel.slots*', 'panel.kanban*', 'panel.handover*', 'panel.cash-recap*', 'panel.walkin*', 'panel.scan*']);
                    $superOpenGroup = match (true) {
                        $isBranchGroupActive => 'branch',
                        $isCatalogOpsActive => 'catalog',
                        default => 'superadmin',
                    };

                    $isOpsActive = request()->routeIs(['panel.orders*', 'panel.kanban*', 'panel.walkin*', 'panel.handover*', 'panel.cash-recap*', 'panel.kurir*', 'panel.scan*']);
                    $isServiceActive = request()->routeIs(['panel.services*', 'panel.vouchers*', 'panel.auto-promos*', 'panel.slots*']);
                    $isReportActive = request()->routeIs(['panel.member-levels*', 'panel.employees*', 'panel.reports*', 'panel.expenses*', 'panel.reviews*', 'panel.complaints*', 'panel.chat*', 'panel.audit-logs*']);
                    $openGroup = match (true) {
                        $isServiceActive => 'services',
                        $isReportActive => 'reports',
                        default => 'ops',
                    };
                @endphp

                <nav class="neu-sidebar-nav" @if($isMultiGroup) data-sidebar-accordion @endif aria-label="Menu panel operasional">
                    @if($isSuperAdmin)
                        <a href="{{ route('panel.dashboard') }}" class="neu-sidebar-link {{ request()->routeIs('panel.dashboard') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'dashboard', 'size' => 17]) Dashboard
                        </a>

                        <div class="neu-sidebar-group {{ $superOpenGroup === 'superadmin' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $superOpenGroup === 'superadmin' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'shield', 'size' => 16])
                                    <span>Pusat Superadmin</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.superadmin.outlets') }}" class="neu-sidebar-link {{ request()->routeIs('panel.superadmin.outlets*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'store', 'size' => 16]) Kelola outlet
                                    </a>
                                    <a href="{{ route('panel.superadmin.accounts') }}" class="neu-sidebar-link {{ request()->routeIs('panel.superadmin.accounts*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'users', 'size' => 16]) Akun admin &amp; user
                                    </a>
                                    <a href="{{ route('panel.superadmin.combined-reports') }}" class="neu-sidebar-link {{ request()->routeIs('panel.superadmin.combined-reports*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'chart', 'size' => 16]) Laporan gabungan
                                    </a>
                                    <a href="{{ route('panel.superadmin.complaints') }}" class="neu-sidebar-link {{ request()->routeIs('panel.superadmin.complaints*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'message', 'size' => 16]) Monitoring komplain
                                    </a>
                                    <a href="{{ route('panel.superadmin.settings') }}" class="neu-sidebar-link {{ request()->routeIs('panel.superadmin.settings*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'settings', 'size' => 16]) Pengaturan global
                                    </a>
                                    <a href="{{ route('panel.member-levels') }}" class="neu-sidebar-link {{ request()->routeIs('panel.member-levels*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'users', 'size' => 16]) Member &amp; level
                                    </a>
                                    <a href="{{ route('panel.audit-logs') }}" class="neu-sidebar-link {{ request()->routeIs('panel.audit-logs*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'shield', 'size' => 16]) Log audit
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="neu-sidebar-group {{ $superOpenGroup === 'branch' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $superOpenGroup === 'branch' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'chart', 'size' => 16])
                                    <span>Supervisi Cabang</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.orders') }}" class="neu-sidebar-link {{ request()->routeIs('panel.orders*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'ticket', 'size' => 16]) Pesanan &amp; penugasan
                                    </a>
                                    <a href="{{ route('panel.reports') }}" class="neu-sidebar-link {{ request()->routeIs('panel.reports*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'chart', 'size' => 16]) Laporan outlet
                                    </a>
                                    <a href="{{ route('panel.expenses') }}" class="neu-sidebar-link {{ request()->routeIs('panel.expenses*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Pengeluaran &amp; stok
                                    </a>
                                    <a href="{{ route('panel.employees') }}" class="neu-sidebar-link {{ request()->routeIs('panel.employees*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'users', 'size' => 16]) Pegawai outlet
                                    </a>
                                    <a href="{{ route('panel.reviews') }}" class="neu-sidebar-link {{ request()->routeIs('panel.reviews*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'star', 'size' => 16]) Ulasan
                                    </a>
                                    <a href="{{ route('panel.complaints') }}" class="neu-sidebar-link {{ request()->routeIs('panel.complaints*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'message', 'size' => 16]) Komplain
                                    </a>
                                    <a href="{{ route('panel.chat') }}" class="neu-sidebar-link {{ request()->routeIs('panel.chat*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'message', 'size' => 16]) Chat pelanggan
                                        @if($unreadPanelChat > 0)
                                            <span class="neu-sidebar-badge">{{ $unreadPanelChat }}</span>
                                        @endif
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="neu-sidebar-group {{ $superOpenGroup === 'catalog' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $superOpenGroup === 'catalog' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'sparkles', 'size' => 16])
                                    <span>Katalog &amp; Operasional</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.services') }}" class="neu-sidebar-link {{ request()->routeIs('panel.services*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'sparkles', 'size' => 16]) Layanan &amp; add-on
                                    </a>
                                    <a href="{{ route('panel.vouchers') }}" class="neu-sidebar-link {{ request()->routeIs('panel.vouchers*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'ticket', 'size' => 16]) Voucher
                                    </a>
                                    <a href="{{ route('panel.auto-promos') }}" class="neu-sidebar-link {{ request()->routeIs('panel.auto-promos*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'star', 'size' => 16]) Promo otomatis
                                    </a>
                                    <a href="{{ route('panel.slots') }}" class="neu-sidebar-link {{ request()->routeIs('panel.slots*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'calendar', 'size' => 16]) Slot jemput/antar
                                    </a>
                                    <a href="{{ route('panel.kanban') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kanban*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'kanban', 'size' => 16]) Antrean kanban
                                    </a>
                                    <a href="{{ route('panel.handover') }}" class="neu-sidebar-link {{ request()->routeIs('panel.handover*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'check', 'size' => 16]) Serah terima &amp; bayar
                                    </a>
                                    <a href="{{ route('panel.cash-recap') }}" class="neu-sidebar-link {{ request()->routeIs('panel.cash-recap*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Rekap kas
                                    </a>
                                </div>
                            </div>
                        </div>
                    @elseif($isAdmin)
                        <a href="{{ route('panel.dashboard') }}" class="neu-sidebar-link {{ request()->routeIs('panel.dashboard') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'dashboard', 'size' => 17]) Dashboard
                        </a>

                        <div class="neu-sidebar-group {{ $openGroup === 'ops' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $openGroup === 'ops' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'kanban', 'size' => 16])
                                    <span>Operasional</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.orders') }}" class="neu-sidebar-link {{ request()->routeIs('panel.orders*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'ticket', 'size' => 16]) Pesanan &amp; penugasan
                                    </a>
                                    <a href="{{ route('panel.kanban') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kanban*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'kanban', 'size' => 16]) Antrean kanban
                                    </a>
                                    <a href="{{ route('panel.walkin') }}" class="neu-sidebar-link {{ request()->routeIs('panel.walkin*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'plus', 'size' => 16]) Terima cucian
                                    </a>
                                    <a href="{{ route('panel.handover') }}" class="neu-sidebar-link {{ request()->routeIs('panel.handover*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'check', 'size' => 16]) Serah terima &amp; bayar
                                    </a>
                                    <a href="{{ route('panel.cash-recap') }}" class="neu-sidebar-link {{ request()->routeIs('panel.cash-recap*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Rekap kas
                                    </a>
                                    <a href="{{ route('panel.kurir.tugas') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kurir*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'truck', 'size' => 16]) Tugas kurir
                                    </a>
                                    <a href="{{ route('panel.scan') }}" class="neu-sidebar-link {{ request()->routeIs('panel.scan*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'eye', 'size' => 16]) Scan QR tiket
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="neu-sidebar-group {{ $openGroup === 'services' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $openGroup === 'services' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'sparkles', 'size' => 16])
                                    <span>Layanan &amp; Promo</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.services') }}" class="neu-sidebar-link {{ request()->routeIs('panel.services*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'sparkles', 'size' => 16]) Layanan &amp; add-on
                                    </a>
                                    <a href="{{ route('panel.vouchers') }}" class="neu-sidebar-link {{ request()->routeIs('panel.vouchers*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'ticket', 'size' => 16]) Voucher
                                    </a>
                                    <a href="{{ route('panel.auto-promos') }}" class="neu-sidebar-link {{ request()->routeIs('panel.auto-promos*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'star', 'size' => 16]) Promo otomatis
                                    </a>
                                    <a href="{{ route('panel.slots') }}" class="neu-sidebar-link {{ request()->routeIs('panel.slots*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'calendar', 'size' => 16]) Slot jemput/antar
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="neu-sidebar-group {{ $openGroup === 'reports' ? 'is-open' : '' }}" data-sidebar-group>
                            <button type="button" class="neu-sidebar-group-btn" data-sidebar-group-toggle aria-expanded="{{ $openGroup === 'reports' ? 'true' : 'false' }}">
                                <span class="neu-sidebar-group-title">
                                    @include('partials.icon', ['name' => 'chart', 'size' => 16])
                                    <span>Pelanggan &amp; Laporan</span>
                                </span>
                                <span class="neu-sidebar-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                            <div class="neu-sidebar-group-panel">
                                <div class="neu-sidebar-group-inner">
                                    <a href="{{ route('panel.employees') }}" class="neu-sidebar-link {{ request()->routeIs('panel.employees*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'users', 'size' => 16]) Pegawai outlet
                                    </a>
                                    <a href="{{ route('panel.expenses') }}" class="neu-sidebar-link {{ request()->routeIs('panel.expenses*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Pengeluaran &amp; stok
                                    </a>
                                    <a href="{{ route('panel.reports') }}" class="neu-sidebar-link {{ request()->routeIs('panel.reports*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'chart', 'size' => 16]) Laporan outlet
                                    </a>
                                    <a href="{{ route('panel.member-levels') }}" class="neu-sidebar-link {{ request()->routeIs('panel.member-levels*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'users', 'size' => 16]) Member &amp; level
                                    </a>
                                    <a href="{{ route('panel.reviews') }}" class="neu-sidebar-link {{ request()->routeIs('panel.reviews*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'star', 'size' => 16]) Ulasan
                                    </a>
                                    <a href="{{ route('panel.complaints') }}" class="neu-sidebar-link {{ request()->routeIs('panel.complaints*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'message', 'size' => 16]) Komplain
                                    </a>
                                    <a href="{{ route('panel.chat') }}" class="neu-sidebar-link {{ request()->routeIs('panel.chat*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'message', 'size' => 16]) Chat pelanggan
                                        @if($unreadPanelChat > 0)
                                            <span class="neu-sidebar-badge">{{ $unreadPanelChat }}</span>
                                        @endif
                                    </a>
                                    <a href="{{ route('panel.audit-logs') }}" class="neu-sidebar-link {{ request()->routeIs('panel.audit-logs*') ? 'is-active' : '' }}">
                                        @include('partials.icon', ['name' => 'shield', 'size' => 16]) Log audit
                                    </a>
                                </div>
                            </div>
                        </div>
                    @elseif($user->hasRole(['staff']))
                        <a href="{{ route('panel.staff.overview') }}" class="neu-sidebar-link {{ request()->routeIs('panel.staff*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'dashboard', 'size' => 16]) Ringkasan shift
                        </a>
                        <a href="{{ route('panel.kanban') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kanban*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'kanban', 'size' => 16]) Antrean kanban
                        </a>
                        <a href="{{ route('panel.walkin') }}" class="neu-sidebar-link {{ request()->routeIs('panel.walkin*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'plus', 'size' => 16]) Terima cucian
                        </a>
                        <a href="{{ route('panel.handover') }}" class="neu-sidebar-link {{ request()->routeIs('panel.handover*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'check', 'size' => 16]) Serah terima &amp; bayar
                        </a>
                        <a href="{{ route('panel.chat') }}" class="neu-sidebar-link {{ request()->routeIs('panel.chat*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'message', 'size' => 16]) Chat pelanggan
                            @if($unreadPanelChat > 0)
                                <span class="neu-sidebar-badge">{{ $unreadPanelChat }}</span>
                            @endif
                        </a>
                        <a href="{{ route('panel.cash-recap') }}" class="neu-sidebar-link {{ request()->routeIs('panel.cash-recap*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Rekap kas
                        </a>
                        <a href="{{ route('panel.expenses') }}" class="neu-sidebar-link {{ request()->routeIs('panel.expenses*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'sparkles', 'size' => 16]) Stok bahan
                        </a>
                        <a href="{{ route('panel.scan') }}" class="neu-sidebar-link {{ request()->routeIs('panel.scan*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'eye', 'size' => 16]) Scan QR tiket
                        </a>
                        <a href="{{ route('panel.profile') }}" class="neu-sidebar-link {{ request()->routeIs('panel.profile*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'settings', 'size' => 16]) Profil &amp; shift
                        </a>
                    @elseif($user->hasRole(['courier']))
                        <a href="{{ route('panel.kurir.tugas') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kurir.tugas*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'truck', 'size' => 16]) Tugas &amp; rute
                        </a>
                        <a href="{{ route('panel.scan') }}" class="neu-sidebar-link {{ request()->routeIs('panel.scan*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'eye', 'size' => 16]) Scan QR tiket
                        </a>
                        <a href="{{ route('panel.kurir.cod') }}" class="neu-sidebar-link {{ request()->routeIs('panel.kurir.cod*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'wallet', 'size' => 16]) Setoran COD
                        </a>
                        <a href="{{ route('panel.notifications') }}" class="neu-sidebar-link {{ request()->routeIs('panel.notifications*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'bell', 'size' => 16]) Notifikasi
                        </a>
                        <a href="{{ route('panel.profile') }}" class="neu-sidebar-link {{ request()->routeIs('panel.profile*') ? 'is-active' : '' }}">
                            @include('partials.icon', ['name' => 'settings', 'size' => 16]) Profil &amp; kendaraan
                        </a>
                    @endif
                </nav>
            </div>

            <div class="neu-well-sm mt-3">
                <div class="flex-gap mb-2" style="flex-wrap:nowrap;">
                    @if($user->avatarImageUrl())
                        <img src="{{ $user->avatarImageUrl() }}" alt="{{ $user->name }}" style="width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                    @endif
                    <div style="min-width:0;">
                        <strong style="display:block;font-size:0.84rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $user->name }}</strong>
                        <span class="text-muted" style="font-size:0.74rem;display:block;">
                            {{ $user->role === 'super_admin' ? 'Pusat LaundryKu' : ($activeOutlet?->name ?? 'Outlet') }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('panel.profile') }}" class="neu-btn neu-btn-ghost neu-btn-xs" style="width:100%;">Pengaturan profil</a>
                @if($user->role === 'super_admin' && $allOutlets->count() > 1)
                    <form method="GET" action="{{ url()->current() }}" class="neu-mobile-only mt-2" style="margin-bottom:0;">
                        <div class="neu-inline-group">
                            <select name="outlet_id" class="neu-select" style="min-height:36px;padding:6px 10px;font-size:0.82rem;" aria-label="Pilih outlet fokus mobile">
                                @foreach($allOutlets as $outOpt)
                                    <option value="{{ $outOpt->id }}" {{ $outOpt->id === $activeOutletId ? 'selected' : '' }}>
                                        {{ $outOpt->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Pindah</button>
                        </div>
                    </form>
                @endif
            </div>
        </aside>

        <div class="neu-panel-main">
            <header class="neu-panel-topbar no-print">
                <div class="neu-panel-topbar-left">
                    <button type="button" class="neu-btn-icon neu-mobile-toggle" data-toggle-target="panel-sidebar" aria-expanded="false" aria-label="Menu panel">
                        @include('partials.icon', ['name' => 'dashboard', 'size' => 19])
                    </button>
                    <span class="neu-panel-topbar-title">
                        {{ $user->role === 'super_admin' ? 'Pusat · ' . ($activeOutlet?->name ?? '-') : ($activeOutlet?->name ?? 'LaundryKu') }}
                    </span>
                    @if($user->role === 'super_admin' && $allOutlets->count() > 1)
                        <form method="GET" action="{{ url()->current() }}" class="neu-panel-outlet-bar neu-hide-mobile-sm">
                            <div class="neu-inline-group">
                                <select name="outlet_id" class="neu-select" style="min-height:36px;padding:6px 12px;font-size:0.84rem;width:auto;" aria-label="Pilih outlet fokus">
                                    @foreach($allOutlets as $outOpt)
                                        <option value="{{ $outOpt->id }}" {{ $outOpt->id === $activeOutletId ? 'selected' : '' }}>
                                            {{ $outOpt->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Pindah</button>
                            </div>
                        </form>
                    @endif
                </div>

                <div class="neu-nav-right">
                    <a href="{{ route('panel.notifications') }}" class="neu-btn-icon" aria-label="Notifikasi panel">
                        @include('partials.icon', ['name' => 'bell', 'size' => 18])
                        @if($unreadCount > 0)
                            <span class="neu-icon-badge">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">
                            @include('partials.icon', ['name' => 'logout', 'size' => 16]) Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main class="neu-panel-content">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.mobile-bottom-nav')

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>

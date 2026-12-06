<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#B85D3B">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon-pwa.svg') }}">
    <title>@yield('title', 'Portal Member — LaundryKu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/neumorphism.css') }}?v={{ filemtime(public_path('css/neumorphism.css')) }}">
    @vite(['resources/js/main.js'])
    @stack('vite')
</head>
<body
    class="has-bottom-nav"
    data-socket-url="{{ config('services.realtime.socket_url') }}"
    data-socket-user="{{ auth()->id() }}"
    data-socket-user-token="{{ \App\Services\RealtimeBroadcaster::signRoomToken('user:' . auth()->id()) }}"
    @yield('body-attrs')
>
    <div class="neu-scroll-progress" aria-hidden="true"></div>
    @php
        $unreadCount = auth()->user()->unreadNotificationCount();
        $unreadChatCount = (int) \App\Models\ChatConversation::where('member_id', auth()->id())->sum('unread_for_member');
    @endphp
    <header class="neu-navbar neu-member-navbar">
        <div class="neu-container neu-navbar-inner">
            <a href="{{ route('member.dashboard') }}" class="neu-brand">
                <span class="neu-brand-mark">@include('partials.icon', ['name' => 'droplet', 'size' => 22])</span>
                <span>{{ \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') }}</span>
            </a>

            <nav id="member-nav-links" class="neu-nav-links" aria-label="Navigasi member">
                <a href="{{ route('member.dashboard') }}" class="neu-nav-link {{ request()->routeIs('member.dashboard') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('member.wizard') }}" class="neu-nav-link {{ request()->routeIs('member.wizard*') ? 'is-active' : '' }}">Pesan jemput</a>
                <a href="{{ route('member.orders.index') }}" class="neu-nav-link {{ request()->routeIs('member.orders*') ? 'is-active' : '' }}">Pesanan</a>
                <a href="{{ route('member.chat') }}" class="neu-nav-link {{ request()->routeIs('member.chat*') ? 'is-active' : '' }}">
                    Chat
                    @if($unreadChatCount > 0)
                        <span class="neu-sidebar-badge" style="margin-left:5px;">{{ $unreadChatCount }}</span>
                    @endif
                </a>
                <a href="{{ route('member.points') }}" class="neu-nav-link {{ request()->routeIs('member.points') ? 'is-active' : '' }}">Poin &amp; level</a>
                <a href="{{ route('member.addresses') }}" class="neu-nav-link {{ request()->routeIs('member.addresses*') ? 'is-active' : '' }}">Alamat</a>
                <a href="{{ route('member.profile') }}" class="neu-nav-link {{ request()->routeIs('member.profile*') ? 'is-active' : '' }}">Profil</a>
            </nav>

            <div class="neu-nav-right">
                <a href="{{ route('member.chat') }}" class="neu-btn-icon" aria-label="Chat outlet">
                    @include('partials.icon', ['name' => 'message', 'size' => 18])
                    @if($unreadChatCount > 0)
                        <span class="neu-icon-badge">{{ $unreadChatCount }}</span>
                    @endif
                </a>
                <a href="{{ route('member.notifications') }}" class="neu-btn-icon" aria-label="Notifikasi">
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
        </div>
    </header>

    <main class="neu-section-sm">
        <div class="neu-container">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>

    @include('partials.mobile-bottom-nav')

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>

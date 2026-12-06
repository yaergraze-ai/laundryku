<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#B85D3B">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon-pwa.svg') }}">
    <title>@yield('title', \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') . ' — Laundry Antar-Jemput Harian')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/neumorphism.css') }}?v={{ filemtime(public_path('css/neumorphism.css')) }}">
    @vite(['resources/js/main.js'])
    @stack('vite')
</head>
<body data-socket-url="{{ config('services.realtime.socket_url') }}" @yield('body-attrs')>
    <div class="neu-scroll-progress" aria-hidden="true"></div>

    <header class="neu-navbar">
        <div class="neu-container neu-navbar-inner">
            <a href="{{ route('home') }}" class="neu-brand">
                <span class="neu-brand-mark">@include('partials.icon', ['name' => 'droplet', 'size' => 22])</span>
                <span>{{ \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') }}</span>
            </a>

            <nav id="public-nav-links" class="neu-nav-links" aria-label="Navigasi utama">
                <a href="{{ route('public.services') }}" class="neu-nav-link {{ request()->routeIs('public.services') ? 'is-active' : '' }}">Layanan</a>
                <a href="{{ route('public.area') }}" class="neu-nav-link {{ request()->routeIs('public.area') ? 'is-active' : '' }}">Area layanan</a>
                <a href="{{ route('public.track') }}" class="neu-nav-link {{ request()->routeIs('public.track') ? 'is-active' : '' }}">Cek status</a>
                <a href="{{ route('public.reviews') }}" class="neu-nav-link {{ request()->routeIs('public.reviews') ? 'is-active' : '' }}">Ulasan</a>
                <a href="{{ route('public.faq') }}" class="neu-nav-link {{ request()->routeIs('public.faq') ? 'is-active' : '' }}">FAQ</a>
            </nav>

            <div class="neu-nav-right">
                @auth
                    <a href="{{ route(auth()->user()->homeRoute()) }}" class="neu-btn neu-btn-primary neu-btn-sm">
                        Portal<span class="neu-hide-mobile-sm"> ({{ auth()->user()->name }})</span>
                    </a>
                @else
                    <a href="{{ route('register') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Daftar</a>
                    <a href="{{ route('login') }}" class="neu-btn neu-btn-primary neu-btn-sm">Masuk</a>
                @endauth
                <button type="button" class="neu-btn-icon neu-nav-toggle" data-toggle-target="public-nav-links" aria-controls="public-nav-links" aria-expanded="false" aria-label="Buka menu navigasi">
                    @include('partials.icon', ['name' => 'menu', 'size' => 18])
                </button>
            </div>
        </div>
    </header>

    <main>
        <div class="neu-container mt-3">
            @include('partials.flash')
        </div>
        @yield('content')
    </main>

    <footer style="border-top:1px solid var(--border-hairline);padding:44px 0;margin-top:40px;">
        <div class="neu-container neu-grid-3">
            <div>
                <div class="neu-brand mb-2">
                    <span class="neu-brand-mark">@include('partials.icon', ['name' => 'droplet', 'size' => 20])</span>
                    <span>{{ \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') }}</span>
                </div>
                <p class="text-secondary" style="font-size:0.9rem;">
                    {{ \App\Models\GlobalSetting::getValue('footer_summary', 'Cucian dijemput, dicuci, dan diantar kembali sesuai jadwal.') }}
                </p>
            </div>
            <div>
                <h4 class="mb-2">Outlet utama</h4>
                @php $mainOutlet = \App\Models\Outlet::active()->first(); @endphp
                @if($mainOutlet)
                    <p class="text-secondary" style="font-size:0.88rem;margin:0;">
                        <strong>{{ $mainOutlet->name }}</strong><br>
                        {{ $mainOutlet->address }}<br>
                        Buka setiap hari {{ $mainOutlet->open_time }} - {{ $mainOutlet->close_time }} WIB<br>
                        WhatsApp: <span class="font-mono">{{ $mainOutlet->whatsapp }}</span>
                    </p>
                @endif
            </div>
            <div>
                <h4 class="mb-2">Informasi &amp; Akses</h4>
                <div style="display:flex;flex-direction:column;gap:6px;font-size:0.9rem;">
                    <a href="{{ route('public.services') }}">Daftar layanan dan harga</a>
                    <a href="{{ route('public.area') }}">Area layanan &amp; cek ongkir</a>
                    <a href="{{ route('public.reviews') }}">Ulasan pelanggan</a>
                    <a href="{{ route('public.track') }}">Cek status cucian</a>
                    <a href="{{ route('public.faq') }}">FAQ dan kebijakan ganti rugi</a>
                    <a href="{{ route('panel.login') }}">Masuk panel pegawai / admin</a>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.mobile-bottom-nav')

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>

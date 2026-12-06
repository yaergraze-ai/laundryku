<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#B85D3B">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon-pwa.svg') }}">
    <title>@yield('title', 'Masuk — LaundryKu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/neumorphism.css') }}?v={{ filemtime(public_path('css/neumorphism.css')) }}">
</head>
<body class="neu-auth-body">
    <header class="neu-navbar neu-auth-navbar">
        <div class="neu-container neu-navbar-inner">
            <a href="{{ route('home') }}" class="neu-brand">
                <span class="neu-brand-mark">@include('partials.icon', ['name' => 'droplet', 'size' => 20])</span>
                <span>{{ \App\Models\GlobalSetting::getValue('business_name', 'LaundryKu') }}</span>
            </a>
            <div class="neu-nav-right">
                <a href="{{ route('home') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Beranda</a>
                <a href="{{ route('public.services') }}" class="neu-btn neu-btn-ghost neu-btn-sm neu-hide-mobile-sm">Layanan</a>
            </div>
        </div>
    </header>

    <main class="neu-auth-main">
        <div class="neu-auth-shell">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>

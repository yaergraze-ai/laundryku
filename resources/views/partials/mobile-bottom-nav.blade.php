@php
    $user = auth()->user();
@endphp

@if($user && $user->role === 'member')
    @php
        $navItems = [
            ['label' => 'Beranda', 'icon' => 'store', 'url' => route('member.dashboard'), 'active' => request()->routeIs('member.dashboard')],
            ['label' => 'Pesanan', 'icon' => 'ticket', 'url' => route('member.orders.index'), 'active' => request()->routeIs('member.orders*', 'member.complaints*', 'member.reviews*')],
            ['label' => 'Pesan', 'icon' => 'plus', 'url' => route('member.wizard'), 'fab' => true],
            ['label' => 'Poin', 'icon' => 'star', 'url' => route('member.points'), 'active' => request()->routeIs('member.points')],
            ['label' => 'Profil', 'icon' => 'users', 'url' => route('member.profile'), 'active' => request()->routeIs('member.profile*', 'member.addresses*')],
        ];
    @endphp

    <nav class="neu-bottom-nav no-print" data-bottom-nav aria-label="Navigasi cepat member mobile">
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
@endif

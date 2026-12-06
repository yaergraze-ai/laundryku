@extends('layouts.public')
@section('title', 'Ulasan Pelanggan — LaundryKu')

@section('content')
<section class="neu-section-sm">
    <div class="neu-container">
        <div class="flex-between mb-3">
            <div>
                <h1 style="font-size:clamp(1.7rem, 3vw, 2.1rem);">Ulasan pelanggan</h1>
                <p class="text-secondary" style="margin:4px 0 0;">Penilaian dari pesanan selesai di {{ $selectedOutlet?->name ?? 'LaundryKu' }}.</p>
            </div>
            <form method="GET" action="{{ route('public.reviews') }}" class="neu-filter-bar">
                @if($outlets->count() > 1)
                    <select name="outlet_id" class="neu-select" style="width:auto;min-height:40px;" aria-label="Pilih outlet">
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}" {{ $selectedOutlet?->id === $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="layanan" class="neu-select" style="width:auto;min-height:40px;" aria-label="Filter layanan">
                    <option value="">Semua layanan</option>
                    @foreach($services as $svc)
                        <option value="{{ $svc->code }}" {{ $serviceFilter === $svc->code ? 'selected' : '' }}>{{ $svc->name }}</option>
                    @endforeach
                </select>
                <select name="bintang" class="neu-select" style="width:auto;min-height:40px;" aria-label="Filter rating">
                    <option value="">Semua bintang</option>
                    <option value="5" {{ $starFilter === '5' ? 'selected' : '' }}>5 bintang</option>
                    <option value="4" {{ $starFilter === '4' ? 'selected' : '' }}>4 bintang</option>
                    <option value="low" {{ $starFilter === 'low' ? 'selected' : '' }}>3 bintang ke bawah</option>
                </select>
                <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Terapkan</button>
            </form>
        </div>

        <div class="neu-card mb-4">
            <div class="flex-between">
                <div class="flex-gap">
                    <div class="font-mono text-terracotta" style="font-size:clamp(2rem, 4vw, 2.7rem);font-weight:700;line-height:1;">
                        {{ number_format($avgRating, 1, ',', '.') }}
                    </div>
                    <div>
                        <div class="text-ochre font-mono" style="font-weight:700;">★ {{ number_format($avgRating, 1, ',', '.') }} / 5,0</div>
                        <div class="text-muted" style="font-size:0.84rem;">Berdasarkan {{ $totalReviews }} ulasan terpublikasi</div>
                    </div>
                </div>
                <div class="flex-gap">
                    @foreach($tagStats as $ts)
                        <span class="neu-badge neu-badge-sage">{{ $ts['label'] }} {{ $ts['pct'] }}%</span>
                    @endforeach
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px;">
            @forelse($reviews as $rev)
                <article class="neu-card">
                    <div class="flex-between mb-2">
                        <div class="flex-gap">
                            <strong>{{ $rev->maskedAuthorName() }}</strong>
                            <span class="neu-badge neu-badge-sage">Pesanan terverifikasi</span>
                            @if($rev->order?->items->first())
                                <span class="text-muted" style="font-size:0.84rem;">· {{ $rev->order->items->first()->service_name }}</span>
                            @endif
                        </div>
                        <div class="flex-gap">
                            <span class="text-ochre font-mono" style="font-weight:700;">{{ str_repeat('★', $rev->rating) }}</span>
                            <span class="text-muted" style="font-size:0.8rem;">{{ $rev->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                    </div>
                    <p class="text-secondary" style="margin:0 0 10px;">"{{ $rev->comment }}"</p>
                    @if(!empty($rev->tags))
                        <div class="flex-gap mb-2">
                            @foreach($rev->tags as $tag)
                                <span class="neu-badge neu-badge-ochre" style="font-size:0.74rem;">{{ $tag }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if($rev->admin_reply)
                        <div class="neu-well-sm" style="border-left:3px solid var(--accent-slate);font-size:0.88rem;">
                            <strong>Balasan {{ $rev->outlet?->name ?? 'Outlet' }}:</strong> {{ $rev->admin_reply }}
                        </div>
                    @endif
                </article>
            @empty
                <div class="neu-card">
                    <p class="text-secondary" style="margin:0;">Belum ada ulasan pada filter ini.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-3">{{ $reviews->links() }}</div>
    </div>
</section>
@endsection

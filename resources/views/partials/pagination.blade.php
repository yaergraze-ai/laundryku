@if ($paginator->hasPages())
    <nav class="neu-pagination" role="navigation" aria-label="Navigasi halaman">
        <div class="neu-pagination-info text-muted">
            @if ($paginator->firstItem())
                Menampilkan <strong class="font-mono">{{ $paginator->firstItem() }}</strong>&ndash;<strong class="font-mono">{{ $paginator->lastItem() }}</strong> dari <strong class="font-mono">{{ $paginator->total() }}</strong>
            @endif
        </div>

        <div class="neu-pagination-controls">
            @if ($paginator->onFirstPage())
                <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" disabled>Sebelumnya</button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="neu-btn neu-btn-ghost neu-btn-sm">Sebelumnya</a>
            @endif

            @if (isset($elements) && is_array($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="neu-pagination-dots" aria-disabled="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="neu-btn neu-btn-slate neu-btn-sm font-mono" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="neu-btn neu-btn-ghost neu-btn-sm font-mono">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="neu-btn neu-btn-ghost neu-btn-sm">Berikutnya</a>
            @else
                <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" disabled>Berikutnya</button>
            @endif
        </div>
    </nav>
@endif

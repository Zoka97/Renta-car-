@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Paginacija') }}" class="flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="key h-10 min-w-10 px-3 opacity-40" aria-disabled="true">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="key h-10 min-w-10 px-3" aria-label="{{ __('Prethodna') }}">‹</a>
        @endif
        @if (method_exists($paginator, 'getUrlRange') && isset($elements))
            @foreach ($elements as $element)
                @if (is_string($element))<span class="px-2 text-muted">{{ $element }}</span>@endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="key key-accent h-10 min-w-10 px-3 font-bold">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="key h-10 min-w-10 px-3">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endif
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="key h-10 min-w-10 px-3" aria-label="{{ __('Sledeća') }}">›</a>
        @else
            <span class="key h-10 min-w-10 px-3 opacity-40" aria-disabled="true">›</span>
        @endif
    </nav>
@endif

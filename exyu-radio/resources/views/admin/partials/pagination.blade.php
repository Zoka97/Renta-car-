@if ($paginator->hasPages())
<nav class="flex flex-wrap items-center gap-1 text-xs">
    @if (! $paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" class="a-btn a-btn-ghost a-btn-sm">‹</a>@endif
    @foreach ($elements as $element)
        @if (is_string($element))<span class="px-2 text-muted">…</span>@endif
        @if (is_array($element))@foreach ($element as $page => $url)
            <a href="{{ $url }}" class="a-btn a-btn-sm {{ $page == $paginator->currentPage() ? 'a-btn-primary' : 'a-btn-ghost' }}">{{ $page }}</a>
        @endforeach @endif
    @endforeach
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" class="a-btn a-btn-ghost a-btn-sm">›</a>@endif
</nav>
@endif

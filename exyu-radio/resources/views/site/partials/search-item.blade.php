{{-- 2.9.0: one search result (search page). --}}
<a href="{{ $it['url'] }}" @if (! empty($it['panel'])) data-panel="{{ $it['panel'] }}" @else wire:navigate @endif class="search-hit card flex items-center gap-3 p-3">
    <span class="search-hit-media">
        @if (! empty($it['image']))<img src="{{ $it['image'] }}" alt="" loading="lazy">@else<span aria-hidden="true">{{ \App\Services\SiteSearch::icon($it['type']) }}</span>@endif
    </span>
    <span class="min-w-0 flex-1">
        <span class="block truncate font-semibold text-cream">{{ $it['title'] }}</span>
        @if (! empty($it['sub']))<span class="block truncate text-xs text-muted">{{ $it['sub'] }}</span>@endif
    </span>
</a>

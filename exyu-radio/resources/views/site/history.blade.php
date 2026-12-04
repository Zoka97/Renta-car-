<x-layouts.site>
    <section class="container-x max-w-4xl py-10">
        <p class="section-kicker mb-3">{{ __('Playlist') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Istorija emitovanja') }}</h1>
        @if ($items->isEmpty())
            <x-empty-state class="mt-8" :text="__('Istorija emitovanja biće dostupna kada stream bude povezan.')" />
        @else
            <ol class="card mt-8 divide-y divide-line">
                @foreach ($items as $h)
                    <li class="flex items-center gap-4 p-3">
                        <span class="w-24 shrink-0 font-mono text-xs text-teal">{{ $h->played_at->format('d.m. H:i') }}</span>
                        <div class="h-10 w-10 shrink-0 overflow-hidden rounded-lg bg-surface-2">@if($h->track?->coverUrl())<img src="{{ $h->track->coverUrl() }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-cream">@if ($h->track)<x-song-link :track="$h->track" />@else{{ $h->track_title ?? $h->raw_title }}@endif</p>
                            <p class="truncate text-xs text-muted">@if($h->track?->artist)<a href="{{ $h->track->artist->url() }}" wire:navigate class="hover:text-accent">{{ $h->track->artist->name }}</a>@else{{ $h->artist_name }}@endif</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="mt-8">{{ $items->links() }}</div>
        @endif
    </section>
</x-layouts.site>

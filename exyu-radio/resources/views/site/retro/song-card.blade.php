{{-- $song: SongOfDay, $big: bool --}}
@php $t = $song->track; @endphp
<article class="card {{ $big ? 'grid gap-6 p-6 md:grid-cols-[220px_1fr]' : 'flex gap-4 p-4' }}">
    <div class="{{ $big ? 'aspect-square' : 'h-20 w-20 shrink-0' }} overflow-hidden rounded-2xl border border-line bg-surface-2">
        @if ($t?->coverUrl())<img src="{{ $t->coverUrl() }}" alt="{{ $t->title }}" class="h-full w-full object-cover" loading="lazy">@endif
    </div>
    <div class="min-w-0">
        <p class="text-xs uppercase tracking-widest text-muted">{{ $song->day->translatedFormat('l, j. F Y.') }}</p>
        <h3 class="{{ $big ? 'mt-2 font-display text-[clamp(2rem,5vw,3.5rem)] leading-none' : 'mt-1 text-lg font-semibold' }} text-cream">{{ $t?->title }}</h3>
        <p class="mt-1 text-silver">
            @if ($t?->artist)<a href="{{ $t->artist->url() }}" wire:navigate class="text-accent hover:underline">{{ $t->artist->name }}</a>@endif
            @if ($t?->album) · <a href="{{ $t->album->url() }}" wire:navigate class="hover:text-cream">{{ $t->album->title }}</a>@endif
            @if ($t?->release_year) · {{ $t->release_year }}@endif
        </p>
        @if ($song->t('note'))<p class="mt-3 text-sm leading-6 text-silver">{{ $song->t('note') }}</p>@endif
        @if ($song->is_auto)<p class="mt-3 text-[11px] text-muted">{{ __('Automatski izbor iz muzičke biblioteke.') }}</p>@endif
    </div>
</article>

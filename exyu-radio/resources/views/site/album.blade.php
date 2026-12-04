<x-layouts.site>
    <section class="container-x py-10">
        <div class="grid gap-8 md:grid-cols-[320px_1fr]">
            <figure>
                <div class="flex aspect-square items-center justify-center overflow-hidden rounded-3xl border border-line bg-surface-2 shadow-2xl">@if ($album->cover)<img src="{{ $album->cover->url(isset($album->cover->variants['medium']) ? 'medium' : null) }}" alt="{{ $album->cover->altText() ?: $album->title }}" class="h-full w-full object-cover" data-album-cover>@else<svg class="h-24 w-24 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>@endif</div>
                @if ($album->cover?->credit)<figcaption class="mt-2 text-xs text-muted" data-cover-credit>{{ $album->cover->license === 'cover' ? __('Omot:') : __('Foto:') }} {{ $album->cover->credit }}@if ($album->cover->source_url) · <a href="{{ $album->cover->source_url }}" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('izvor') }}</a>@endif</figcaption>@endif
            </figure>
            <div>
                <p class="section-kicker mb-3">{{ __('Album') }}</p>
                <h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ $album->title }}</h1>
                <p class="mt-2"><a href="{{ $album->artist->url() }}" wire:navigate class="text-lg text-accent hover:underline">{{ $album->artist->name }}</a></p>
                <p class="mt-1 text-sm text-muted">{{ collect([$album->release_year, $album->genre?->t('name'), $album->format, $album->catalog_no])->filter()->implode(' · ') }}
                    @if ($album->recordLabel && module_enabled('encyclopedia')) · <a href="{{ $album->recordLabel->url() }}" wire:navigate class="text-accent hover:underline">{{ $album->recordLabel->name }}</a>@elseif ($album->labelName()) · {{ $album->labelName() }}@endif</p>
                @if ($album->t('description'))<div class="prose-exyu mt-6">{!! nl2br(e($album->t('description'))) !!}</div>@endif
                @if ($album->tracks->isNotEmpty())
                    <ol class="card mt-8 divide-y divide-line">
                        @foreach ($album->tracks as $i => $t)<li class="flex items-center gap-4 p-3 text-sm"><span class="w-6 text-right font-mono text-xs text-muted">{{ $i + 1 }}</span><x-favorite-button :track="$t" /><span class="flex-1 font-semibold text-cream">{{ $t->title }}</span><span class="font-mono text-xs text-muted">{{ $t->durationLabel() }}</span></li>@endforeach
                    </ol>
                @endif
            </div>
        </div>
    </section>
</x-layouts.site>

{{-- 2.7.5 – everything about an album: the album page and the quick panel ($panel = true). --}}
@php
    $panel = $panel ?? false;
    $mins = fn (int $s) => $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
@endphp
<article class="{{ $panel ? 'p-5 sm:p-7' : '' }}" data-album-details="{{ $album->id }}">
    <div class="grid gap-8 {{ $panel ? 'sm:grid-cols-[200px_1fr]' : 'md:grid-cols-[320px_1fr]' }}">
        <figure>
            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-3xl border border-line bg-surface-2 shadow-2xl">@if ($album->cover)<img src="{{ $album->cover->url(isset($album->cover->variants['medium']) ? 'medium' : null) }}" alt="{{ $album->cover->altText() ?: $album->title }}" class="h-full w-full object-cover" data-album-cover>@else<svg class="h-24 w-24 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>@endif</div>
            @if ($album->cover?->credit)<figcaption class="mt-2 text-xs text-muted" data-cover-credit>{{ $album->cover->license === 'cover' ? __('Omot:') : __('Foto:') }} {{ $album->cover->credit }}@if ($album->cover->source_url) · <a href="{{ $album->cover->source_url }}" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('izvor') }}</a>@endif</figcaption>@endif
        </figure>
        <div class="min-w-0">
            <p class="section-kicker mb-3">{{ $album->typeLabel() ?? __('Album') }}</p>
            @if ($panel)<h2 tabindex="-1" class="font-display text-4xl leading-none text-cream outline-none sm:text-5xl">{{ $album->title }}</h2>
            @else<h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ $album->title }}</h1>@endif
            <p class="mt-2"><a href="{{ $album->artist->url() }}" wire:navigate class="text-lg text-accent hover:underline">{{ $album->artist->name }}</a></p>
            <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]" data-album-facts-table>
                @if ($album->release_year)<dt class="text-muted">{{ __('Godina') }}</dt><dd class="text-cream">{{ $album->release_year }}</dd>@endif
                @if ($album->labelName())<dt class="text-muted">{{ __('Izdavač') }}</dt><dd class="text-cream">@if ($album->recordLabel && module_enabled('encyclopedia'))<a href="{{ $album->recordLabel->url() }}" wire:navigate class="hover:text-accent">{{ $album->recordLabel->name }}</a>@else{{ $album->labelName() }}@endif</dd>@endif
                @if ($album->format)<dt class="text-muted">{{ __('Format') }}</dt><dd class="text-cream">{{ $album->format }}</dd>@endif
                @if ($album->catalog_no)<dt class="text-muted">{{ __('Kataloški broj') }}</dt><dd class="font-mono text-cream">{{ $album->catalog_no }}</dd>@endif
                @if ($album->genre)<dt class="text-muted">{{ __('Žanr') }}</dt><dd class="text-cream">{{ $album->genre->t('name') }}</dd>@endif
                @if ($songs->isNotEmpty())<dt class="text-muted">{{ __('Pesama') }}</dt><dd class="text-cream">{{ $songs->count() }}@if ($total) · {{ $mins($total) }}@endif</dd>@endif
            </dl>
            @if ($panel)<a href="{{ $album->url() }}" wire:navigate class="mt-3 inline-block text-sm text-accent hover:underline" data-album-page>{{ __('Sve o albumu') }} →</a>@endif
            @if (! $panel && $album->t('description'))<div class="prose-exyu mt-6">{!! nl2br(e($album->t('description'))) !!}</div>@endif

            @if ($songs->isNotEmpty())
                <ol class="card mt-6 divide-y divide-line" data-album-tracklist>
                    @foreach ($songs as $i => $t)
                        <li class="flex items-center gap-3 p-3 text-sm">
                            <span class="w-6 text-right font-mono text-xs text-muted">{{ $t->pivot?->position ?: $i + 1 }}</span>
                            @unless ($panel)<x-favorite-button :track="$t" />@endunless
                            <span class="min-w-0 flex-1"><x-song-link :track="$t" class="font-semibold text-cream" />
                                @if ($various && $t->artist)<span class="block truncate text-xs text-muted">{{ $t->artist->name }}</span>
                                @elseif ($t->composer || $t->lyricist)<span class="block truncate text-xs text-muted">{{ collect([$t->composer, $t->lyricist !== $t->composer ? $t->lyricist : null])->filter()->implode(' / ') }}</span>@endif</span>
                            <span class="font-mono text-xs text-muted">{{ $t->durationLabel() }}</span>
                        </li>
                    @endforeach
                </ol>
                @if ($album->type === 'compilation' && $album->tracklist->isNotEmpty())<p class="mt-2 text-xs text-muted">{{ __('Prikazane su pesme sa ovog izdanja koje su u našoj arhivi.') }}</p>@endif
            @endif

            @if ($lineup->isNotEmpty())
                <section class="mt-6" data-album-lineup>
                    <h3 class="stat-label mb-2">{{ __('Postava benda na albumu') }}</h3>
                    <p class="text-sm text-silver">@foreach ($lineup as $m)<a href="{{ $m->member->url() }}" wire:navigate class="text-cream hover:text-accent">{{ $m->member->name }}</a>@if ($m->role)<span class="text-muted"> ({{ $m->role }})</span>@endif{{ $loop->last ? '' : ', ' }}@endforeach</p>
                </section>
            @endif

            @if ($facts->isNotEmpty() || $articles->isNotEmpty())
                <section class="mt-6 rounded-2xl border border-accent/30 bg-accent/5 p-4" data-album-trivia>
                    <h3 class="stat-label mb-2 !text-accent">{{ __('Zanimljivosti') }}</h3>
                    <ul class="space-y-2 text-sm">
                        @foreach ($facts as $f)<li class="text-silver" data-fact="{{ $f->kind }}">{{ $f->t('body') }}@if ($f->source_url) <a href="{{ $f->source_url }}" target="_blank" rel="noopener nofollow" class="whitespace-nowrap text-xs text-accent hover:underline">{{ __('izvor') }}: {{ $f->source_title ?: \App\Models\EncyclopediaFact::ORIGINS[$f->origin] ?? $f->origin }}</a>@endif</li>@endforeach
                        @foreach ($articles as $a)<li><a href="{{ $a->url() }}" wire:navigate class="text-cream hover:text-accent">{{ __('Iz magazina') }}: {{ $a->t('title') }} →</a></li>@endforeach
                    </ul>
                </section>
            @endif

            @if ($alsoOn->isNotEmpty())
                <section class="mt-6" data-album-also-on>
                    <h3 class="stat-label mb-2">{{ __('Pesme sa ovog albuma nalaze se i na') }}</h3>
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($alsoOn as $c)<li><x-album-link :album="$c" class="flex items-center gap-3 rounded-xl border border-line p-2 text-sm hover:border-accent"><span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded bg-surface-2">@if ($c->cover)<img src="{{ $c->cover->url(isset($c->cover->variants['thumb']) ? 'thumb' : null) }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</span><span class="min-w-0"><span class="block truncate text-cream">{{ $c->title }}</span><span class="block truncate text-xs text-muted">{{ collect([$c->typeLabel(), $c->release_year, $c->artist_id !== $album->artist_id ? $c->artist?->name : null])->filter()->implode(' · ') }}</span></span></x-album-link></li>@endforeach
                    </ul>
                </section>
            @endif

            @if (! $panel && $more->isNotEmpty())
                <section class="mt-8" data-album-more>
                    <h3 class="stat-label mb-3">{{ __('Još od izvođača :name', ['name' => $album->artist->name]) }}</h3>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        @foreach ($more as $al)<x-album-link :album="$al" class="group"><div class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-line bg-surface-2">@if ($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover" loading="lazy">@endif</div><p class="mt-1 truncate text-xs font-semibold text-cream">{{ $al->title }}</p><p class="text-xs text-muted">{{ $al->release_year }}</p></x-album-link>@endforeach
                    </div>
                </section>
            @endif

            @if ($album->musicbrainz_id)<p class="mt-6 text-xs text-muted">{{ __('Izvori podataka:') }} <a href="https://musicbrainz.org/release-group/{{ $album->musicbrainz_id }}" target="_blank" rel="noopener nofollow" class="text-accent hover:underline">MusicBrainz</a></p>@endif
        </div>
    </div>
</article>

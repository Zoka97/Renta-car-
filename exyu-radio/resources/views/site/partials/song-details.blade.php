{{--
    2.7.5 – everything about a song: used by the song page and by the quick panel ($panel = true).
    Only real data is shown; a section without data is left out.
--}}
@php
    $panel = $panel ?? false;
    $img = $original?->cover ?? $track->cover ?? $track->artist?->image;
    $year = $track->release_year ?? $original?->release_year;
    $credits = collect([
        __('Muzika') => $track->composer, __('Tekst') => $track->lyricist, __('Aranžman') => $track->arranger,
    ])->filter();
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d.m.Y.') : null;
@endphp
<article class="{{ $panel ? 'p-5 sm:p-7' : '' }}" data-song-details="{{ $track->id }}">
    <header class="grid gap-5 sm:grid-cols-[180px_1fr] sm:items-end">
        <div class="flex aspect-square w-40 items-center justify-center overflow-hidden rounded-2xl border border-line bg-surface-2 shadow-xl sm:w-full">
            @if ($img)<img src="{{ $img->url(isset($img->variants['small']) ? 'small' : null) }}" alt="{{ $img->altText() ?: $track->title }}" class="h-full w-full object-cover">
            @else<svg class="h-16 w-16 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>@endif
        </div>
        <div class="min-w-0">
            <p class="section-kicker mb-2">{{ __('Pesma') }}</p>
            <h2 tabindex="-1" class="font-display text-4xl leading-none text-cream outline-none sm:text-5xl">{{ $track->title }}</h2>
            <p class="mt-2 text-lg"><a href="{{ $track->artist->url() }}" wire:navigate class="text-accent hover:underline">{{ $track->artist->name }}</a></p>
            <p class="mt-1 text-sm text-muted">{{ collect([$year, $track->durationLabel(), $track->genre?->t('name')])->filter()->implode(' · ') }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($requestable)<a href="{{ lroute('requests', ['track' => $track->id]) }}" class="btn btn-accent !px-4 !py-2 text-sm" data-request-track="{{ $track->id }}">{{ __('Zatraži pesmu') }}</a>@endif
                <x-favorite-button :track="$track" size="lg" />
                @if ($panel)<a href="{{ $track->url() }}" wire:navigate class="text-sm text-accent hover:underline" data-song-page>{{ __('Sve o pesmi') }} →</a>@endif
            </div>
        </div>
    </header>

    <div class="mt-7 grid gap-6 {{ $panel ? '' : 'lg:grid-cols-[1fr_320px]' }}">
        <div class="space-y-6">
            @if ($credits->isNotEmpty())
                <section data-song-credits>
                    <h3 class="stat-label mb-2">{{ __('Autori') }}</h3>
                    <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                        @foreach ($credits as $role => $name)<dt class="text-muted">{{ $role }}</dt><dd class="text-cream">{{ $name }}</dd>@endforeach
                    </dl>
                </section>
            @endif

            @if ($original)
                <section data-song-album>
                    <h3 class="stat-label mb-2">{{ __('Album') }}</h3>
                    <x-album-link :album="$original" class="flex items-center gap-4 rounded-2xl border border-line p-3 hover:border-accent">
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface-2">@if ($original->cover)<img src="{{ $original->cover->url(isset($original->cover->variants['thumb']) ? 'thumb' : null) }}" alt="" class="h-full w-full object-cover" loading="lazy">@else<svg class="h-8 w-8 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>@endif</span>
                        <span class="min-w-0"><span class="block truncate font-semibold text-cream">{{ $original->title }}</span>
                            <span class="block text-xs text-muted">{{ collect([$original->typeLabel(), $original->release_year, $original->labelName(), $original->format, $original->catalog_no])->filter()->implode(' · ') }}</span></span>
                    </x-album-link>
                </section>
            @endif

            @if ($lineup->isNotEmpty())
                <section data-song-lineup>
                    <h3 class="stat-label mb-2">{{ __('Postava benda u to vreme') }}</h3>
                    <p class="text-sm text-silver">@foreach ($lineup as $m)<a href="{{ $m->member->url() }}" wire:navigate class="text-cream hover:text-accent">{{ $m->member->name }}</a>@if ($m->role)<span class="text-muted"> ({{ $m->role }})</span>@endif{{ $loop->last ? '' : ', ' }}@endforeach</p>
                </section>
            @endif

            @if ($compilations->isNotEmpty())
                <section data-song-compilations>
                    <h3 class="stat-label mb-2">{{ __('Nalazi se i na izdanjima') }} <span class="text-muted">({{ $compilations->count() }})</span></h3>
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($compilations->take(12) as $c)
                            <li><x-album-link :album="$c" class="flex items-center gap-3 rounded-xl border border-line p-2 text-sm hover:border-accent">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded bg-surface-2">@if ($c->cover)<img src="{{ $c->cover->url(isset($c->cover->variants['thumb']) ? 'thumb' : null) }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</span>
                                <span class="min-w-0"><span class="block truncate text-cream">{{ $c->title }}</span><span class="block truncate text-xs text-muted">{{ collect([$c->typeLabel(), $c->release_year, $c->artist && $c->artist_id !== $track->artist_id ? $c->artist->name : null])->filter()->implode(' · ') }}</span></span>
                            </x-album-link></li>
                        @endforeach
                    </ul>
                    @if ($compilations->count() > 12)<p class="mt-1 text-xs text-muted">{{ __('i još :n izdanja', ['n' => $compilations->count() - 12]) }}</p>@endif
                </section>
            @endif

            @if ($performances->isNotEmpty())
                <section data-song-festivals>
                    <h3 class="stat-label mb-2">{{ __('Na festivalima') }}</h3>
                    <ul class="space-y-1 text-sm">
                        @foreach ($performances as $p)<li class="text-silver">{{ $p->edition->festival?->name }} {{ $p->edition->year }}@if ($p->placement) · {{ __(':n. mesto', ['n' => $p->placement]) }}@endif @if ($p->award) · {{ $p->award }}@endif</li>@endforeach
                    </ul>
                </section>
            @endif

            @if ($facts->isNotEmpty() || $articles->isNotEmpty())
                <section data-song-facts class="rounded-2xl border border-accent/30 bg-accent/5 p-4">
                    <h3 class="stat-label mb-2 !text-accent">{{ __('Zanimljivosti') }}</h3>
                    <ul class="space-y-2 text-sm">
                        @foreach ($facts as $f)<li class="text-silver" data-fact="{{ $f->kind }}">{{ $f->t('body') }}@if ($f->source_url) <a href="{{ $f->source_url }}" target="_blank" rel="noopener nofollow" class="whitespace-nowrap text-xs text-accent hover:underline">{{ __('izvor') }}: {{ $f->source_title ?: \App\Models\EncyclopediaFact::ORIGINS[$f->origin] ?? $f->origin }}</a>@endif</li>@endforeach
                        @foreach ($articles as $a)<li><a href="{{ $a->url() }}" wire:navigate class="text-cream hover:text-accent">{{ __('Iz magazina') }}: {{ $a->t('title') }} →</a></li>@endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-line p-4" data-song-radio>
                <h3 class="stat-label mb-2">{{ __('Na ExYu Radiju') }}</h3>
                <ul class="space-y-1 text-sm text-silver">
                    <li>{{ $stats['plays'] ? __('Emitovana :n puta', ['n' => number_format($stats['plays'], 0, ',', '.')]) : __('Još nije emitovana') }}@if ($stats['last_played']) · {{ __('poslednji put :d', ['d' => $fmtDate($stats['last_played'])]) }}@endif</li>
                    @if ($stats['chart_best'])<li>{{ __('Top lista: najbolje :n. mesto (:w puta na listi)', ['n' => $stats['chart_best'], 'w' => $stats['chart_weeks']]) }}</li>@endif
                    @if ($stats['song_of_day'])<li>{{ __('Pesma dana: :d', ['d' => $fmtDate($stats['song_of_day'])]) }}</li>@endif
                    @if ($track->origin === 'musicbrainz')<li class="text-xs text-muted">{{ __('Pesma je u katalogu enciklopedije – radio je trenutno nema u programu.') }}</li>@endif
                </ul>
            </section>
            @if ($track->musicbrainz_id || $track->work_mbid)
                <p class="text-xs text-muted" data-song-sources>{{ __('Izvori podataka:') }}
                    @if ($track->musicbrainz_id)<a href="https://musicbrainz.org/recording/{{ $track->musicbrainz_id }}" target="_blank" rel="noopener nofollow" class="text-accent hover:underline">MusicBrainz</a>@endif
                    @if ($track->work_mbid) · <a href="https://musicbrainz.org/work/{{ $track->work_mbid }}" target="_blank" rel="noopener nofollow" class="text-accent hover:underline">{{ __('kompozicija') }}</a>@endif
                </p>
            @endif
        </aside>
    </div>
</article>

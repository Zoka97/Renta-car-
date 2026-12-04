<x-layouts.site>
    <section class="container-x py-10">
        <div class="grid gap-8 md:grid-cols-[260px_1fr]">
            <figure>
                <div class="flex aspect-square items-center justify-center overflow-hidden rounded-3xl border border-line bg-surface-2">
                    @if ($artist->image)<img src="{{ $artist->image->url(isset($artist->image->variants['medium']) ? 'medium' : null) }}" alt="{{ $artist->image->altText() ?: $artist->name }}" class="h-full w-full object-cover" data-artist-photo>
                    @else<span class="font-display text-7xl text-line" aria-hidden="true">{{ \Illuminate\Support\Str::upper(collect(preg_split('/\s+/u', trim($artist->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) }}</span>@endif
                </div>
                @if ($artist->image?->credit)<figcaption class="mt-2 text-xs text-muted" data-photo-credit>{{ __('Foto:') }} {{ $artist->image->credit }}@if ($artist->image->source_url) · <a href="{{ $artist->image->source_url }}" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('izvor') }}</a>@endif</figcaption>@endif
            </figure>
            <div>
                <p class="section-kicker mb-3">{{ __('Izvođač') }}</p>
                <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ $artist->name }}</h1>
                <p class="mt-2 text-sm text-muted">{{ collect([$artist->city ?: ($artist->relationLoaded('originPlace') ? $artist->originPlace?->name : null), $artist->country])->filter()->implode(', ') }} @if($artist->active_from) · {{ $artist->active_from }}–{{ $artist->active_to ?: __('danas') }}@endif</p>
                @php
                    $born = $artist->birth_date ? $artist->birth_date->format('d.m.Y.') : ($artist->birth_year ? $artist->birth_year.'.' : null);
                    $died = $artist->death_date ? $artist->death_date->format('d.m.Y.') : ($artist->death_year ? $artist->death_year.'.' : null);
                @endphp
                @if ($born || $died || $artist->roleList())
                    <p class="mt-1 text-sm text-muted" data-artist-person>
                        @if ($born){{ __('Rođen/a:') }} {{ $born }}@if ($artist->birth_place), {{ $artist->birth_place }}@endif @endif
                        @if ($died) · {{ __('Preminuo/la:') }} {{ $died }}@endif
                        @if ($artist->roleList()) · {{ collect($artist->roleList())->map(fn ($r) => __(\App\Models\Artist::ROLES[$r]))->implode(', ') }}@endif
                    </p>
                @endif
                @if ($artist->t('bio'))<div class="prose-exyu mt-6">@if (str_contains((string) $artist->t('bio'), '<')){!! app(\App\Services\HtmlSanitizer::class)->clean($artist->t('bio')) !!}@else{!! nl2br(e($artist->t('bio'))) !!}@endif</div>@endif
                @if ($artist->website)<a href="{{ $artist->website }}" target="_blank" rel="noopener nofollow" class="btn btn-ghost mt-6 px-4 py-2 text-xs">{{ __('Zvanični sajt') }} ↗</a>@endif
            </div>
        </div>
        @if (module_enabled('encyclopedia') && ($artist->members->isNotEmpty() || $artist->memberships->isNotEmpty()))
            <div class="mt-14 grid gap-10 lg:grid-cols-2">
                @if ($artist->members->isNotEmpty())
                    <div>
                        <h2 class="mb-4 font-display text-4xl text-cream">{{ __('Članovi') }}</h2>
                        <ul class="card divide-y divide-line">
                            @foreach ($artist->members as $m)
                                <li class="flex flex-wrap items-center gap-x-3 p-3 text-sm"><a href="{{ $m->member->url() }}" wire:navigate class="flex-1 font-semibold text-cream hover:text-accent">{{ $m->member->name }}</a><span class="text-muted">{{ $m->role }}</span><span class="w-24 text-right font-mono text-xs text-muted">{{ $m->years() }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($artist->memberships->isNotEmpty())
                    <div>
                        <h2 class="mb-4 font-display text-4xl text-cream">{{ __('Grupe') }}</h2>
                        <ul class="card divide-y divide-line">
                            @foreach ($artist->memberships as $m)
                                <li class="flex flex-wrap items-center gap-x-3 p-3 text-sm"><a href="{{ $m->band->url() }}" wire:navigate class="flex-1 font-semibold text-cream hover:text-accent">{{ $m->band->name }}</a><span class="text-muted">{{ $m->role }}</span><span class="w-24 text-right font-mono text-xs text-muted">{{ $m->years() }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
        @if ($artist->top_songs)
            <h2 class="mt-14 mb-4 font-display text-4xl text-cream">{{ __('Najpoznatije pesme') }}</h2>
            <ul class="flex flex-wrap gap-2" data-artist-top-songs>@foreach ($artist->top_songs as $song)<li class="chip">{{ $song['title'] ?? '' }}@if (! empty($song['year'])) <span class="text-muted">({{ $song['year'] }})</span>@endif</li>@endforeach</ul>
        @endif
        @if ($artist->t('awards') || $artist->t('trivia'))
            <div class="mt-14 grid gap-10 lg:grid-cols-2">
                @if ($artist->t('awards'))<div><h2 class="mb-4 font-display text-4xl text-cream">{{ __('Nagrade') }}</h2><ul class="card divide-y divide-line text-sm">@foreach (preg_split('/\R/', (string) $artist->t('awards')) as $line)@if (trim($line) !== '')<li class="p-3">{{ $line }}</li>@endif @endforeach</ul></div>@endif
                @if ($artist->t('trivia'))<div><h2 class="mb-4 font-display text-4xl text-cream">{{ __('Zanimljivosti') }}</h2><ul class="card divide-y divide-line text-sm">@foreach (preg_split('/\R/', (string) $artist->t('trivia')) as $line)@if (trim($line) !== '')<li class="p-3">{{ $line }}</li>@endif @endforeach</ul></div>@endif
            </div>
        @endif
        @if ($artist->albums->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Albumi') }}</h2>
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($artist->albums as $al)
                    <x-album-link :album="$al" class="group"><div class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover" loading="lazy">@else<svg class="h-12 w-12 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>@endif</div><p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p><p class="text-xs text-muted">{{ $al->release_year }}</p></x-album-link>
                @endforeach
            </div>
        @endif
        @if (module_enabled('encyclopedia') && $artist->performances->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Na festivalima') }}</h2>
            <ul class="card divide-y divide-line">
                @foreach ($artist->performances->sortBy(fn ($p) => $p->edition?->year) as $p)
                    <li class="flex flex-wrap items-center gap-x-3 p-3 text-sm"><span class="w-12 text-muted">{{ $p->edition?->year }}</span><a href="{{ $p->edition?->festival?->url() }}" wire:navigate class="font-semibold text-cream hover:text-accent">{{ $p->edition?->festival?->name }}</a>@if($p->songTitle())<span class="text-silver">„{{ $p->songTitle() }}“</span>@endif @if($p->placement)<span class="text-xs text-muted">{{ $p->placement }}. {{ __('mesto') }}</span>@endif @if($p->award)<span class="chip text-gold">{{ $p->award }}</span>@endif</li>
                @endforeach
            </ul>
        @endif
        @if (module_enabled('encyclopedia') && $artist->events->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Iz istorije') }}</h2>
            <div class="grid gap-5 md:grid-cols-2">@foreach ($artist->events as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach</div>
        @endif
        @if (module_enabled('retro_features') && $artist->archiveItems->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Iz retro arhive') }}</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($artist->archiveItems as $it)<figure class="card overflow-hidden"><img src="{{ $it->media->url(isset($it->media->variants['small']) ? 'small' : null) }}" alt="{{ $it->t('title') }}" class="aspect-square w-full object-cover" loading="lazy"><figcaption class="truncate p-2 text-xs text-muted">{{ $it->t('title') }}@if($it->year) · {{ $it->year }}@endif</figcaption></figure>@endforeach
            </div>
        @endif
        @if ($artist->relationLoaded('videos') && $artist->videos->where('is_official', true)->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Video') }}</h2>
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($artist->videos->where('is_official', true)->unique('video_id')->take(4) as $v)
                    <figure><iframe src="{{ $v->embedUrl() }}" title="{{ $v->title }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen class="aspect-video w-full rounded-2xl"></iframe><figcaption class="mt-2 text-sm text-muted">{{ $v->title }} · {{ $v->channel }}</figcaption></figure>
                @endforeach
            </div>
        @endif
        @if ($artist->relationLoaded('articles') && $artist->articles->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Priče i članci') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($artist->articles->take(6) as $r)<x-article-card :article="$r" />@endforeach</div>
        @endif
        <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Pesme') }}</h2>
        @if ($artist->tracks->isEmpty())<x-empty-state :text="__('Još nema pesama ovog izvođača u arhivi.')" />@else
        <ul class="card divide-y divide-line">
            @foreach ($artist->tracks->sortBy('title') as $t)
                <li class="flex items-center gap-4 p-3 text-sm"><x-favorite-button :track="$t" /><x-song-link :track="$t" class="flex-1 font-semibold text-cream" /><span class="hidden text-muted sm:inline">@if ($t->album)<x-album-link :album="$t->album" class="hover:text-accent" />@endif</span><span class="w-12 text-right text-muted">{{ $t->release_year }}</span><span class="w-12 text-right font-mono text-xs text-muted">{{ $t->durationLabel() }}</span></li>
            @endforeach
        </ul>@endif
        @if ($artist->relationLoaded('sources') && $artist->sources->isNotEmpty())
            <details class="mt-14 text-sm" data-artist-sources>
                <summary class="cursor-pointer panel-label">{{ __('Izvori podataka (:n)', ['n' => $artist->sources->unique('url')->count()]) }}</summary>
                <ul class="mt-3 space-y-1 text-muted">@foreach ($artist->sources->unique('url') as $src)<li><a href="{{ $src->url }}" target="_blank" rel="noopener nofollow" class="text-accent underline">{{ $src->title ?: $src->domain }}</a> <span class="text-xs">{{ $src->domain }}</span></li>@endforeach</ul>
            </details>
        @endif
    </section>
</x-layouts.site>

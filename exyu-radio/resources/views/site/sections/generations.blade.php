@php
    $decades = array_values(array_filter([1970, 1980, 1990], fn ($d) => (bool) $section->setting('d'.$d, true)));
    $gens = app(\App\Services\HomeData::class)->generations((int) $section->setting('count', 5), $decades);
@endphp
@if ($gens || ! request()->routeIs('*home'))
<section class="generations-section container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('70-e · 80-e · 90-e')" :title="$section->t('title') ?: __('Muzika koja je obeležila generacije')" :link="module_enabled('archive') ? lroute('archive') : null" />
    @if (! $gens)
        <x-empty-state :text="__('Muzička arhiva još nema pesama sa godinom izdanja za ove decenije.')" />
    @else
        <div class="swipe-row grid gap-6 {{ [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3 md:gap-4 lg:gap-6'][min(3, count($gens))] }}">
            @foreach ($gens as $year => $g)
                <article class="gen-card card p-6">
                    <p class="gen-decade font-display text-6xl leading-none text-accent">{{ $g['label'] }}</p>
                    <p class="mt-1 text-xs text-muted">{{ trans_choice('{1} :count pesma u arhivi|[2,4] :count pesme u arhivi|[5,*] :count pesama u arhivi', $g['track_count'], ['count' => $g['track_count']]) }}</p>
                    @if ($g['tracks']->isNotEmpty())
                        <ol class="mt-4 space-y-2">
                            @foreach ($g['tracks'] as $t)
                                <li class="flex items-baseline gap-3 text-sm">
                                    <span class="w-10 shrink-0 font-panel text-[10px] text-muted">{{ $t->release_year }}</span>
                                    <span class="min-w-0"><x-song-link :track="$t" class="text-cream" />
                                        @if ($t->artist)<span class="text-silver"> – @if (module_enabled('archive'))<a href="{{ lroute('artist', ['slug' => $t->artist->slug]) }}" class="hover:text-accent">{{ $t->artist->name }}</a>@else{{ $t->artist->name }}@endif</span>@endif
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if ($section->setting('show_albums', true) && $g['albums']->isNotEmpty())
                        <div class="mt-5 grid grid-cols-4 gap-2">
                            @foreach ($g['albums'] as $a)
                                <a href="{{ module_enabled('archive') ? lroute('album', ['slug' => $a->slug]) : '#' }}" class="gen-album group block" title="{{ $a->title }} ({{ $a->release_year }})">
                                    @if ($a->cover)<img src="{{ $a->cover->url('thumb') ?? $a->cover->url() }}" alt="{{ $a->title }}" class="aspect-square w-full rounded object-cover" loading="lazy">
                                    @else<span class="flex aspect-square w-full items-center justify-center rounded bg-black/40 p-1 text-center text-[9px] leading-tight text-silver">{{ \Illuminate\Support\Str::limit($a->title, 30) }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
@endif

{{-- 2.8.0: one „Liste“ section with tabs. A list without data does not get a tab; with no data at all the section is not shown. --}}
@php
    $data = app(\App\Services\HomeData::class);
    $days = max(1, min(365, (int) $section->setting('days', 30)));
    $n = (int) $section->setting('count', 8);
    $tabs = array_filter([
        'voted' => $section->setting('show_voted', true) && module_enabled('chart') ? [__('Top lista (glasovi)'), $data->mostVoted($days, $n)] : null,
        'played' => $section->setting('show_played', true) ? [__('Najviše emitovano'), $data->mostPlayed($days, $n)] : null,
        'artists' => $section->setting('show_artists', true) ? [__('Izvođači'), $data->popularArtists($days, $n)] : null,
    ], fn ($t) => $t && $t[1]->isNotEmpty());
@endphp
@if ($tabs)
<section class="popular-section container-x py-14" aria-labelledby="ls-{{ $section->id }}" data-lists x-data="{ tab: @js(array_key_first($tabs)) }">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Poslednjih :days dana', ['days' => $days])" :title="$section->t('title') ?: __('Liste')" id="ls-{{ $section->id }}"
        :link="module_enabled('chart') ? lroute('chart') : null" :link-text="__('Glasaj za Top listu')" />
    @if (count($tabs) > 1)
        <div class="mb-5 flex flex-wrap gap-2" role="tablist">
            @foreach ($tabs as $key => [$label])
                <button type="button" role="tab" class="tab-pill" :class="tab === @js($key) && 'is-on'" :aria-selected="(tab === @js($key)).toString()" @click="tab = @js($key)">{{ $label }}</button>
            @endforeach
        </div>
    @endif
    @foreach ($tabs as $key => [$label, $rows])
        <div class="pop-card card min-w-0 p-6" x-show="tab === @js($key)" @if (! $loop->first) x-cloak @endif role="tabpanel">
            <h3 class="pop-title font-display text-3xl text-cream">{{ $label }}</h3>
            <ol class="lists-grid mt-4">
                @foreach ($rows as $i => $r)
                    <li class="pop-row flex items-center gap-3 text-sm">
                        <span class="pop-rank w-7 shrink-0 font-display text-2xl text-accent">{{ $i + 1 }}</span>
                        <span class="min-w-0 flex-1 truncate">
                            @if ($key === 'artists')
                                @if (module_enabled('archive'))<a href="{{ lroute('artist', ['slug' => $r->artist->slug]) }}" class="text-cream hover:text-accent">{{ $r->artist->name }}</a>@else<span class="text-cream">{{ $r->artist->name }}</span>@endif
                            @else
                                <x-song-link :track="$r->track" class="text-cream" /><span class="text-silver"> – {{ $r->track->artist?->name }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 text-xs text-muted">{{ $key === 'voted' ? trans_choice('{1} :c glas|[2,4] :c glasa|[5,*] :c glasova', $r->votes, ['c' => $r->votes]) : trans_choice('{1} :c put|[2,*] :c puta', $r->plays, ['c' => $r->plays]) }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endforeach
</section>
@endif

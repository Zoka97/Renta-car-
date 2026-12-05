{{-- 2.8.0: „Sada | Sledeće“ in one strip, recently played below in two columns (with album covers from the music archive). --}}
<section class="container-x py-14" aria-labelledby="np-{{ $section->id }}" data-np-strip>
    <x-section-header :kicker="$section->t('subtitle')" :title="$section->t('title') ?: __('Emitovanje')" id="np-{{ $section->id }}" :link="lroute('history')" :link-text="__('Kompletna istorija')" />
    @php
        $cur = $section->setting('show_current', true); $nxt = $section->setting('show_next', true); $hist = $section->setting('show_history', true);
        $from = $section->setting('skip_current', true) ? 1 : 0; $count = max(1, min(20, (int) $section->setting('history_count', 6)));
        $fallback = asset('brand/favicon.svg');
    @endphp
    <div x-data class="grid gap-5">
        @if ($cur || $nxt)
        <div class="card grid min-w-0 gap-5 p-6 {{ $cur && $nxt ? 'md:grid-cols-2 md:gap-0' : '' }}">
            @if ($cur)
            <div class="min-w-0 {{ $nxt ? 'md:pr-6' : '' }}">
                <p class="panel-label">{{ __('Sada svira') }}</p>
                <template x-if="$store.radio.np.current">
                    <div class="mt-3 flex items-center gap-4">
                        <div class="np-cover h-20 w-20 shrink-0">
                            <img :src="$store.radio.np.current.cover || @js($fallback)" alt="" :class="!$store.radio.np.current.cover && 'is-fallback'" class="h-full w-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <p class="truncate font-display text-3xl leading-none text-cream"><template x-if="$store.radio.np.current.panel"><a :href="$store.radio.np.current.song_url" :data-panel="$store.radio.np.current.panel" class="hover:text-accent" x-text="$store.radio.np.current.title"></a></template><template x-if="! $store.radio.np.current.panel"><span x-text="$store.radio.np.current.title"></span></template></p>
                            <p class="mt-1 truncate text-accent" x-text="$store.radio.np.current.artist"></p>
                            <p class="mt-1 truncate text-xs text-muted" x-text="[$store.radio.np.current.album, $store.radio.np.current.year].filter(Boolean).join(' · ')"></p>
                        </div>
                    </div>
                </template>
                <template x-if="!$store.radio.np.current"><p class="mt-3 text-sm text-muted" x-text="$store.radio.statusText"></p></template>
            </div>
            @endif
            @if ($nxt)
            <div class="min-w-0 {{ $cur ? 'border-t border-line pt-5 md:border-t-0 md:border-l md:pt-0 md:pl-6' : '' }}">
                <p class="panel-label">{{ __('Sledeće') }}</p>
                <template x-if="$store.radio.np.next">
                    <div class="mt-3 flex items-center gap-4">
                        <div class="np-cover h-14 w-14 shrink-0"><img :src="$store.radio.np.next.cover || @js($fallback)" alt="" :class="!$store.radio.np.next.cover && 'is-fallback'" class="h-full w-full object-cover"></div>
                        <div class="min-w-0"><p class="truncate text-lg font-semibold text-cream" x-text="$store.radio.np.next.title"></p><p class="truncate text-sm text-muted" x-text="$store.radio.np.next.artist"></p></div>
                    </div>
                </template>
                <template x-if="!$store.radio.np.next"><p class="mt-3 text-sm text-muted">{{ __('Sledeća pesma još nije najavljena.') }}</p></template>
            </div>
            @endif
        </div>
        @endif
        @if ($hist)
        <div class="card min-w-0 p-6">
            <p class="panel-label">{{ __('Prethodno emitovano') }}</p>
            <template x-if="!$store.radio.np.history || $store.radio.np.history.length <= {{ $from }}"><p class="mt-4 text-sm text-muted">{{ __('Istorija emitovanja biće dostupna kada stream bude povezan.') }}</p></template>
            <ol class="np-history mt-3 grid md:grid-cols-2 md:gap-x-8">
                <template x-for="(h, i) in ($store.radio.np.history || []).slice({{ $from }}, {{ $from + $count }})" :key="h.played_at + i">
                    <li class="flex items-center gap-4 border-b border-line py-3">
                        <span class="w-12 font-mono text-xs text-teal" x-text="h.time"></span>
                        <div class="np-cover h-10 w-10 shrink-0"><img :src="h.cover || @js($fallback)" alt="" :class="!h.cover && 'is-fallback'" class="h-full w-full object-cover" loading="lazy"></div>
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-cream"><template x-if="h.panel"><a :href="h.song_url" :data-panel="h.panel" class="hover:text-accent" x-text="h.title"></a></template><template x-if="! h.panel"><span x-text="h.title"></span></template></p><p class="truncate text-xs text-muted" x-text="h.artist || ''"></p></div>
                    </li>
                </template>
            </ol>
        </div>
        @endif
    </div>
</section>

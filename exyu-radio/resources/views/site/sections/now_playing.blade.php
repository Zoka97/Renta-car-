<section class="container-x py-14" aria-labelledby="np-{{ $section->id }}">
    <x-section-header :kicker="$section->t('subtitle')" :title="$section->t('title') ?: __('Emitovanje')" id="np-{{ $section->id }}" :link="lroute('history')" :link-text="__('Kompletna istorija')" />
    @php $cur = $section->setting('show_current', true); $nxt = $section->setting('show_next', true); $hist = $section->setting('show_history', true); @endphp
    <div x-data class="grid gap-5 {{ ($cur || $nxt) && $hist ? 'lg:grid-cols-3' : '' }}">
        @if ($cur || $nxt)
        <div class="card min-w-0 p-6 lg:col-span-1">
            @if ($cur)
            <p class="panel-label">{{ __('Trenutno') }}</p>
            <template x-if="$store.radio.np.current">
                <div class="mt-4 flex gap-4">
                    <div class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-surface-2">
                        <template x-if="$store.radio.np.current.cover"><img :src="$store.radio.np.current.cover" alt="" class="h-full w-full object-cover"></template>
                    </div>
                    <div class="min-w-0">
                        <p class="font-display text-3xl leading-none text-cream"><template x-if="$store.radio.np.current.panel"><a :href="$store.radio.np.current.song_url" :data-panel="$store.radio.np.current.panel" class="hover:text-accent" x-text="$store.radio.np.current.title"></a></template><template x-if="! $store.radio.np.current.panel"><span x-text="$store.radio.np.current.title"></span></template></p>
                        <p class="mt-1 text-accent" x-text="$store.radio.np.current.artist"></p>
                        <p class="mt-1 text-xs text-muted" x-text="[$store.radio.np.current.album, $store.radio.np.current.year].filter(Boolean).join(' · ')"></p>
                    </div>
                </div>
            </template>
            <template x-if="!$store.radio.np.current"><p class="mt-4 text-sm text-muted" x-text="$store.radio.statusText"></p></template>
            @endif
            @if ($nxt)
            <div class="{{ $cur ? 'mt-6 border-t border-line pt-4' : '' }}">
                <p class="panel-label">{{ __('Sledeće') }}</p>
                <template x-if="$store.radio.np.next"><p class="mt-2 text-cream"><span x-text="$store.radio.np.next.title"></span> <span class="text-muted">— <span x-text="$store.radio.np.next.artist"></span></span></p></template>
                <template x-if="!$store.radio.np.next"><p class="mt-2 text-sm text-muted">{{ __('Sledeća pesma još nije najavljena.') }}</p></template>
            </div>
            @endif
        </div>
        @endif
        @if ($hist)
        <div class="card min-w-0 p-6 {{ $cur || $nxt ? 'lg:col-span-2' : '' }}">
            <p class="panel-label">{{ __('Prethodno emitovano') }}</p>
            <template x-if="!$store.radio.np.history || !$store.radio.np.history.length"><p class="mt-4 text-sm text-muted">{{ __('Istorija emitovanja biće dostupna kada stream bude povezan.') }}</p></template>
            <ol class="mt-3 divide-y divide-line">
                <template x-for="(h, i) in ($store.radio.np.history || []).slice({{ $section->setting('skip_current', true) ? 1 : 0 }}, {{ (int) setting('stream.history_size', 8) + 1 }})" :key="h.played_at + i">
                    <li class="flex items-center gap-4 py-3">
                        <span class="w-12 font-mono text-xs text-teal" x-text="h.time"></span>
                        <div class="h-10 w-10 shrink-0 overflow-hidden rounded-lg bg-surface-2"><template x-if="h.cover"><img :src="h.cover" alt="" class="h-full w-full object-cover" loading="lazy"></template></div>
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-cream"><template x-if="h.panel"><a :href="h.song_url" :data-panel="h.panel" class="hover:text-accent" x-text="h.title"></a></template><template x-if="! h.panel"><span x-text="h.title"></span></template></p><p class="truncate text-xs text-muted" x-text="h.artist || ''"></p></div>
                    </li>
                </template>
            </ol>
        </div>
        @endif
    </div>
</section>

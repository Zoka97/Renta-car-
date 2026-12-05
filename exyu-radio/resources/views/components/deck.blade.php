{{-- Main retro cassette-deck player. All data comes from the radio store (real stream metadata only). --}}
@props(['title' => null, 'show' => []])
@php $on = fn ($k) => (bool) ($show[$k] ?? true); $style = $show['style'] ?? theme_setting('player_style', 'cassette'); @endphp
<div x-data class="deck" :class="$store.radio.playing && 'is-playing'">
    <div class="relative z-10 mb-3 flex items-center justify-between px-1">
        <div class="flex items-center gap-3"><span class="screw"></span><span class="font-panel text-[10px] tracking-[.32em] text-[#3a3a3a]">{{ setting('site.name', 'EXYU RADIO') }} · STEREO CASSETTE DECK</span></div>
        <div class="flex items-center gap-3">
            <span class="hidden font-panel text-[9px] tracking-[.25em] text-[#555] sm:inline">DOLBY NR · AUTO REVERSE</span><span class="screw"></span>
        </div>
    </div>

    <div class="deck-inner relative z-10 grid gap-5 p-4 sm:p-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1.25fr)]">
        {{-- Cassette compartment --}}
        <div class="flex min-w-0 flex-col gap-4">
            <div class="rounded-2xl bg-black/50 p-3 shadow-[inset_0_2px_10px_rgba(0,0,0,.9)]">
                @if ($style === 'vinyl')
                <div class="turntable">
                    <div class="turntable-platter"><div class="vinyl-disc"><div class="vinyl-label"><span x-text="$store.radio.np.current ? ($store.radio.np.current.artist || $store.radio.np.current.title) : '{{ setting('site.name', 'EXYU RADIO') }}'">{{ setting('site.name', 'EXYU RADIO') }}</span></div></div></div>
                    <div class="tonearm"><div class="tonearm-head"></div></div>
                    <span class="turntable-badge">33⅓ RPM</span>
                </div>
                @else
                <div class="cassette">
                    <div class="cassette-label">
                        <div class="stripe1"></div><div class="stripe2"></div>
                        <p class="absolute left-[5%] right-[22%] top-[1%] truncate font-display text-base leading-tight text-black/80 sm:text-xl"
                           x-text="$store.radio.np.current ? ($store.radio.np.current.artist || $store.radio.np.current.title) : '{{ setting('site.name', 'EXYU RADIO') }}'">{{ setting('site.name', 'EXYU RADIO') }}</p>
                        <p class="absolute right-[5%] top-[3%] font-panel text-[7px] tracking-[.2em] text-black/60 sm:text-[9px]">C-90</p>
                        <p class="absolute left-[5%] top-[33%] font-panel text-[6px] tracking-[.25em] text-black/50 sm:text-[8px]">SIDE A</p>
                    </div>
                    <div class="cassette-window">
                        <div class="reel" style="left: 4%"><div class="reel-tape" :style="$store.radio.playing ? 'inset:-26%' : 'inset:-14%'"></div><div class="reel-hub"></div></div>
                        <div class="reel" style="right: 4%"><div class="reel-tape" :style="$store.radio.playing ? 'inset:-10%' : 'inset:-20%'"></div><div class="reel-hub"></div></div>
                    </div>
                    <div class="cassette-bottom"></div>
                </div>
            @endif
            </div>

            {{-- Transport keys --}}
            <div class="grid grid-cols-[auto_auto_1fr] items-center gap-3">
                <button type="button" @click="$store.radio.toggle()" :disabled="!$store.radio.configured" class="key key-accent h-14 w-20 rounded-xl disabled:opacity-40"
                        :aria-pressed="$store.radio.wantPlay" :aria-label="$store.radio.wantPlay ? '{{ __('Pauza') }}' : '{{ __('Pusti') }}'">
                    <span class="flex flex-col items-center gap-1">
                        <svg x-show="!$store.radio.wantPlay" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
                        <svg x-cloak x-show="$store.radio.wantPlay" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                        <span class="font-panel text-[8px] tracking-[.2em]" x-text="$store.radio.wantPlay ? 'PAUSE' : 'PLAY'">PLAY</span>
                    </span>
                </button>
                <button type="button" @click="$store.radio.toggleMute()" class="key h-14 w-16 rounded-xl" :aria-pressed="$store.radio.muted" aria-label="{{ __('Isključi zvuk') }}">
                    <span class="flex flex-col items-center gap-1">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path x-show="!$store.radio.muted" d="M15.5 8.5a5 5 0 0 1 0 7"/><path x-show="$store.radio.muted" d="m22 9-6 6M16 9l6 6"/></svg>
                        <span class="font-panel text-[8px] tracking-[.2em]">MUTE</span>
                    </span>
                </button>
                <div class="flex items-center gap-3 rounded-xl bg-black/40 px-4 py-3">
                    <span class="font-panel text-[8px] tracking-[.2em] text-muted">VOL</span>
                    <input type="range" min="0" max="1" step="0.01" :value="$store.radio.volume" @input="$store.radio.setVolume($event.target.value)" :style="`--val:${$store.radio.volume * 100}%`" class="range-retro w-full" aria-label="{{ __('Jačina zvuka') }}">
                </div>
            </div>
        </div>

        {{-- Display + meters --}}
        <div class="flex min-w-0 flex-col gap-4">
            <div class="lcd p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3 font-panel text-[9px] tracking-[.25em]">
                    @if ($on('live'))<span class="flex items-center gap-2" :class="$store.radio.onAir ? 'lcd-amber' : 'opacity-50'">
                        <span class="led" :class="$store.radio.onAir && 'led-on'"></span>
                        <span x-text="$store.radio.onAir ? 'LIVE · ON AIR' : 'OFF AIR'">OFF AIR</span>
                    </span>@else<span></span>@endif
                    <span class="opacity-70" x-text="$store.radio.quality || ($store.radio.configured ? 'STREAM' : 'NO STREAM')">NO STREAM</span>
                </div>

                <div class="mt-4 flex gap-4">
                    @if ($on('cover'))<div class="deck-cover relative h-24 w-24 shrink-0 overflow-hidden rounded-lg border border-teal/20 bg-black sm:h-28 sm:w-28">
                        <template x-if="$store.radio.np.current && $store.radio.np.current.cover"><img :src="$store.radio.np.current.cover" :alt="$store.radio.np.current.title" class="h-full w-full object-cover"></template>
                        <template x-if="!($store.radio.np.current && $store.radio.np.current.cover)">
                            <div class="flex h-full w-full items-center justify-center"><img src="{{ asset('brand/favicon.svg') }}" alt="" class="h-12 w-12 opacity-40"></div>
                        </template>
                    </div>@endif
                    <div class="min-w-0 flex-1">
                        <p class="font-panel text-[9px] tracking-[.25em] opacity-60">{{ __('Trenutno svira') }}</p>
                        <template x-if="$store.radio.np.current">
                            <div>
                                <p class="mt-1 truncate font-display text-3xl leading-none sm:text-4xl" x-text="$store.radio.np.current.title"></p>
                                @if ($on('artist'))<p class="mt-1 truncate text-base lcd-amber" x-text="$store.radio.np.current.artist || ''"></p>@endif
                                <p class="mt-1 truncate text-xs opacity-60" x-show="$store.radio.np.current.album || $store.radio.np.current.year"
                                   x-text="[$store.radio.np.current.album, $store.radio.np.current.year].filter(Boolean).join(' · ')"></p>
                            </div>
                        </template>
                        <template x-if="!$store.radio.np.current">
                            <div>
                                <p class="mt-1 font-display text-3xl leading-none opacity-80">—</p>
                                <p class="mt-2 text-sm leading-5 opacity-70" x-text="$store.radio.statusText"></p>
                            </div>
                        </template>
                    </div>
                </div>

                @if ($on('next'))<div class="mt-4 flex items-center gap-3 border-t border-teal/15 pt-3 text-sm">
                    <span class="font-panel text-[9px] tracking-[.25em] opacity-60">{{ __('Sledeće') }}</span>
                    <template x-if="$store.radio.np.next"><p class="truncate"><span x-text="$store.radio.np.next.title"></span> <span class="opacity-60">— <span x-text="$store.radio.np.next.artist || ''"></span></span></p></template>
                    <template x-if="!$store.radio.np.next"><p class="truncate opacity-50">{{ __('Nije najavljeno') }}</p></template>
                </div>@endif
            </div>

            @if ($on('vu') || $on('eq'))<div class="deck-meters grid grid-cols-[1fr_1fr] gap-3 {{ $on('vu') && $on('eq') ? 'sm:grid-cols-[1fr_1fr_1.4fr]' : '' }}">
                @if ($on('vu'))
                @foreach (['L', 'R'] as $ch)
                    <div class="vu h-24" x-data="vuMeter" aria-hidden="true">
                        <svg viewBox="0 0 100 60" class="absolute inset-0 h-full w-full"><path d="M12 48 A42 42 0 0 1 88 48" fill="none" stroke="#3a2f20" stroke-width="1"/><path d="M70 22 A42 42 0 0 1 88 48" fill="none" stroke="#b3261e" stroke-width="3"/>
                            @foreach ([-40,-25,-12,0,12,25,40] as $a)<line x1="50" y1="54" x2="{{ 50 + 44 * sin(deg2rad($a)) }}" y2="{{ 54 - 44 * cos(deg2rad($a)) }}" stroke="#3a2f20" stroke-width=".6" stroke-dasharray="0 38 6 100"/>@endforeach
                            <text x="50" y="40" text-anchor="middle" font-size="7" font-family="Michroma, sans-serif" fill="#3a2f20">VU</text><text x="8" y="56" font-size="5" fill="#3a2f20">{{ $ch }}</text></svg>
                        <div class="vu-needle" :style="`transform: rotate(${angle + {{ $ch === 'L' ? 0 : 3 }}}deg)`"></div><div class="vu-pivot"></div>
                    </div>
                @endforeach
                @endif
                @if ($on('eq'))<div class="col-span-2 flex h-24 items-end gap-[3px] rounded-xl bg-black/70 p-3 shadow-[inset_0_2px_8px_rgba(0,0,0,.9)] sm:col-span-1" x-data="equalizer(20)" aria-hidden="true">
                    <template x-for="(h, i) in heights" :key="i"><div class="eq-bar" :style="`height:${h}%`"></div></template>
                </div>@endif
            </div>@endif
        </div>
    </div>
</div>

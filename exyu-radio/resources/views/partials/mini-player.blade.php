{{-- Persistent mini player: survives page navigation (Livewire wire:navigate + @persist). --}}
<div x-data class="fixed inset-x-0 bottom-0 z-50 border-t border-black/60 bg-(--c-bar)/95 backdrop-blur-md" style="padding-bottom: env(safe-area-inset-bottom)" role="region" aria-label="{{ __('Radio player') }}">
    <div class="h-[3px] w-full bg-gradient-to-r from-accent via-accent to-teal"></div>
    <div class="container-x flex h-[68px] items-center gap-3 sm:gap-4">
        <button type="button" @click="$store.radio.toggle()" :disabled="!$store.radio.configured"
                class="key key-accent h-12 w-12 shrink-0 rounded-full disabled:opacity-40"
                :aria-label="$store.radio.wantPlay ? '{{ __('Pauza') }}' : '{{ __('Pusti') }}'" :aria-pressed="$store.radio.wantPlay">
            <svg x-show="!$store.radio.wantPlay" class="ml-0.5 h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
            <svg x-cloak x-show="$store.radio.wantPlay && !$store.radio.loading" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
            <svg x-cloak x-show="$store.radio.loading" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/></svg>
        </button>

        <div class="relative hidden h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-surface-2 sm:block">
            <template x-if="$store.radio.np.current && $store.radio.np.current.cover"><img :src="$store.radio.np.current.cover" alt="" class="h-full w-full object-cover"></template>
            <template x-if="!($store.radio.np.current && $store.radio.np.current.cover)"><img src="{{ asset('brand/favicon.svg') }}" alt="" class="h-full w-full p-2 opacity-80"></template>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <span class="flex items-center gap-1.5 rounded bg-black/60 px-1.5 py-0.5 font-panel text-[9px] tracking-[.2em]" :class="$store.radio.onAir ? 'text-(--c-onair)' : 'text-muted'">
                    <span class="led" :class="$store.radio.onAir && 'led-on'"></span>
                    <span x-text="$store.radio.onAir ? 'LIVE' : 'OFF AIR'">OFF AIR</span>
                </span>
                <span class="hidden truncate text-[11px] text-muted sm:inline" x-text="$store.radio.quality || ''"></span>
            </div>
            <template x-if="$store.radio.np.current">
                <p class="truncate text-sm"><span class="font-semibold text-cream" x-text="$store.radio.np.current.title"></span><span class="text-muted"> — </span><span class="text-silver" x-text="$store.radio.np.current.artist || ''"></span></p>
            </template>
            <template x-if="!$store.radio.np.current">
                <p class="truncate text-sm text-silver" x-text="$store.radio.statusText"></p>
            </template>
        </div>

        <div class="hidden items-end gap-[3px] md:flex h-8 w-24" x-data="equalizer(14)" aria-hidden="true">
            <template x-for="(h, i) in heights" :key="i"><div class="eq-bar" :style="`height:${h}%`"></div></template>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="$store.radio.toggleMute()" class="key h-10 w-10" :aria-label="$store.radio.muted ? '{{ __('Uključi zvuk') }}' : '{{ __('Isključi zvuk') }}'" :aria-pressed="$store.radio.muted">
                <svg x-show="!$store.radio.muted" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                <svg x-cloak x-show="$store.radio.muted" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="m22 9-6 6M16 9l6 6"/></svg>
            </button>
            <input type="range" min="0" max="1" step="0.01" :value="$store.radio.volume" @input="$store.radio.setVolume($event.target.value)"
                   :style="`--val:${$store.radio.volume * 100}%`" class="range-retro hidden w-24 sm:block" aria-label="{{ __('Jačina zvuka') }}">
        </div>
    </div>
</div>

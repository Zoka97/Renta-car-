{{-- Hero: big logo, "Listen live", current + next track. Live data only from the stream store – never invented.
     2.8.0: with „show_deck“ the cassette deck stands next to the title (one block instead of hero + player). --}}
@php
    $on = fn ($k) => (bool) $section->setting($k, true);
    $deck = (bool) $section->setting('show_deck', false);
    $heroLogo = theme_setting('hero_logo') ? media_url((int) theme_setting('hero_logo')) : null;
    $siteName = setting('site.name', 'EXYU RADIO');
@endphp
<section class="hero-section relative overflow-hidden {{ $deck ? 'hero-with-deck' : '' }}" x-data>
    <div class="container-x relative z-10 grid items-center {{ $deck ? 'gap-7 py-8 md:grid-cols-[minmax(0,.66fr)_minmax(0,1.34fr)] md:gap-5 xl:grid-cols-[.8fr_1.3fr] md:py-10 lg:grid-cols-[.78fr_1.35fr] lg:gap-10 lg:py-12' : 'gap-10 py-14 lg:grid-cols-[1.2fr_1fr] lg:py-20' }}">
        <div>
            @if ($on('show_logo'))
                @if ($heroLogo)
                    <img src="{{ $heroLogo }}" alt="{{ $siteName }}" class="hero-logo-img mb-6 h-auto max-h-48 w-auto">
                @else
                    <h1 class="hero-logo font-neon leading-none text-cream {{ $deck ? 'text-6xl sm:text-7xl md:text-5xl lg:text-7xl xl:text-8xl' : 'text-6xl sm:text-8xl' }}">{{ $siteName }}</h1>
                @endif
            @endif
            @if ($section->t('title'))<p class="hero-title mt-4 font-display text-cream {{ $deck ? 'text-3xl sm:text-4xl' : 'text-4xl sm:text-5xl' }}">{{ $section->t('title') }}</p>@endif
            @if ($on('show_slogan'))<p class="hero-slogan mt-4 max-w-xl text-lg text-silver">{{ $section->t('subtitle') ?: tsetting('site.tagline') }}</p>@endif

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <button type="button" class="btn btn-accent hero-listen !px-8 !py-4 !text-lg" @click="$store.radio.toggle()" :disabled="!$store.radio.configured"
                        :aria-pressed="$store.radio.wantPlay">
                    <svg x-show="!$store.radio.wantPlay" class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
                    <svg x-cloak x-show="$store.radio.wantPlay" class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                    <span x-text="$store.radio.wantPlay ? '{{ __('Pauza') }}' : '{{ __('Slušaj uživo') }}'">{{ __('Slušaj uživo') }}</span>
                </button>
                @if ($on('show_live'))<span class="chip" x-show="$store.radio.configured && $store.radio.onAir" x-cloak><span class="led led-on"></span> LIVE · ON AIR</span>@endif
                <span class="chip text-muted" x-show="$store.radio.configured && !$store.radio.onAir" x-cloak>{{ __('Stream trenutno nije dostupan') }}</span>
                <span class="chip text-muted" x-show="!$store.radio.configured">{{ __('Stream još nije povezan') }}</span>
                @if ($on('show_listeners'))
                    {{-- Only when the stream server reports the number. --}}
                    <span class="chip" x-show="$store.radio.np.listeners > 0" x-cloak data-listeners><span class="led led-on"></span> <span x-text="$store.radio.np.listeners"></span> {{ __('slušalaca sada') }}</span>
                @endif
            </div>
            @if ($deck)
                <div class="mt-5 flex flex-wrap items-center gap-2" data-hero-actions>
                    @if ($on('show_like') && module_enabled('chart'))<template x-if="$store.radio.np.current"><x-song-like /></template>@endif
                    @if ($on('show_share'))<x-song-share />@endif
                </div>
            @endif
        </div>

        @if ($deck)
            <div class="hero-deck min-w-0"><x-deck :show="['live' => true, 'cover' => true, 'artist' => true, 'next' => $on('show_next'), 'vu' => true, 'eq' => true]" /></div>
        @else

        <div class="hero-np card p-6">
            @if ($on('show_current'))
                <p class="panel-label">{{ __('Trenutno svira') }}</p>
                <template x-if="$store.radio.np.current">
                    <div class="mt-2">
                        <p class="hero-np-title font-display text-4xl leading-none text-cream" x-text="$store.radio.np.current.title"></p>
                        <p class="hero-np-artist mt-2 text-xl text-accent" x-text="$store.radio.np.current.artist || ''"></p>
                    </div>
                </template>
                <p x-show="!$store.radio.np.current" class="mt-2 text-sm text-muted">{{ __('Podaci o pesmi biće prikazani kada ih streaming server pošalje.') }}</p>
            @endif
            @if ($on('show_next'))
                <template x-if="$store.radio.np.next && ($store.radio.np.next.title || $store.radio.np.next.artist)">
                    <div class="mt-6 border-t border-line pt-4">
                        <p class="panel-label">{{ __('Sledeće') }}</p>
                        <p class="mt-1 text-lg text-cream"><span x-text="$store.radio.np.next.artist || ''"></span><span x-show="$store.radio.np.next.artist"> – </span><span x-text="$store.radio.np.next.title || ''"></span></p>
                    </div>
                </template>
            @endif
            <div class="mt-4 flex flex-wrap items-center gap-2">
                @if ($on('show_like') && module_enabled('chart'))<template x-if="$store.radio.np.current"><x-song-like /></template>@endif
                @if ($on('show_share'))<x-song-share />@endif
            </div>
        </div>
        @endif
    </div>
</section>

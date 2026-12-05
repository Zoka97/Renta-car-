@php
    $footer = menu_tree('footer');
    $legal = menu_tree('footer_legal');
    $socials = array_filter(['facebook' => setting('social.facebook'), 'instagram' => setting('social.instagram'), 'youtube' => setting('social.youtube'), 'tiktok' => setting('social.tiktok'), 'x' => setting('social.x'), 'viber' => setting('social.viber')]);
    $anim = (bool) setting('footer.animations', true);
    // Not saved yet (sites updated from an older version) → the default signature; saved empty → no signature.
    $sig = setting('footer.signature') === null ? (config('exyu_settings.legal.fields')['footer.signature']['default'][app()->getLocale()] ?? null) : tsetting('footer.signature');
    $sigHtml = $sig ? str_replace('❤', '<span class="footer-heart" aria-label="'.e(__('ljubav')).'">❤</span>', e($sig)) : null;
    $showNewsletter = setting('footer.newsletter', true) && module_enabled('newsletter');
@endphp
<x-ad-slot placement="footer" class="container-x mb-10" />
<x-ad-slot placement="mobile" class="container-x mb-6 sm:hidden" device="mobile" />
@if ($showNewsletter)@include('partials.newsletter-band')@endif
<footer class="site-footer relative z-10 border-t border-line bg-(--c-footer) {{ $anim ? 'footer-anim' : 'footer-static' }}" x-data="siteFooter" data-site-footer>
    <div class="footer-eq" aria-hidden="true">@for ($i = 0; $i < 48; $i++)<span style="--i: {{ $i }}"></span>@endfor</div>
    <div class="h-[2px] bg-teal"></div>

    {{-- 2.7.13: one layout for computers and tablets – logo and the three link groups in one row, then one thin strip with „Radio“, social networks and the app buttons. Phone: stacked with accordions. --}}
    <div class="container-x grid gap-y-0 pt-9 pb-6 md:grid-cols-12 md:gap-x-5 lg:gap-x-6 xl:gap-x-8" data-footer-grid>
        <div class="footer-reveal max-md:mb-5 md:col-span-4" style="--d: 0">
            <img src="{{ brand_asset('brand.logo_horizontal', 'brand/logo-horizontal-dark.svg') }}" alt="{{ setting('site.name', 'EXYU RADIO') }}" class="footer-logo h-10 w-auto shrink-0" :class="$store.radio.onAir && 'is-live'" loading="lazy" width="220" height="64">
            <div>
                <p class="mt-3 font-panel text-[11px] tracking-[.25em] text-accent uppercase md:max-lg:tracking-[.14em]">{{ tsetting('site.tagline') }}</p>
                <p class="mt-2 max-w-md text-sm leading-6 text-muted line-clamp-3">{{ tsetting('site.about_short') }}</p>
            </div>
        </div>

        <div class="footer-reveal footer-col md:col-span-2" style="--d: 1" x-data="{ o: false }">
            <h2 class="panel-label md:mb-3"><button type="button" class="footer-acc" @click="o = !o" :aria-expanded="o.toString()">{{ __('Radio') }}<span class="footer-chev md:hidden" :class="o && 'rotate-180'" aria-hidden="true">⌄</span></button></h2>
            <ul class="space-y-1.5 text-sm" :class="o ? 'max-md:pt-3' : 'max-md:hidden'">
                @foreach ($footer as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="footer-link">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="footer-reveal footer-col md:col-span-4" style="--d: 2" x-data="{ o: false }">
            <h2 class="panel-label md:mb-3"><button type="button" class="footer-acc" @click="o = !o" :aria-expanded="o.toString()">{{ __('Informacije') }}<span class="footer-chev md:hidden" :class="o && 'rotate-180'" aria-hidden="true">⌄</span></button></h2>
            <ul class="footer-cols text-sm" :class="o ? 'max-md:pt-3' : 'max-md:hidden'" data-footer-legal>
                @foreach ($legal as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="footer-link">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="footer-reveal footer-col md:col-span-2" style="--d: 3" x-data="{ o: false }">
            <h2 class="panel-label md:mb-3"><button type="button" class="footer-acc" @click="o = !o" :aria-expanded="o.toString()">{{ __('Kontakt') }}<span class="footer-chev md:hidden" :class="o && 'rotate-180'" aria-hidden="true">⌄</span></button></h2>
            <ul class="space-y-1.5 text-sm text-silver break-words" :class="o ? 'max-md:pt-3' : 'max-md:hidden'">
                @if (setting('contact.email'))<li><a href="mailto:{{ setting('contact.email') }}" class="footer-link">{{ setting('contact.email') }}</a></li>@endif
                @if (setting('contact.phone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact.phone')) }}" class="footer-link">{{ setting('contact.phone') }}</a></li>@endif
                @if (tsetting('contact.address'))<li>{{ tsetting('contact.address') }}</li>@endif
                @if (setting('contact.ads_email'))<li>{{ __('Oglašavanje') }}: <a href="mailto:{{ setting('contact.ads_email') }}" class="footer-link">{{ setting('contact.ads_email') }}</a></li>@endif
                <li><a href="{{ lroute('contact') }}" wire:navigate class="text-accent hover:underline">{{ __('Pišite nam') }} →</a></li>
            </ul>
        </div>
    </div>

    <div class="container-x">
        <div class="footer-strip footer-reveal flex flex-col gap-4 border-t border-line py-5 md:flex-row md:items-center md:justify-between md:gap-6" style="--d: 4" data-footer-strip>
            <div class="flex flex-wrap items-center gap-3">
                    @if (setting('footer.live_badge', true))
                        <button type="button" x-cloak x-show="$store.radio.configured" @click="$store.radio.toggle()" class="footer-live max-w-xs md:max-w-60 lg:max-w-xs" data-footer-live
                            :aria-label="$store.radio.playing ? @js(__('Zaustavi radio')) : @js(__('Pusti radio'))">
                            <span class="footer-live-dot" :class="$store.radio.onAir && 'is-on'" aria-hidden="true"></span>
                            <span class="footer-live-label" x-text="$store.radio.np && $store.radio.np.live ? @js(__('Uživo')) : @js(__('Radio'))"></span>
                            <span class="footer-live-song" x-text="$store.radio.np && $store.radio.np.current ? [$store.radio.np.current.artist, $store.radio.np.current.title].filter(Boolean).join(' – ') : @js(tsetting('site.tagline'))"></span>
                            <span class="footer-live-icon" aria-hidden="true" x-text="$store.radio.playing ? '❚❚' : '▶'"></span>
                        </button>
                    @endif

                    @if ($socials)
                        <div class="flex flex-wrap gap-2">
                            @foreach ($socials as $net => $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener me" class="key footer-social h-10 w-10" aria-label="{{ ucfirst($net) }}"><x-social-icon :name="$net" class="h-4 w-4" /></a>
                            @endforeach
                        </div>
                    @endif

            </div>
                @if (setting('footer.pwa_install', true) && module_enabled('pwa'))
                    {{-- The site installs as an app (PWA): Android/Chrome opens the system install dialog, iPhone/iPad shows the Safari steps. Hidden when already opened as an app. --}}
                    <div x-cloak x-show="!standalone" class="md:shrink-0" data-footer-install>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="panel-label mr-1 w-full sm:w-auto max-[900px]:md:hidden">{{ __('Instaliraj aplikaciju') }}</span>
                            <button type="button" class="app-badge" @click="installAndroid()" :aria-expanded="(hint === 'android').toString()" data-install-android>
                                <svg viewBox="0 0 24 24" class="app-badge-icon" fill="currentColor" aria-hidden="true"><path d="M7.2 3.1a.5.5 0 0 1 .7.1l1.3 1.9A7.4 7.4 0 0 1 12 4.6c1 0 1.9.2 2.8.5l1.3-1.9a.5.5 0 1 1 .8.6l-1.2 1.8A6.6 6.6 0 0 1 19 11H5a6.6 6.6 0 0 1 3.3-5.4L7.1 3.8a.5.5 0 0 1 .1-.7ZM9 8.2a.9.9 0 1 0 0 1.8.9.9 0 0 0 0-1.8Zm6 0a.9.9 0 1 0 0 1.8.9.9 0 0 0 0-1.8ZM5 12h14v6.5a1.5 1.5 0 0 1-1.5 1.5H16v2.3a1.2 1.2 0 0 1-2.4 0V20h-3.2v2.3a1.2 1.2 0 0 1-2.4 0V20H6.5A1.5 1.5 0 0 1 5 18.5V12Zm-2.8.2a1.2 1.2 0 0 1 2.4 0v5.1a1.2 1.2 0 0 1-2.4 0v-5.1Zm17.2 0a1.2 1.2 0 0 1 2.4 0v5.1a1.2 1.2 0 0 1-2.4 0v-5.1Z"/></svg>
                                <span class="app-badge-text"><small>{{ __('Aplikacija za') }}</small><b>Android</b></span>
                            </button>
                            <button type="button" class="app-badge" @click="installApple()" :aria-expanded="(hint === 'ios').toString()" data-install-ios>
                                <svg viewBox="0 0 24 24" class="app-badge-icon" fill="currentColor" aria-hidden="true"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                                <span class="app-badge-text"><small>{{ __('Aplikacija za') }}</small><b>iPhone · iPad</b></span>
                            </button>
                        </div>
                        <p x-show="hint === 'android'" x-transition.opacity class="footer-install-hint" role="status">{{ __('U Chrome-u otvorite meni ⋮ i izaberite „Instaliraj aplikaciju“ ili „Dodaj na početni ekran“.') }}</p>
                        <p x-show="hint === 'ios'" x-transition.opacity class="footer-install-hint" role="status">{{ __('U Safariju dodirnite „Podeli“, pa „Dodaj na početni ekran“ – radio dobija svoju ikonicu.') }}</p>
                    </div>
                @endif
        </div>
    </div>

    <div class="border-t border-line">
        {{-- 2.7.9: signature, copyright and cookie settings centred, one under the other; „Na vrh“ on the right (centred on a phone). --}}
        <div class="container-x relative flex flex-col items-center gap-1.5 pt-5 pb-[calc(96px+env(safe-area-inset-bottom))] text-center text-xs text-muted" data-footer-bottom>
            @if ($sigHtml)
                <p class="footer-signature" data-footer-signature>
                    <svg class="footer-tape" viewBox="0 0 48 30" aria-hidden="true"><rect x="1" y="1" width="46" height="28" rx="4" fill="none" stroke="currentColor" stroke-width="2"/><g class="reel"><circle cx="15" cy="13" r="5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15 8v10M10 13h10" stroke="currentColor" stroke-width="1.5"/></g><g class="reel"><circle cx="33" cy="13" r="5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M33 8v10M28 13h10" stroke="currentColor" stroke-width="1.5"/></g><path d="M10 29l4-6h20l4 6" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                    <span>{!! $sigHtml !!}</span>
                </p>
            @endif
            <div class="flex flex-col items-center gap-2 sm:flex-row sm:flex-wrap sm:justify-center sm:gap-x-3">
                <p data-footer-copyright>© {{ date('Y') }} {{ setting('site.name', 'EXYU RADIO') }}. {{ tsetting('site.copyright') }}</p>
                @if (setting('footer.cookie_settings', true))<span class="hidden text-line sm:inline" aria-hidden="true">·</span><button type="button" class="footer-link" @click="$dispatch('exyu-consent-open')" data-cookie-settings>{{ __('Podešavanja kolačića') }}</button>@endif
            </div>
            @if (setting('footer.back_to_top', true))<button type="button" class="footer-top mt-2 md:absolute md:top-5 md:right-0 md:mt-0" @click="top()" aria-label="{{ __('Na vrh stranice') }}" data-back-to-top><span aria-hidden="true">↑</span> {{ __('Na vrh') }}</button>@endif
        </div>
    </div>
</footer>

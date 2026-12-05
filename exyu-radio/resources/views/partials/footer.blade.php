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
<footer class="site-footer relative z-10 border-t border-line bg-(--c-footer) {{ $anim ? 'footer-anim' : 'footer-static' }}" x-data="siteFooter" data-site-footer>
    <div class="footer-eq" aria-hidden="true">@for ($i = 0; $i < 48; $i++)<span style="--i: {{ $i }}"></span>@endfor</div>
    <div class="h-[2px] bg-teal"></div>

    <div class="container-x grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-12">
        <div class="footer-reveal lg:col-span-4" style="--d: 0">
            <img src="{{ brand_asset('brand.logo_horizontal', 'brand/logo-horizontal-dark.svg') }}" alt="{{ setting('site.name', 'EXYU RADIO') }}" class="footer-logo h-12 w-auto" :class="$store.radio.onAir && 'is-live'" loading="lazy" width="220" height="64">
            <p class="mt-4 font-panel text-[11px] tracking-[.25em] text-accent uppercase">{{ tsetting('site.tagline') }}</p>
            <p class="mt-4 max-w-md text-sm leading-6 text-muted">{{ tsetting('site.about_short') }}</p>

            @if (setting('footer.live_badge', true))
                <button type="button" x-cloak x-show="$store.radio.configured" @click="$store.radio.toggle()" class="footer-live mt-5" data-footer-live
                    :aria-label="$store.radio.playing ? @js(__('Zaustavi radio')) : @js(__('Pusti radio'))">
                    <span class="footer-live-dot" :class="$store.radio.onAir && 'is-on'" aria-hidden="true"></span>
                    <span class="footer-live-label" x-text="$store.radio.np && $store.radio.np.live ? @js(__('Uživo')) : @js(__('Radio'))"></span>
                    <span class="footer-live-song" x-text="$store.radio.np && $store.radio.np.current ? [$store.radio.np.current.artist, $store.radio.np.current.title].filter(Boolean).join(' – ') : @js(tsetting('site.tagline'))"></span>
                    <span class="footer-live-icon" aria-hidden="true" x-text="$store.radio.playing ? '❚❚' : '▶'"></span>
                </button>
            @endif

            @if ($socials)
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($socials as $net => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener me" class="key footer-social h-10 w-10" aria-label="{{ ucfirst($net) }}"><x-social-icon :name="$net" class="h-4 w-4" /></a>
                    @endforeach
                </div>
            @endif

            @if (setting('footer.pwa_install', true) && module_enabled('pwa'))
                <div x-cloak x-show="canInstall || iosHint" class="mt-5" data-footer-install>
                    <button type="button" x-show="canInstall" @click="install()" class="btn btn-ghost px-4 py-2 text-xs">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M5 21h14"/></svg>
                        {{ __('Instaliraj aplikaciju') }}
                    </button>
                    <p x-show="iosHint" class="max-w-xs text-xs text-muted">{{ __('Na iPhone-u: dodirnite „Podeli“, pa „Dodaj na početni ekran“ – radio dobija svoju ikonicu.') }}</p>
                </div>
            @endif
        </div>

        <div class="footer-reveal lg:col-span-2" style="--d: 1" x-data="{ o: false }">
            <h2 class="panel-label mb-4"><button type="button" class="footer-acc" @click="o = !o" :aria-expanded="o.toString()">{{ __('Radio') }}<span class="footer-chev md:hidden" :class="o && 'rotate-180'" aria-hidden="true">⌄</span></button></h2>
            <ul class="space-y-2 text-sm" :class="o ? '' : 'max-md:hidden'">
                @foreach ($footer as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="footer-link">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="footer-reveal lg:col-span-3" style="--d: 2" x-data="{ o: false }">
            <h2 class="panel-label mb-4"><button type="button" class="footer-acc" @click="o = !o" :aria-expanded="o.toString()">{{ __('Informacije') }}<span class="footer-chev md:hidden" :class="o && 'rotate-180'" aria-hidden="true">⌄</span></button></h2>
            <ul class="space-y-2 text-sm" :class="o ? '' : 'max-md:hidden'" data-footer-legal>
                @foreach ($legal as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="footer-link">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="footer-reveal lg:col-span-3" style="--d: 3">
            <h2 class="panel-label mb-4">{{ __('Kontakt') }}</h2>
            <ul class="space-y-2 text-sm text-silver">
                @if (setting('contact.email'))<li><a href="mailto:{{ setting('contact.email') }}" class="footer-link">{{ setting('contact.email') }}</a></li>@endif
                @if (setting('contact.phone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact.phone')) }}" class="footer-link">{{ setting('contact.phone') }}</a></li>@endif
                @if (tsetting('contact.address'))<li>{{ tsetting('contact.address') }}</li>@endif
                @if (setting('contact.ads_email'))<li>{{ __('Oglašavanje') }}: <a href="mailto:{{ setting('contact.ads_email') }}" class="footer-link">{{ setting('contact.ads_email') }}</a></li>@endif
                <li><a href="{{ lroute('contact') }}" wire:navigate class="text-accent hover:underline">{{ __('Pišite nam') }} →</a></li>
            </ul>
            @if ($showNewsletter)
                <div class="mt-7" data-footer-newsletter>
                    <h2 class="panel-label mb-3">{{ __('Newsletter') }}</h2>
                    <livewire:newsletter-form uid="nl-footer" :compact="true" />
                </div>
            @endif
        </div>
    </div>

    <div class="border-t border-line">
        <div class="container-x flex flex-col gap-4 pt-6 pb-[calc(96px+env(safe-area-inset-bottom))] text-xs text-muted lg:flex-row lg:items-center lg:justify-between">
            <p>© {{ date('Y') }} {{ setting('site.name', 'EXYU RADIO') }}. {{ tsetting('site.copyright') }}</p>
            @if ($sigHtml)
                <p class="footer-signature order-first lg:order-none" data-footer-signature>
                    <svg class="footer-tape" viewBox="0 0 48 30" aria-hidden="true"><rect x="1" y="1" width="46" height="28" rx="4" fill="none" stroke="currentColor" stroke-width="2"/><g class="reel"><circle cx="15" cy="13" r="5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15 8v10M10 13h10" stroke="currentColor" stroke-width="1.5"/></g><g class="reel"><circle cx="33" cy="13" r="5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M33 8v10M28 13h10" stroke="currentColor" stroke-width="1.5"/></g><path d="M10 29l4-6h20l4 6" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                    <span>{!! $sigHtml !!}</span>
                </p>
            @endif
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                @if (setting('footer.cookie_settings', true))<button type="button" class="footer-link" @click="$dispatch('exyu-consent-open')" data-cookie-settings>{{ __('Podešavanja kolačića') }}</button>@endif
                @if (setting('footer.back_to_top', true))<button type="button" class="footer-top" @click="top()" aria-label="{{ __('Na vrh stranice') }}" data-back-to-top><span aria-hidden="true">↑</span> {{ __('Na vrh') }}</button>@endif
            </div>
        </div>
    </div>
</footer>

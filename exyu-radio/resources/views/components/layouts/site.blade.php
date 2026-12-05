@php
    $seo = app(\App\Services\SeoManager::class);
    $locale = app()->getLocale();
    $siteName = setting('site.name', 'EXYU RADIO');
    $np = app(\App\Services\StreamService::class)->nowPlaying();
    $themes = app(\App\Services\Themes\ThemeManager::class);
    $currentTheme = $themes->current();
    $exyuConfig = [
        'locale' => $locale,
        'siteName' => $siteName,
        'tagline' => tsetting('site.tagline'),
        'nowPlayingUrl' => route('api.now-playing'),
        'nowPlaying' => $np,
        'pollSeconds' => (int) setting('stream.poll_seconds', 15),
        'offlineText' => tsetting('stream.offline_text'),
        'artwork192' => asset('brand/app-icon-192.png'),
        'artwork512' => asset('brand/app-icon-512.png'),
        'pwa' => module_enabled('pwa'),
        'cookieBanner' => (bool) setting('privacy.cookie_banner', true),
        'ga4' => setting('analytics.ga4_id') ?: null,
        'listenText' => __('Slušajte uživo'),
        'searchKinds' => ['section' => __('Stranica'), 'artist' => __('Izvođač'), 'track' => __('Pesma'), 'album' => __('Album'), 'article' => __('Članak'), 'festival' => __('Festival'), 'event' => __('Događaj'), 'quiz' => __('Kviz'), 'fact' => __('Zanimljivost'), 'page' => __('Stranica')],
        'homeAnimations' => (bool) setting('home.animations', true),
        'requestTexts' => ['approved' => __('Vaša želja je odobrena:'), 'rejected' => __('Vaša želja nažalost nije odobrena:'), 'live' => __('Vaša želja ide sada!')],
    ];
    $quickBar = setting('home.quick_actions', true) && (module_enabled('requests') || module_enabled('live_feed'));
    $alternates = $seo->alternates ?: collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('home', [], $l)])->all();
@endphp
<!DOCTYPE html>
<html lang="{{ config('exyu.locales.'.$locale.'.hreflang', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->metaDescription() }}">
    <meta name="robots" content="{{ $seo->robots() }}">
    @if ($seo->focusKeyword)<meta name="keywords" content="{{ $seo->focusKeyword }}">@endif
    <link rel="canonical" href="{{ $seo->canonicalUrl() }}">
    @foreach ($alternates as $l => $url)
        <link rel="alternate" hreflang="{{ config('exyu.locales.'.$l.'.hreflang', $l) }}" href="{{ $url }}">
    @endforeach
    @isset($alternates[config('exyu.default_locale')])<link rel="alternate" hreflang="x-default" href="{{ $alternates[config('exyu.default_locale')] }}">@endisset

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title ?: $seo->fullTitle() }}">
    <meta property="og:description" content="{{ $seo->metaDescription() }}">
    <meta property="og:url" content="{{ $seo->canonicalUrl() }}">
    <meta property="og:image" content="{{ $seo->imageUrl() }}">
    @if ($seo->usesDefaultImage())<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">@endif
    <meta property="og:image:alt" content="{{ $seo->title ?: $siteName }}">
    <meta property="og:locale" content="{{ config('exyu.locales.'.$locale.'.og') }}">
    @if ($seo->publishedTime)<meta property="article:published_time" content="{{ $seo->publishedTime }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->title ?: $seo->fullTitle() }}">
    <meta name="twitter:description" content="{{ $seo->metaDescription() }}">
    <meta name="twitter:image" content="{{ $seo->imageUrl() }}">
    @if (setting('seo.google_verification'))<meta name="google-site-verification" content="{{ setting('seo.google_verification') }}">@endif
    @if (setting('seo.bing_verification'))<meta name="msvalidate.01" content="{{ setting('seo.bing_verification') }}">@endif

    <link rel="icon" href="{{ setting('brand.favicon') ? media_url((int) setting('brand.favicon')) : asset('brand/favicon.svg') }}" type="{{ setting('brand.favicon') ? 'image/png' : 'image/svg+xml' }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/app-icon-180.png') }}">
    @if (module_enabled('pwa'))
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <meta name="theme-color" content="{{ $currentTheme->value('background', '#0F0F10') }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">
        @foreach ([[750,1334,2],[1170,2532,3],[1179,2556,3],[1284,2778,3],[1290,2796,3],[1536,2048,2],[1668,2388,2],[2048,2732,2]] as [$w,$h,$r])
            <link rel="apple-touch-startup-image" media="(device-width: {{ intval($w/$r) }}px) and (device-height: {{ intval($h/$r) }}px) and (-webkit-device-pixel-ratio: {{ $r }})" href="{{ asset("brand/splash-{$w}x{$h}.png") }}">
        @endforeach
    @endif
    @if (module_enabled('magazine'))<link rel="alternate" type="application/rss+xml" title="{{ $siteName }} – {{ __('Magazin') }}" href="{{ route('feed', app()->getLocale()) }}">@endif

    @if (setting('theme.custom_css'))<style>{!! str_replace('</', '<\/', (string) setting('theme.custom_css')) !!}</style>@endif

    <script>
        window.EXYU = {!! json_encode($exyuConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
        window.exyuLoadTracking = function () {
            if (window.__exyuTracking) return; window.__exyuTracking = true;
            var ga = window.EXYU.ga4;
            if (ga) {
                var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga); document.head.appendChild(s);
                window.dataLayer = window.dataLayer || []; window.gtag = function(){ dataLayer.push(arguments); };
                gtag('js', new Date()); gtag('config', ga, { anonymize_ip: true });
            }
            @if (setting('ads.adsense_client') && module_enabled('advertising'))
                var a = document.createElement('script'); a.async = true; a.crossOrigin = 'anonymous';
                a.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode((string) setting('ads.adsense_client')) }}'; document.head.appendChild(a);
            @endif
        };
    </script>
    @if (in_array(setting('security.captcha_provider'), ['turnstile']) && setting('security.captcha_site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @elseif (setting('security.captcha_provider') === 'hcaptcha' && setting('security.captcha_site_key'))
        <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
    @endif

    @foreach ($seo->allSchema() as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach

    {{-- The headline font (14 KB) loads early, so the large heading is not repainted late (audit 2.5.0, BUG-23). --}}
    <link rel="preload" href="{{ Vite::asset('resources/fonts/bebas-neue-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Theme styles come after the core CSS so the theme's palette and fonts win. --}}
    @foreach ($themes->stylesheets() as $css)<link rel="stylesheet" href="{{ $css }}">@endforeach
    @if ($vars = $themes->cssVariables())<style>{!! $vars !!}</style>@endif
    @livewireStyles
</head>
<body class="min-h-screen {{ $themes->bodyClasses() }}">
    @include('partials.staging-bar')
    @if ($themes->previewing())@include('partials.theme-preview-bar', ['previewTheme' => $themes->previewing()])@endif
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] btn btn-accent">{{ __('Preskoči na sadržaj') }}</a>

    @if (tsetting('site.maintenance_message'))
        <div class="relative z-40 bg-accent px-4 py-2 text-center text-sm font-semibold text-black">{{ tsetting('site.maintenance_message') }}</div>
    @endif

    @include('partials.header')

    <main id="main" class="relative z-10 pb-28">
        @if (count($seo->breadcrumbs) > 1)
            <nav aria-label="breadcrumb" class="container-x pt-6">
                <ol class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    @foreach ($seo->breadcrumbs as $b)
                        <li class="flex items-center gap-2">
                            @if (! $loop->last && $b['url'])<a href="{{ $b['url'] }}" wire:navigate class="hover:text-accent">{{ $b['name'] }}</a>@else<span class="text-silver" aria-current="page">{{ $b['name'] }}</span>@endif
                            @unless ($loop->last)<span aria-hidden="true">/</span>@endunless
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        @php
            $sRoute = \Illuminate\Support\Str::after((string) request()->route()?->getName(), '.');
            $sTarget = $sponsorTarget ?? (array_key_exists($sRoute, \App\Models\Sponsorship::SECTIONS) ? 'section:'.$sRoute : null);
            $sponsorRow = $sTarget ? \App\Models\Sponsorship::for($sTarget) : null;
        @endphp
        @if ($sponsorRow)<div class="container-x">@include('site.partials.sponsor', ['sponsor' => $sponsorRow])</div>@endif
        @foreach (['success' => 'border-green-500/50 text-green-300', 'error' => 'border-red-500/50 text-red-300'] as $flash => $cls)
            @if (session($flash))<div class="container-x pt-6"><p class="card border {{ $cls }} px-5 py-3 text-sm" role="status">{{ session($flash) }}</p></div>@endif
        @endforeach
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @include('partials.footer')

    @persist('player')
        @include('partials.mini-player')
    @endpersist

    {{-- 2.7.5: song / album panel (filled by resources/js/app.js) --}}
    <dialog id="exyu-panel" class="exyu-panel m-auto w-[min(56rem,calc(100vw-1.5rem))] max-h-[calc(100dvh-1.5rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-silver shadow-2xl backdrop:bg-black/70 backdrop:backdrop-blur-sm" aria-label="{{ __('Detalji') }}">
        <button type="button" data-panel-close class="absolute top-3 right-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full bg-black/50 text-cream hover:bg-accent hover:text-black" aria-label="{{ __('Zatvori') }}"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        <div data-panel-body class="max-h-[calc(100dvh-1.5rem)] overflow-y-auto"></div>
    </dialog>

    {{-- 2.8.0: request status notices + quick actions on a phone --}}
    <div class="exyu-toasts" x-data aria-live="polite">
        <template x-for="n in $store.notices.items" :key="n.id">
            <div class="exyu-toast" :class="n.live && 'is-live'" x-transition.opacity><span class="led" :class="n.live ? 'led-on' : 'led-teal'"></span><span x-text="n.text"></span></div>
        </template>
    </div>
    @if ($quickBar)
        <div x-data="quickBar" x-show="show" x-cloak x-transition.opacity class="quick-bar sm:hidden" data-quick-bar>
            @if (module_enabled('requests'))<button type="button" class="qb-req" @click="go('request', @js(lroute('requests')))">♪ {{ __('Želja') }}</button>@endif
            @if (module_enabled('live_feed'))<button type="button" class="qb-msg" @click="go('greeting', @js(lroute('messages')))">✉ {{ __('Pozdrav') }}</button>@endif
        </div>
    @endif
    @include('partials.search-overlay')
    @include('partials.cookie-consent')
    @if (setting('legal.reports', true))@include('partials.report-dialog')@endif
    @livewireScriptConfig
</body>
</html>

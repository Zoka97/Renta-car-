@php
    $menu = menu_tree('header');
    $locale = app()->getLocale();
    $alts = app(\App\Services\SeoManager::class)->alternates;
@endphp
<header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 10" :class="scrolled ? 'bg-bg/90 backdrop-blur-md border-line' : 'bg-transparent border-transparent'" class="sticky top-0 z-50 border-b transition-colors">
    <div class="container-x flex h-[72px] items-center gap-3 sm:gap-6">
        <a href="{{ lroute('home') }}" wire:navigate class="flex min-w-0 shrink items-center" aria-label="{{ setting('site.name', 'EXYU RADIO') }} – {{ __('Početna') }}">
            <img src="{{ (theme_setting('logo') ? media_url((int) theme_setting('logo')) : null) ?? brand_asset('brand.logo_horizontal', 'brand/logo-horizontal-dark.svg') }}" alt="{{ setting('site.name', 'EXYU RADIO') }}" class="h-8 w-auto max-w-full min-[400px]:h-10 sm:h-11" width="220" height="64">
        </a>

        <nav class="ml-4 hidden flex-1 items-center gap-1 lg:flex" aria-label="{{ __('Glavna navigacija') }}">
            @foreach ($menu as $item)
                @if ($item['children'])
                    <div class="relative" x-data="{ dd: false }" @mouseenter="dd = true" @mouseleave="dd = false">
                        <button type="button" @click="dd = !dd" :aria-expanded="dd" class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium text-silver hover:text-(--c-nav-active)">
                            {{ $item['label'] }}
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>
                        <div x-cloak x-show="dd" x-transition.origin.top class="card absolute left-0 top-full mt-1 min-w-56 p-2">
                            @foreach ($item['children'] as $child)
                                <a href="{{ $child['url'] }}" @if($child['new_tab']) target="_blank" rel="noopener" @else wire:navigate @endif class="block rounded-lg px-3 py-2 text-sm text-silver hover:bg-white/5 hover:text-(--c-nav-active)">{{ $child['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    @php $active = $item['url'] && (url()->current() === $item['url'] || ($item['route'] !== 'home' && str_starts_with(url()->current(), rtrim($item['url'], '/').'/'))); @endphp
                    <a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @else wire:navigate @endif
                       class="relative rounded-lg px-3 py-2 text-sm font-medium transition {{ $active ? 'text-(--c-nav-active)' : 'text-silver hover:text-(--c-nav-active)' }}">
                        {{ $item['label'] }}
                        @if ($active)<span class="absolute inset-x-3 -bottom-[3px] h-[3px] rounded bg-accent"></span>@endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            <a href="{{ lroute('search') }}" @click="if (!($event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); $dispatch('exyu-search') }" class="key h-9 w-9 max-[359px]:hidden sm:h-10 sm:w-10" aria-label="{{ __('Pretraga') }}" title="{{ __('Pretraga') }} (Ctrl+K)" data-search-open>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </a>
            @if (module_enabled('community'))
                @php $me = auth('listener')->user(); $me = $me instanceof \App\Models\Listener ? $me : null; @endphp
                <a href="{{ $me ? lroute('account') : lroute('account.login') }}" class="key h-9 w-9 sm:h-10 sm:w-10 {{ $me ? '!text-accent' : '' }}" aria-label="{{ $me ? __('Moj nalog') : __('Prijava') }}" title="{{ $me ? $me->name : __('Prijava') }}">
                    @if ($me)<span class="text-xs font-bold">{{ $me->initials() }}</span>@else
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>@endif
                </a>
            @endif
            <div class="flex overflow-hidden rounded-lg border border-white/10 text-xs font-bold" role="group" aria-label="{{ __('Jezik') }}">
                @foreach (config('exyu.locales') as $code => $info)
                    <a href="{{ $alts[$code] ?? lroute('home', [], $code) }}" hreflang="{{ $info['hreflang'] }}" lang="{{ $code }}"
                       class="px-2 py-2 uppercase tracking-wider sm:px-2.5 {{ $code === $locale ? 'bg-accent text-on-accent' : 'text-silver hover:text-(--c-nav-active)' }}"
                       @if($code === $locale) aria-current="true" @endif title="{{ $info['native'] }}">{{ $code }}</a>
                @endforeach
            </div>
            <button type="button" x-data @click="$store.radio.toggle()" :disabled="!$store.radio.configured"
                    class="btn btn-accent hidden px-4 py-2.5 sm:inline-flex" :aria-pressed="$store.radio.wantPlay">
                <span class="led" :class="$store.radio.playing && 'led-on'"></span>
                <span x-text="$store.radio.wantPlay ? '{{ __('Pauza') }}' : '{{ __('Slušaj uživo') }}'">{{ __('Slušaj uživo') }}</span>
            </button>
            <button type="button" @click="open = !open" class="key h-9 w-9 sm:h-10 sm:w-10 lg:hidden" :aria-expanded="open" aria-controls="mobile-nav" aria-label="{{ __('Meni') }}">
                <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-cloak x-show="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    <div id="mobile-nav" x-cloak x-show="open" x-transition class="border-t border-line bg-bg/95 backdrop-blur lg:hidden" @click.outside="open = false">
        <nav class="container-x grid gap-1 py-4" aria-label="{{ __('Mobilna navigacija') }}">
            <a href="{{ lroute('search') }}" @click.prevent="open=false; $dispatch('exyu-search')" class="rounded-lg px-3 py-3 text-base font-medium text-cream hover:bg-white/5 min-[360px]:hidden">{{ __('Pretraga') }}</a>
            @foreach ($menu as $item)
                @if ($item['url'] && $item['url'] !== '#')
                    <a href="{{ $item['url'] }}" @click="open=false" @unless($item['new_tab']) wire:navigate @endunless class="rounded-lg px-3 py-3 text-base font-medium text-cream hover:bg-white/5">{{ $item['label'] }}</a>
                @endif
                @foreach ($item['children'] as $child)
                    <a href="{{ $child['url'] }}" @click="open=false" @unless($child['new_tab']) wire:navigate @endunless class="rounded-lg px-3 py-3 pl-6 text-sm text-silver hover:bg-white/5">{{ $child['label'] }}</a>
                @endforeach
            @endforeach
        </nav>
    </div>
</header>

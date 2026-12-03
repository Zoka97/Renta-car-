@php
    $footer = menu_tree('footer');
    $legal = menu_tree('footer_legal');
    $socials = array_filter(['facebook' => setting('social.facebook'), 'instagram' => setting('social.instagram'), 'youtube' => setting('social.youtube'), 'tiktok' => setting('social.tiktok'), 'x' => setting('social.x'), 'viber' => setting('social.viber')]);
@endphp
<x-ad-slot placement="footer" class="container-x mb-10" />
<x-ad-slot placement="mobile" class="container-x mb-6 sm:hidden" device="mobile" />
<footer class="relative z-10 border-t border-line bg-(--c-footer)">
    <div class="h-[5px] bg-accent"></div><div class="h-[2px] bg-teal"></div>
    <div class="container-x grid gap-10 py-14 md:grid-cols-12">
        <div class="md:col-span-5">
            <img src="{{ brand_asset('brand.logo_horizontal', 'brand/logo-horizontal-dark.svg') }}" alt="{{ setting('site.name', 'EXYU RADIO') }}" class="h-12 w-auto" loading="lazy" width="220" height="64">
            <p class="mt-4 font-panel text-[11px] tracking-[.25em] text-accent uppercase">{{ tsetting('site.tagline') }}</p>
            <p class="mt-4 max-w-md text-sm leading-6 text-muted">{{ tsetting('site.about_short') }}</p>
            @if ($socials)
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($socials as $net => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener me" class="key h-10 w-10" aria-label="{{ ucfirst($net) }}"><x-social-icon :name="$net" class="h-4 w-4" /></a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="md:col-span-3">
            <h2 class="panel-label mb-4">{{ __('Radio') }}</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($footer as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="text-silver hover:text-accent">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div class="md:col-span-4">
            <h2 class="panel-label mb-4">{{ __('Kontakt') }}</h2>
            <ul class="space-y-2 text-sm text-silver">
                @if (setting('contact.email'))<li><a href="mailto:{{ setting('contact.email') }}" class="hover:text-accent">{{ setting('contact.email') }}</a></li>@endif
                @if (setting('contact.phone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact.phone')) }}" class="hover:text-accent">{{ setting('contact.phone') }}</a></li>@endif
                @if (tsetting('contact.address'))<li>{{ tsetting('contact.address') }}</li>@endif
                @if (setting('contact.ads_email'))<li>{{ __('Oglašavanje') }}: <a href="mailto:{{ setting('contact.ads_email') }}" class="hover:text-accent">{{ setting('contact.ads_email') }}</a></li>@endif
                <li><a href="{{ lroute('contact') }}" wire:navigate class="text-accent hover:underline">{{ __('Pišite nam') }} →</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-line">
        <div class="container-x flex flex-col gap-4 py-6 text-xs text-muted md:flex-row md:items-center md:justify-between">
            <p>© {{ date('Y') }} {{ setting('site.name', 'EXYU RADIO') }}. {{ tsetting('site.copyright') }}</p>
            <ul class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach ($legal as $item)
                    <li><a href="{{ $item['url'] }}" @unless($item['new_tab']) wire:navigate @endunless class="hover:text-accent">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>

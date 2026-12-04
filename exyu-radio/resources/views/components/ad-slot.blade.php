<aside {{ $attributes->merge(['class' => 'relative z-10']) }} aria-label="{{ tsetting('ads.label', __('Reklama')) }}" data-ad="{{ $ad->id }}">
    <p class="panel-label mb-2 text-center !text-[9px] opacity-70">{{ tsetting('ads.label', __('Reklama')) }}</p>
    <div class="flex justify-center">
        @if ($ad->type === 'image' && $ad->media)
            <a href="{{ $clickUrl }}" target="_blank" rel="sponsored noopener" class="block overflow-hidden rounded-xl border border-line">
                <picture>
                    @if ($ad->mobileMedia)<source media="(max-width: 640px)" srcset="{{ $ad->mobileMedia->url() }}">@endif
                    <img src="{{ $ad->media->url() }}" alt="{{ $ad->t('alt_text') ?: $ad->name }}" loading="lazy" width="{{ $ad->media->width }}" height="{{ $ad->media->height }}" class="h-auto max-w-full">
                </picture>
            </a>
        @elseif ($ad->type === 'adsense' && setting('ads.adsense_client') && $ad->placement?->adsense_slot)
            <ins class="adsbygoogle block w-full" style="display:block" data-ad-client="{{ setting('ads.adsense_client') }}" data-ad-slot="{{ $ad->placement->adsense_slot }}" data-ad-format="auto" data-full-width-responsive="true"></ins>
            <script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>
        @elseif ($ad->type === 'html')
            <div class="w-full">{!! $ad->html_code !!}</div>
        @endif
    </div>
</aside>

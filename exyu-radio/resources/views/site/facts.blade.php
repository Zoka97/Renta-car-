<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Da li ste znali?') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('ExYu muzičke zanimljivosti') }}</h1>
        @if ($facts->isEmpty())
            <x-empty-state class="mt-8" :text="__('Zanimljivosti uskoro.')" />
        @else
            <div class="mt-10 columns-1 gap-5 md:columns-2 lg:columns-3">
                @foreach ($facts as $fact)
                    <article class="card mb-5 break-inside-avoid p-6">
                        @if ($fact->media)<img src="{{ $fact->media->url(isset($fact->media->variants['small']) ? 'small' : null) }}" alt="{{ $fact->media->altText() }}" class="mb-4 w-full rounded-xl" loading="lazy">@endif
                        @if ($fact->year)<p class="font-display text-4xl text-accent">{{ $fact->year }}</p>@endif
                        @if ($fact->t('title'))<h2 class="mt-1 text-lg font-semibold text-cream">{{ $fact->t('title') }}</h2>@endif
                        <p class="mt-2 text-sm leading-6 text-silver">{{ $fact->t('body') }}</p>
                        @if ($fact->source)<p class="mt-3 text-[11px] text-muted">{{ __('Izvor') }}: {{ $fact->source }}</p>@endif
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $facts->links() }}</div>
        @endif
    </section>
</x-layouts.site>

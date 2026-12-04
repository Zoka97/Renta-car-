@php
    $data = app(\App\Services\HomeData::class);
    $articles = $data->featuredArticles((int) $section->setting('count', 3));
    $facts = $data->facts((int) $section->setting('facts_count', 2));
@endphp
@if ($articles->isNotEmpty() || $facts->isNotEmpty())
<section class="featured-section container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Iz magazina')" :title="$section->t('title') ?: __('Priče i zanimljivosti')" :link="module_enabled('magazine') ? lroute('magazine') : null" />
    <div class="grid gap-6 lg:grid-cols-3">
        @foreach ($articles as $article)
            <x-article-card :article="$article" />
        @endforeach
        @foreach ($facts as $fact)
            <article class="fact-card card relative overflow-hidden p-6">
                @if ($fact->year)<p class="font-display text-5xl text-accent">{{ $fact->year }}</p>@endif
                @if ($fact->t('title'))<h3 class="mt-2 text-lg font-semibold text-cream">{{ $fact->t('title') }}</h3>@endif
                <p class="mt-3 text-sm leading-6 text-silver">{{ $fact->t('body') }}</p>
                @if ($fact->source)<p class="mt-4 text-[11px] text-muted">{{ __('Izvor') }}: {{ $fact->source }}</p>@endif
            </article>
        @endforeach
    </div>
</section>
@endif

@php $facts = \App\Models\MusicFact::where('is_active', true)->inRandomOrder()->take((int) $section->setting('count', 3))->get(); @endphp
@if ($facts->isNotEmpty())
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('ExYu muzičke zanimljivosti')" :title="$section->t('title') ?: __('Da li ste znali?')" :link="lroute('facts')" />
    <div class="swipe-row grid gap-5 md:grid-cols-3">
        @foreach ($facts as $fact)
            <article class="card relative overflow-hidden p-6">
                <span class="absolute -right-3 -top-6 font-display text-[7rem] leading-none text-cream/[.04]">{{ $fact->year ?: '?' }}</span>
                @if ($fact->year)<p class="font-display text-4xl text-accent">{{ $fact->year }}</p>@endif
                @if ($fact->t('title'))<h3 class="mt-2 text-lg font-semibold text-cream">{{ $fact->t('title') }}</h3>@endif
                <p class="mt-3 text-sm leading-6 text-silver">{{ $fact->t('body') }}</p>
                @if ($fact->source)<p class="mt-4 text-[11px] text-muted">{{ __('Izvor') }}: {{ $fact->source }}</p>@endif
            </article>
        @endforeach
    </div>
</section>
@endif

@php
    $otd = module_enabled('retro_features') && module_enabled('encyclopedia')
        ? \App\Models\HistoricalEvent::published()->onDay(today()->month, today()->day)->with('artist', 'album', 'festival')->orderBy('event_year')->take((int) $section->setting('count', 3))->get()
        : collect();
@endphp
@if ($otd->isNotEmpty())
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: today()->translatedFormat('j. F')" :title="$section->t('title') ?: __('Na današnji dan')" :link="lroute('on_this_day')" />
    <div class="grid gap-5 md:grid-cols-3">
        @foreach ($otd as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach
    </div>
</section>
@endif

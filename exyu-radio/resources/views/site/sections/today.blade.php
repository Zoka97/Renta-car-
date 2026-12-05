{{-- 2.8.0: „Danas“ – song of the day and „Na današnji dan“ side by side. Shown only when there is real content for today. --}}
@php
    $retro = module_enabled('retro_features');
    $song = $retro && $section->setting('song_of_day', true) ? \App\Models\SongOfDay::today() : null;
    $events = $retro && module_enabled('encyclopedia') && $section->setting('on_this_day', true)
        ? \App\Models\HistoricalEvent::published()->onDay(today()->month, today()->day)->with('artist', 'album', 'festival')->orderBy('event_year')->take(max(1, min(4, (int) $section->setting('count', 2))))->get()
        : collect();
@endphp
@if ($song || $events->isNotEmpty())
<section class="container-x py-14" aria-labelledby="td-{{ $section->id }}" data-today>
    <x-section-header :kicker="$section->t('subtitle') ?: today()->translatedFormat('l, j. F')" :title="$section->t('title') ?: __('Danas na ExYu Radiju')" id="td-{{ $section->id }}" />
    <div class="grid gap-6 {{ $song && $events->isNotEmpty() ? 'lg:grid-cols-2' : '' }}">
        @if ($song)
            <div class="min-w-0">
                <div class="mb-3 flex items-center justify-between gap-3"><p class="panel-label">{{ __('Pesma dana') }}</p><a href="{{ lroute('song_of_day') }}" wire:navigate class="text-xs text-accent hover:underline">{{ __('Arhiva') }} →</a></div>
                @include('site.retro.song-card', ['song' => $song, 'big' => false])
            </div>
        @endif
        @if ($events->isNotEmpty())
            <div class="min-w-0">
                <div class="mb-3 flex items-center justify-between gap-3"><p class="panel-label">{{ __('Na današnji dan') }}</p><a href="{{ lroute('on_this_day') }}" wire:navigate class="text-xs text-accent hover:underline">{{ __('Svi događaji') }} →</a></div>
                <div class="grid gap-4">@foreach ($events as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach</div>
            </div>
        @endif
    </div>
</section>
@endif

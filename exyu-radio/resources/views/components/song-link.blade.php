{{-- 2.7.5: a song title that opens the song panel (all details) – a normal link to the song page without JavaScript. --}}
@props(['track'])
@if ($track && $track->slug && $track->artist_id && module_enabled('music_archive'))
    <a href="{{ $track->url() }}" data-panel="{{ $track->panelUrl() }}" {{ $attributes->merge(['class' => 'hover:text-accent hover:underline decoration-accent/40 underline-offset-4']) }}>{{ $slot->isEmpty() ? $track->title : $slot }}</a>
@else
    <span {{ $attributes }}>{{ $slot->isEmpty() ? $track?->title : $slot }}</span>
@endif

{{-- 2.7.5: an album that opens the album panel – a normal link to the album page without JavaScript. --}}
@props(['album'])
@if ($album && module_enabled('music_archive'))
    <a href="{{ $album->url() }}" data-panel="{{ lroute('album.panel', ['album' => $album->id]) }}" {{ $attributes }}>{{ $slot->isEmpty() ? $album->title : $slot }}</a>
@else
    <span {{ $attributes }}>{{ $slot->isEmpty() ? $album?->title : $slot }}</span>
@endif

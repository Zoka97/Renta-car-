@php
    $links = [];
    if (module_enabled('encyclopedia')) {
        $links[] = ['encyclopedia', __('Enciklopedija')];
        $links[] = ['timeline', __('Vremenska linija')];
        $links[] = ['map', __('Muzička mapa')];
    }
    if (module_enabled('retro_features')) {
        $links[] = ['song_of_day', __('Pesma dana')];
        $links[] = ['on_this_day', __('Na današnji dan')];
        $links[] = ['quizzes', __('Kvizovi')];
        $links[] = ['retro_archive', __('Retro arhiva')];
    }
    $current = request()->route()?->getName();
@endphp
@if (count($links) > 1)
<nav aria-label="{{ __('Istorija ExYu muzike') }}" class="container-x pt-6">
    <ul class="flex gap-2 overflow-x-auto pb-1 text-xs">
        @foreach ($links as [$r, $l])
            @php $active = $current === app()->getLocale().'.'.$r; @endphp
            <li class="shrink-0"><a href="{{ lroute($r) }}" wire:navigate class="chip {{ $active ? '!border-accent text-accent' : 'text-silver hover:text-cream' }}" @if($active) aria-current="page" @endif>{{ $l }}</a></li>
        @endforeach
        @if (module_enabled('retro_features'))
            @foreach ([1960, 1970, 1980, 1990, 2000] as $d)
                @php $active = $current === app()->getLocale().'.decade' && (int) request()->route('decade') === $d; @endphp
                <li class="shrink-0"><a href="{{ lroute('decade', ['decade' => $d]) }}" wire:navigate class="chip {{ $active ? '!border-accent text-accent' : 'text-silver hover:text-cream' }}">{{ $d }}-e</a></li>
            @endforeach
        @endif
    </ul>
</nav>
@endif

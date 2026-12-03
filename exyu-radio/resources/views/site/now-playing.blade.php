<x-layouts.site>
    <div class="pt-4">
        <h1 class="sr-only">{{ __('Trenutno se emituje') }}</h1>
        @include('site.sections.now_playing', ['section' => $section])
        <div class="container-x -mt-6 pb-14"><a href="{{ lroute('live') }}" class="btn btn-primary" wire:navigate>{{ __('Slušaj uživo') }}</a></div>
    </div>
</x-layouts.site>

<x-layouts.site>
    @include('site.sections.player', ['section' => $section])
    <section class="container-x max-w-4xl pb-14">
        <div class="card p-6 text-sm text-muted" x-data>
            <p class="panel-label">{{ __('Status emitovanja') }}</p>
            <p class="mt-2 text-cream" x-text="$store.radio.statusText"></p>
            <p class="mt-3">{{ __('Oznaka LIVE, naziv pesme i broj slušalaca prikazuju se samo kada ih potvrdi streaming server.') }}</p>
            <p class="mt-3 flex flex-wrap gap-3">
                <a href="{{ lroute('now_playing') }}" class="btn btn-ghost" wire:navigate>{{ __('Trenutno se emituje') }}</a>
                <a href="{{ lroute('history') }}" class="btn btn-ghost" wire:navigate>{{ __('Istorija emitovanja') }}</a>
            </p>
        </div>
    </section>
</x-layouts.site>

<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Svaki dan jedna') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Pesma dana') }}</h1>
        <div class="mt-8">
            @if ($today)
                @include('site.retro.song-card', ['song' => $today, 'big' => true])
            @else
                <x-empty-state :text="__('Pesma dana za danas još nije izabrana.')" />
            @endif
        </div>
        @if ($past->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-3xl text-cream">{{ __('Prethodne pesme dana') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">@foreach ($past as $s)@include('site.retro.song-card', ['song' => $s, 'big' => false])@endforeach</div>
            <div class="mt-6">{{ $past->links() }}</div>
        @endif
    </section>
</x-layouts.site>

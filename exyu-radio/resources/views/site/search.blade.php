<x-layouts.site>
    <section class="container-x max-w-5xl py-10" x-data="{ tab: 'all' }">
        <h1 class="section-title">{{ __('Pretraga') }}</h1>
        <form method="GET" action="{{ lroute('search') }}" class="mt-6 flex gap-3" role="search">
            <label for="sq" class="sr-only">{{ __('Pojam za pretragu') }}</label>
            <input id="sq" type="search" name="q" value="{{ $q }}" class="form-input" placeholder="{{ __('Izvođač, pesma, album, članak…') }}" autofocus minlength="2" maxlength="100" enterkeyhint="search">
            <button class="btn btn-accent">{{ __('Traži') }}</button>
        </form>
        @if (mb_strlen($q) >= 2)
            <p class="mt-6 text-sm text-muted" data-search-total>{{ __('Rezultata') }}: {{ $res['total'] }}</p>
            @if ($res['similar'])<p class="mt-2 text-sm text-amber-300">{{ __('Nema rezultata za sve reči – prikazani su slični rezultati.') }}</p>@endif
            @if (count($res['groups']) > 1)
                <div class="mt-5 flex flex-wrap gap-2" role="tablist">
                    <button type="button" class="tab-pill" :aria-selected="(tab === 'all').toString()" @click="tab = 'all'">{{ __('Sve') }}</button>
                    @foreach ($res['groups'] as $g)
                        <button type="button" class="tab-pill" :aria-selected="(tab === @js($g['key'])).toString()" @click="tab = @js($g['key'])">{{ $g['label'] }} <span class="opacity-60">{{ count($g['items']) }}</span></button>
                    @endforeach
                </div>
            @endif
            @foreach ($res['groups'] as $g)
                <div x-show="tab === 'all' || tab === @js($g['key'])" data-search-group="{{ $g['key'] }}">
                    <h2 class="mt-8 mb-3 font-display text-3xl text-cream">{{ $g['label'] }}</h2>
                    <div class="grid gap-2 sm:grid-cols-2">@foreach ($g['items'] as $it)@include('site.partials.search-item', ['it' => $it])@endforeach</div>
                </div>
            @endforeach
            @if ($res['total'] === 0)<x-empty-state class="mt-8" :text="__('Nema rezultata za „:q“.', ['q' => $q])" />@endif
        @elseif ($popular)
            <h2 class="mt-10 mb-3 panel-label">{{ __('Najslušaniji izvođači ovog meseca') }}</h2>
            <div class="flex flex-wrap gap-2">@foreach ($popular as $p)<a href="{{ $p['url'] }}" wire:navigate class="chip text-cream hover:border-accent">{{ $p['title'] }}</a>@endforeach</div>
        @endif
    </section>
</x-layouts.site>

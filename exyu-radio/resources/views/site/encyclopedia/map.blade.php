<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Odakle je potekla muzika') }}</p>
        <h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ __('Muzička mapa') }}</h1>

        @if ($points->isNotEmpty())
            <div class="card mt-8 overflow-hidden" x-data="musicMap(@js($points), @js($tileUrl), @js($attribution))">
                <div x-show="!shown" class="flex flex-col items-center gap-3 px-6 py-14 text-center">
                    <p class="max-w-lg text-sm text-muted">
                        {{ trans_choice(':count mesto sa koordinatama|:count mesta sa koordinatama|:count mesta sa koordinatama', $points->count()) }}.
                        @if ($tileUrl){{ __('Podloga mape se učitava sa spoljnog servera (:host) tek kada je prikažete.', ['host' => parse_url($tileUrl, PHP_URL_HOST)]) }}@endif
                    </p>
                    <button type="button" class="btn btn-primary px-6 py-2.5 text-sm" @click="show()">{{ __('Prikaži mapu') }}</button>
                </div>
                <div x-ref="map" x-show="shown" x-cloak class="h-[520px] w-full" role="region" aria-label="{{ __('Muzička mapa') }}"></div>
            </div>
        @endif

        <h2 class="mt-12 mb-6 font-display text-3xl text-cream">{{ __('Mesta') }}</h2>
        @if ($places->isEmpty())
            <x-empty-state :text="__('Još nijedan izvođač ni festival nema uneto mesto.')" />
        @else
            @foreach ($places as $country => $list)
                <h3 class="mb-3 mt-8 text-xs uppercase tracking-widest text-muted">{{ $country }}</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($list as $p)
                        <article class="card p-5">
                            <h4 class="text-lg font-semibold text-cream">{{ $p->name }}</h4>
                            @if ($p->artists->isNotEmpty())<p class="mt-2 text-sm leading-6">@foreach ($p->artists as $a)<a href="{{ $a->url() }}" wire:navigate class="text-silver hover:text-accent">{{ $a->name }}</a>@if(! $loop->last), @endif @endforeach</p>@endif
                            @if ($p->festivals->isNotEmpty())<p class="mt-2 text-xs">{{ __('Festivali') }}: @foreach ($p->festivals as $f)<a href="{{ $f->url() }}" wire:navigate class="text-accent">{{ $f->name }}</a>@if(! $loop->last), @endif @endforeach</p>@endif
                        </article>
                    @endforeach
                </div>
            @endforeach
        @endif
    </section>
</x-layouts.site>

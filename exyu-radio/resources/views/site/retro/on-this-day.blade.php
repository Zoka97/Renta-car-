<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Na današnji dan') }}</p>
        <div class="flex flex-wrap items-end gap-4">
            <h1 class="section-title flex-1 !text-[clamp(2.8rem,6vw,5rem)]">{{ $label }}</h1>
            <nav class="flex gap-2" aria-label="{{ __('Drugi dan') }}">
                <a href="{{ lroute('on_this_day') }}?d={{ $prev }}" wire:navigate class="btn btn-ghost px-4 py-2 text-xs" rel="nofollow">← {{ __('Prethodni dan') }}</a>
                @if (request()->has('d'))<a href="{{ lroute('on_this_day') }}" wire:navigate class="btn btn-ghost px-4 py-2 text-xs">{{ __('Danas') }}</a>@endif
                <a href="{{ lroute('on_this_day') }}?d={{ $next }}" wire:navigate class="btn btn-ghost px-4 py-2 text-xs" rel="nofollow">{{ __('Sledeći dan') }} →</a>
            </nav>
        </div>

        @if ($events->isEmpty() && $festivals->isEmpty() && $songs->isEmpty() && $played->isEmpty())
            <x-empty-state class="mt-10" :text="__('Za ovaj datum još nema zabeleženih događaja.')" />
        @endif

        @if ($events->isNotEmpty())
            <div class="mt-10 grid gap-5 md:grid-cols-2">
                @foreach ($events as $e)
                    <article class="card p-5">
                        <p class="font-display text-4xl text-accent">{{ $e->event_year }} <span class="text-base text-muted">· {{ trans_choice('pre :count godine|pre :count godine|pre :count godina', today()->year - $e->event_year) }}</span></p>
                        @if ($e->media)<img src="{{ $e->media->url(isset($e->media->variants['small']) ? 'small' : null) }}" alt="{{ $e->media->altText() }}" class="mt-3 w-full rounded-xl" loading="lazy">@endif
                        <h2 class="mt-2 text-lg font-semibold text-cream">{{ $e->t('title') }}</h2>
                        @if ($e->t('body'))<p class="mt-2 text-sm leading-6 text-silver">{{ $e->t('body') }}</p>@endif
                        <p class="mt-3 flex flex-wrap gap-x-3 text-xs">
                            @if ($e->artist)<a href="{{ $e->artist->url() }}" wire:navigate class="text-accent">{{ $e->artist->name }}</a>@endif
                            @if ($e->album)<a href="{{ $e->album->url() }}" wire:navigate class="text-accent">{{ $e->album->title }}</a>@endif
                            @if ($e->festival)<a href="{{ $e->festival->url() }}" wire:navigate class="text-accent">{{ $e->festival->name }}</a>@endif
                        </p>
                        <p class="mt-2 text-[11px] text-muted">{{ __('Izvor') }}: @if($e->source_url)<a href="{{ $e->source_url }}" target="_blank" rel="noopener nofollow" class="underline">{{ $e->source }}</a>@else{{ $e->source }}@endif</p>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($festivals->isNotEmpty())
            <h2 class="mt-12 mb-4 font-display text-3xl text-cream">{{ __('Festivali koji su počeli ovog dana') }}</h2>
            <ul class="card divide-y divide-line">
                @foreach ($festivals as $ed)<li><a href="{{ $ed->festival->url() }}" wire:navigate class="flex gap-4 p-3 text-sm hover:bg-white/5"><span class="w-14 font-semibold text-accent">{{ $ed->year }}</span><span class="text-cream">{{ $ed->festival->name }}</span><span class="text-muted">{{ $ed->venue }}</span></a></li>@endforeach
            </ul>
        @endif

        @if ($songs->isNotEmpty())
            <h2 class="mt-12 mb-4 font-display text-3xl text-cream">{{ __('Pesma dana na ovaj datum') }}</h2>
            <ul class="card divide-y divide-line">
                @foreach ($songs as $s)<li class="flex gap-4 p-3 text-sm"><span class="w-14 text-muted">{{ $s->day->year }}</span><span class="text-cream">{{ $s->track?->title }}</span><span class="text-muted">{{ $s->track?->artist?->name }}</span></li>@endforeach
            </ul>
        @endif

        @if ($played->isNotEmpty())
            <h2 class="mt-12 mb-4 font-display text-3xl text-cream">{{ __('Puštali smo na ovaj datum') }}</h2>
            <p class="mb-4 text-xs text-muted">{{ __('Iz istorije emitovanja ExYu Radija.') }}</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($played as $year => $list)
                    <div class="card p-4"><p class="font-display text-2xl text-accent">{{ $year }}</p>
                        <ul class="mt-2 space-y-1 text-sm">@foreach ($list as $h)<li class="text-silver"><span class="text-cream">{{ $h->track_title }}</span> – {{ $h->artist_name }}</li>@endforeach</ul></div>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.site>

<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Decenija') }}</p>
        <h1 class="section-title !text-[clamp(3rem,8vw,6.5rem)]">{{ $decade }}<span class="text-accent">-e</span></h1>
        <p class="mt-2 max-w-2xl text-muted">{{ $title }}</p>

        @if ($empty)
            <x-empty-state class="mt-10" :text="__('Za ovu deceniju još nema podataka u arhivi i enciklopediji.')" />
        @endif

        @if ($albums->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Albumi') }}</h2>
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($albums as $al)
                    <a href="{{ $al->url() }}" wire:navigate class="group"><div class="aspect-square overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">@endif</div>
                        <p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p><p class="truncate text-xs text-muted">{{ $al->artist?->name }} · {{ $al->release_year }}</p></a>
                @endforeach
            </div>
        @endif

        <div class="mt-14 grid gap-10 lg:grid-cols-2">
            @if ($topTracks->isNotEmpty())
                <div>
                    <h2 class="mb-2 font-display text-3xl text-cream">{{ __('Najviše emitovano na ExYu Radiju') }}</h2>
                    <p class="mb-4 text-xs text-muted">{{ __('Pesme iz ove decenije prema stvarnoj istoriji emitovanja.') }}</p>
                    <ol class="card divide-y divide-line">
                        @foreach ($topTracks as $i => $t)<li class="flex items-center gap-3 p-3 text-sm"><span class="w-6 font-mono text-xs text-muted">{{ $i + 1 }}</span><span class="flex-1"><span class="font-semibold text-cream">{{ $t->title }}</span> <span class="text-muted">– {{ $t->artist?->name }}</span></span><span class="text-xs text-muted">{{ $t->release_year }}</span></li>@endforeach
                    </ol>
                </div>
            @endif
            @if ($artists->isNotEmpty())
                <div>
                    <h2 class="mb-4 font-display text-3xl text-cream">{{ __('Aktivni izvođači') }}</h2>
                    <div class="flex flex-wrap gap-2">@foreach ($artists as $a)<a href="{{ $a->url() }}" wire:navigate class="chip text-silver hover:text-accent">{{ $a->name }}</a>@endforeach</div>
                </div>
            @endif
        </div>

        @if ($editions->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Festivali') }}</h2>
            <ul class="card divide-y divide-line">
                @foreach ($editions as $ed)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 p-3 text-sm"><span class="w-12 font-semibold text-accent">{{ $ed->year }}</span><a href="{{ $ed->festival->url() }}" wire:navigate class="text-cream hover:text-accent">{{ $ed->festival->name }}</a>
                        @foreach ($ed->performances as $w)<span class="text-silver">{{ __('Pobednik') }}: {{ $w->artist?->name }}@if($w->songTitle()) – „{{ $w->songTitle() }}“@endif</span>@endforeach</li>
                @endforeach
            </ul>
        @endif

        @if ($events->isNotEmpty())
            <x-section-header class="mt-14" :title="__('Događaji')" :link="lroute('timeline').'?decade='.$decade" :linkText="__('Vremenska linija')" />
            <div class="grid gap-5 md:grid-cols-2">@foreach ($events as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach</div>
        @endif

        @if ($archive->isNotEmpty())
            <x-section-header class="mt-14" :title="__('Iz retro arhive')" :link="lroute('retro_archive').'?decade='.$decade" />
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($archive as $it)<figure class="card overflow-hidden"><img src="{{ $it->media->url(isset($it->media->variants['small']) ? 'small' : null) }}" alt="{{ $it->t('title') }}" class="aspect-square w-full object-cover" loading="lazy"><figcaption class="truncate p-2 text-xs text-muted">{{ $it->t('title') }}</figcaption></figure>@endforeach
            </div>
        @endif

        @if ($quizzes->isNotEmpty())
            <h2 class="mt-14 mb-4 font-display text-3xl text-cream">{{ __('Kviz za ovu deceniju') }}</h2>
            <div class="flex flex-wrap gap-3">@foreach ($quizzes as $q)<a href="{{ $q->url() }}" wire:navigate class="btn btn-primary px-5 py-2 text-sm">{{ $q->t('title') }} →</a>@endforeach</div>
        @endif
    </section>
</x-layouts.site>

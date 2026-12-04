<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <div class="flex flex-wrap items-start gap-6">
            @if ($festival->logo)<img src="{{ $festival->logo->url(isset($festival->logo->variants['small']) ? 'small' : null) }}" alt="{{ $festival->name }}" class="h-24 w-24 rounded-2xl border border-line bg-surface-2 object-contain p-2">@endif
            <div class="min-w-0 flex-1">
                <p class="section-kicker mb-3">{{ __('Festival') }}</p>
                <h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ $festival->name }}</h1>
                <p class="mt-2 text-sm text-muted">{{ collect([$festival->city ?: $festival->place?->name, $festival->country, $festival->first_year ? $festival->first_year.'–'.($festival->last_year ?: '') : null])->filter()->implode(' · ') }}</p>
                @if ($festival->website)<a href="{{ $festival->website }}" target="_blank" rel="noopener nofollow" class="btn btn-ghost mt-4 px-4 py-2 text-xs">{{ __('Zvanični sajt') }} ↗</a>@endif
            </div>
        </div>
        @if ($festival->t('description'))<div class="prose-exyu mt-8 max-w-3xl">{!! $festival->t('description') !!}</div>@endif

        <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Izdanja') }}</h2>
        @if ($festival->editions->isEmpty())
            <x-empty-state :text="__('Izdanja ovog festivala još nisu uneta.')" />
        @else
            <div class="space-y-5">
                @foreach ($festival->editions->sortByDesc('year') as $ed)
                    <article class="card grid gap-5 p-5 md:grid-cols-[140px_1fr]">
                        <div>
                            <p class="font-display text-5xl text-accent">{{ $ed->year }}</p>
                            <p class="text-xs text-muted">{{ collect([$ed->starts_on?->format('d.m.Y.'), $ed->venue])->filter()->implode(' · ') }}</p>
                            @if ($ed->poster)<img src="{{ $ed->poster->url(isset($ed->poster->variants['small']) ? 'small' : null) }}" alt="{{ __('Plakat') }} {{ $ed->label() }}" class="mt-3 w-full rounded-lg border border-line" loading="lazy">@endif
                        </div>
                        <div>
                            @if ($ed->t('notes'))<p class="mb-3 text-sm text-silver">{{ $ed->t('notes') }}</p>@endif
                            @if ($ed->performances->isEmpty())
                                <p class="text-sm text-muted">{{ __('Nastupi još nisu uneti.') }}</p>
                            @else
                                <ol class="divide-y divide-line text-sm">
                                    @foreach ($ed->performances as $p)
                                        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
                                            <span class="w-8 font-mono text-xs {{ $p->placement === 1 ? 'text-accent' : 'text-muted' }}">{{ $p->placement ? $p->placement.'.' : '–' }}</span>
                                            <a href="{{ $p->artist->url() }}" wire:navigate class="font-semibold text-cream hover:text-accent">{{ $p->artist->name }}</a>
                                            @if ($p->songTitle())<span class="text-silver">„{{ $p->songTitle() }}“</span>@endif
                                            @if ($p->award)<span class="chip text-gold">{{ $p->award }}</span>@endif
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($events->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Iz istorije') }}</h2>
            <div class="grid gap-5 md:grid-cols-2">@foreach ($events as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach</div>
        @endif
    </section>
</x-layouts.site>

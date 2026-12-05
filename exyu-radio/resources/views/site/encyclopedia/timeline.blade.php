<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Godinu po godinu') }}</p>
        <h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ __('Vremenska linija') }} <span class="text-accent">{{ $decade }}-e</span></h1>
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Decenija') }}">
            @foreach (range(1950, 2020, 10) as $d)
                <a href="{{ lroute('timeline') }}?decade={{ $d }}" wire:navigate @class(['chip', '!border-accent text-accent' => $d === $decade, 'text-muted' => ! in_array($d, $decades, true) && $d !== $decade, 'text-silver hover:text-cream' => in_array($d, $decades, true) && $d !== $decade])>{{ $d }}-e</a>
            @endforeach
        </nav>

        @if (! $years)
            <x-empty-state class="mt-10" :text="__('Za ovu deceniju još nema unetih događaja, albuma sa godinom izdanja ni festivala.')" />
        @else
            <ol class="relative mt-12 space-y-10 border-l border-line pl-6 sm:pl-10">
                @foreach ($years as $year => $items)
                    <li id="y{{ $year }}" class="scroll-mt-28">
                        <span class="absolute -left-[7px] mt-3 h-3.5 w-3.5 rounded-full border-2 border-accent bg-[var(--c-bg,#111)]" aria-hidden="true"></span>
                        <h2 class="font-display text-5xl text-cream">{{ $year }}</h2>
                        <ul class="mt-4 grid gap-3 md:grid-cols-2">
                            @foreach ($items as $row)
                                @php $it = $row['item']; @endphp
                                <li class="card flex gap-4 p-4">
                                    @if ($row['kind'] === 'event')
                                        <span class="chip h-fit shrink-0 text-accent">{{ $it->event_month ? $it->dateLabel() : __('Događaj') }}</span>
                                        <div class="min-w-0"><p class="font-semibold text-cream">{{ $it->t('title') }}</p>
                                            @if ($it->t('body'))<p class="mt-1 line-clamp-3 text-sm text-silver">{{ $it->t('body') }}</p>@endif
                                            <p class="mt-1 text-[11px] text-muted">@if($it->artist)<a href="{{ $it->artist->url() }}" wire:navigate class="text-accent">{{ $it->artist->name }}</a> · @endif{{ __('Izvor') }}: {{ $it->source }}</p></div>
                                    @elseif ($row['kind'] === 'album')
                                        <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-surface-2">@if($it->cover)<img src="{{ $it->cover->url(isset($it->cover->variants['small']) ? 'small' : null) }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                                        <div class="min-w-0"><p class="text-[11px] uppercase tracking-widest text-muted">{{ __('Album') }}</p>
                                            <a href="{{ $it->url() }}" wire:navigate class="font-semibold text-cream hover:text-accent">{{ $it->title }}</a>
                                            <p class="text-sm text-silver">{{ $it->artist?->name }}@if($it->labelName()) · {{ $it->labelName() }}@endif</p></div>
                                    @else
                                        <span class="chip h-fit shrink-0 text-gold">{{ __('Festival') }}</span>
                                        <div class="min-w-0"><a href="{{ $it->festival->url() }}" wire:navigate class="font-semibold text-cream hover:text-accent">{{ $it->label() }}</a>
                                            @foreach ($it->performances as $w)<p class="text-sm text-silver">{{ __('Pobednik') }}: {{ $w->artist?->name }}@if($w->songTitle()) – „{{ $w->songTitle() }}“@endif</p>@endforeach</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-layouts.site>

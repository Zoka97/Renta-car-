<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Baza ExYu muzike') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('ExYu muzička enciklopedija') }}</h1>
        <dl class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ([[__('Izvođača u arhivi'), $counts['artists'], lroute('archive').'?in=artists'], [__('Bendova sa sastavom'), $counts['bands'], null], [__('Istorijskih događaja'), $counts['events'], lroute('timeline')], [__('Mesta na mapi'), $counts['places'], lroute('map')]] as [$l, $n, $u])
                <div class="card p-5"><dt class="text-xs uppercase tracking-widest text-muted">{{ $l }}</dt><dd class="mt-1 font-display text-4xl text-cream">@if($u)<a href="{{ $u }}" wire:navigate class="hover:text-accent">{{ $n }}</a>@else{{ $n }}@endif</dd></div>
            @endforeach
        </dl>

        @if ($decades)
            <h2 class="mt-14 mb-4 font-display text-3xl text-cream">{{ __('Decenije') }}</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($decades as $d)
                    <a href="{{ module_enabled('retro_features') ? lroute('decade', ['decade' => $d]) : lroute('timeline').'?decade='.$d }}" wire:navigate class="btn btn-ghost px-5 py-2 font-display text-xl">{{ $d }}-e</a>
                @endforeach
            </div>
        @endif

        <div class="mt-14 grid gap-10 lg:grid-cols-2">
            <div>
                <h2 class="mb-4 font-display text-3xl text-cream">{{ __('Izdavačke kuće') }}</h2>
                @if ($labels->isEmpty())<x-empty-state :text="__('Izdavačke kuće još nisu unete.')" />@else
                <ul class="card divide-y divide-line">
                    @foreach ($labels as $l)
                        <li><a href="{{ $l->url() }}" wire:navigate class="flex items-center gap-3 p-3 text-sm hover:bg-white/5"><span class="flex-1 font-semibold text-cream">{{ $l->name }}</span><span class="text-muted">{{ collect([$l->city, $l->founded_year])->filter()->implode(' · ') }}</span><span class="w-20 text-right text-xs text-muted">{{ trans_choice(':count album|:count albuma|:count albuma', $l->albums_count) }}</span></a></li>
                    @endforeach
                </ul>@endif
            </div>
            <div>
                <h2 class="mb-4 font-display text-3xl text-cream">{{ __('Festivali') }}</h2>
                @if ($festivals->isEmpty())<x-empty-state :text="__('Festivali još nisu uneti.')" />@else
                <ul class="card divide-y divide-line">
                    @foreach ($festivals as $f)
                        <li><a href="{{ $f->url() }}" wire:navigate class="flex items-center gap-3 p-3 text-sm hover:bg-white/5"><span class="flex-1 font-semibold text-cream">{{ $f->name }}</span><span class="text-muted">{{ collect([$f->city, $f->first_year ? $f->first_year.'–'.($f->last_year ?: '') : null])->filter()->implode(' · ') }}</span></a></li>
                    @endforeach
                </ul>@endif
            </div>
        </div>

        @if ($events->isNotEmpty())
            <x-section-header class="mt-14" :title="__('Iz istorije')" :link="lroute('timeline')" :linkText="__('Vremenska linija')" />
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($events as $e)@include('site.encyclopedia.event-card', ['e' => $e])@endforeach
            </div>
        @endif
    </section>
</x-layouts.site>

<x-layouts.site>
    <section class="container-x py-10">
        <div class="grid gap-8 md:grid-cols-[260px_1fr]">
            <div class="aspect-square overflow-hidden rounded-3xl border border-line bg-surface-2">
                @if ($artist->image)<img src="{{ $artist->image->url(isset($artist->image->variants['medium']) ? 'medium' : null) }}" alt="{{ $artist->name }}" class="h-full w-full object-cover">@endif
            </div>
            <div>
                <p class="section-kicker mb-3">{{ __('Izvođač') }}</p>
                <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ $artist->name }}</h1>
                <p class="mt-2 text-sm text-muted">{{ collect([$artist->city, $artist->country])->filter()->implode(', ') }} @if($artist->active_from) · {{ $artist->active_from }}–{{ $artist->active_to ?: __('danas') }}@endif</p>
                @if ($artist->t('bio'))<div class="prose-exyu mt-6">{!! nl2br(e($artist->t('bio'))) !!}</div>@endif
                @if ($artist->website)<a href="{{ $artist->website }}" target="_blank" rel="noopener nofollow" class="btn btn-ghost mt-6 px-4 py-2 text-xs">{{ __('Zvanični sajt') }} ↗</a>@endif
            </div>
        </div>
        @if ($artist->albums->isNotEmpty())
            <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Albumi') }}</h2>
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($artist->albums as $al)
                    <a href="{{ $al->url() }}" wire:navigate class="group"><div class="aspect-square overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover" loading="lazy">@endif</div><p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p><p class="text-xs text-muted">{{ $al->release_year }}</p></a>
                @endforeach
            </div>
        @endif
        <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Pesme') }}</h2>
        @if ($artist->tracks->isEmpty())<x-empty-state :text="__('Još nema pesama ovog izvođača u arhivi.')" />@else
        <ul class="card divide-y divide-line">
            @foreach ($artist->tracks->sortBy('title') as $t)
                <li class="flex items-center gap-4 p-3 text-sm"><span class="flex-1 font-semibold text-cream">{{ $t->title }}</span><span class="text-muted">{{ $t->album?->title }}</span><span class="w-12 text-right text-muted">{{ $t->release_year }}</span><span class="w-12 text-right font-mono text-xs text-muted">{{ $t->durationLabel() }}</span></li>
            @endforeach
        </ul>@endif
    </section>
</x-layouts.site>

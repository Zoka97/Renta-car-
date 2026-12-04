<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <div class="flex flex-wrap items-start gap-6">
            @if ($label->logo)<img src="{{ $label->logo->url(isset($label->logo->variants['small']) ? 'small' : null) }}" alt="{{ $label->name }}" class="h-24 w-24 rounded-2xl border border-line bg-surface-2 object-contain p-2">@endif
            <div class="min-w-0 flex-1">
                <p class="section-kicker mb-3">{{ __('Izdavačka kuća') }}</p>
                <h1 class="section-title !text-[clamp(2.6rem,6vw,4.5rem)]">{{ $label->name }}</h1>
                <p class="mt-2 text-sm text-muted">{{ collect([$label->city, $label->country, $label->founded_year ? $label->founded_year.'–'.($label->defunct_year ?: '') : null])->filter()->implode(' · ') }}</p>
                @if ($label->website)<a href="{{ $label->website }}" target="_blank" rel="noopener nofollow" class="btn btn-ghost mt-4 px-4 py-2 text-xs">{{ __('Zvanični sajt') }} ↗</a>@endif
            </div>
        </div>
        @if ($label->t('description'))<div class="prose-exyu mt-8 max-w-3xl">{!! $label->t('description') !!}</div>@endif

        <h2 class="mt-14 mb-6 font-display text-4xl text-cream">{{ __('Izdanja') }}</h2>
        @if ($label->albums->isEmpty())
            <x-empty-state :text="__('U arhivi još nema albuma povezanih sa ovom izdavačkom kućom.')" />
        @else
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($label->albums as $al)
                    <a href="{{ $al->url() }}" wire:navigate class="group"><div class="aspect-square overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover" loading="lazy">@endif</div>
                        <p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p><p class="truncate text-xs text-muted">{{ $al->artist?->name }} · {{ $al->release_year }}@if($al->catalog_no) · {{ $al->catalog_no }}@endif</p></a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.site>

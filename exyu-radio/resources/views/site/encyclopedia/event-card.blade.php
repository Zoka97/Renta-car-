<article class="card p-5">
    <p class="font-display text-2xl text-accent">{{ $e->dateLabel() }}</p>
    <h3 class="mt-1 text-lg font-semibold text-cream">{{ $e->t('title') }}</h3>
    @if ($e->t('body'))<p class="mt-2 text-sm leading-6 text-silver">{{ $e->t('body') }}</p>@endif
    <p class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-xs">
        @if ($e->artist)<a href="{{ $e->artist->url() }}" wire:navigate class="text-accent hover:underline">{{ $e->artist->name }}</a>@endif
        @if ($e->album)<a href="{{ $e->album->url() }}" wire:navigate class="text-accent hover:underline">{{ $e->album->title }}</a>@endif
        @if ($e->festival)<a href="{{ $e->festival->url() }}" wire:navigate class="text-accent hover:underline">{{ $e->festival->name }}</a>@endif
    </p>
    @if ($e->source)<p class="mt-2 text-[11px] text-muted">{{ __('Izvor') }}: @if($e->source_url)<a href="{{ $e->source_url }}" target="_blank" rel="noopener nofollow" class="underline">{{ $e->source }}</a>@else{{ $e->source }}@endif</p>@endif
</article>

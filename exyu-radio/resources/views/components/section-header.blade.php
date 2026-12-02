@props(['kicker' => null, 'title' => null, 'subtitle' => null, 'link' => null, 'linkText' => null])
<div {{ $attributes->merge(['class' => 'mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        @if ($kicker)<p class="section-kicker mb-3">{{ $kicker }}</p>@endif
        @if ($title)<h2 class="section-title">{{ $title }}</h2>@endif
        @if ($subtitle)<p class="mt-2 max-w-2xl text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if ($link)<a href="{{ $link }}" wire:navigate class="btn btn-ghost shrink-0 px-4 py-2 text-xs">{{ $linkText ?? __('Pogledaj sve') }} →</a>@endif
</div>

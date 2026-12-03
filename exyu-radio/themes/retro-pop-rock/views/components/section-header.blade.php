{{-- Retro Pop & Rock: section headers styled as concert-poster headlines (overrides components/section-header). --}}
@props(['kicker' => null, 'title' => null, 'subtitle' => null, 'link' => null, 'linkText' => null])
<div {{ $attributes->merge(['class' => 'rt-head mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="relative">
        @if ($kicker)<p class="section-kicker mb-3">{{ $kicker }}</p>@endif
        @if ($title)<h2 class="section-title">{{ $title }}</h2>@endif
        <span class="rt-head-rule" aria-hidden="true"></span>
        @if ($subtitle)<p class="mt-3 max-w-2xl text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if ($link)<a href="{{ $link }}" wire:navigate class="btn btn-accent shrink-0 px-5 py-2 text-xs">{{ $linkText ?? __('Pogledaj sve') }} →</a>@endif
</div>

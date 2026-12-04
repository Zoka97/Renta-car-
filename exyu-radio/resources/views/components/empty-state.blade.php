@props(['text', 'icon' => 'cassette'])
<div {{ $attributes->merge(['class' => 'card flex flex-col items-center justify-center gap-3 px-6 py-12 text-center']) }}>
    <svg class="h-10 w-14 opacity-50" viewBox="0 0 100 63" aria-hidden="true"><rect x="1" y="1" width="98" height="61" rx="8" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="32" cy="30" r="8" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="68" cy="30" r="8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M28 62l4-12h36l4 12" fill="none" stroke="currentColor" stroke-width="2"/></svg>
    <p class="max-w-md text-sm text-muted">{{ $text }}</p>
    {{ $slot }}
</div>

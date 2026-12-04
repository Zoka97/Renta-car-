<x-layouts.site>
    <section class="container-x max-w-4xl py-10">
        <p class="section-kicker mb-3">{{ __('Arhiva top liste') }}</p>
        <h1 class="section-title">{{ $label }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Ukupno glasova') }}: {{ $snapshot->total_votes }}</p>
        <ol class="mt-8 grid gap-2">
            @forelse ($snapshot->entries as $e)
                <li class="card flex items-center gap-4 p-3"><span class="w-10 text-center font-display text-3xl {{ $e->position <= 3 ? 'text-accent' : 'text-silver' }}">{{ $e->position }}</span><span class="flex-1 text-cream">{{ $e->track ? $e->track->label() : $e->label }}</span>@if(setting('chart.show_votes', true))<span class="chip text-xs">{{ $e->votes }}</span>@endif</li>
            @empty
                <x-empty-state :text="__('U ovom periodu nije bilo glasova.')" />
            @endforelse
        </ol>
        <a href="{{ lroute('chart') }}" wire:navigate class="btn btn-ghost mt-8">← {{ __('Aktuelna lista') }}</a>
    </section>
</x-layouts.site>

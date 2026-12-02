<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Vaši glasovi') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('ExYu Top lista') }}</h1>
        <p class="mt-3 max-w-2xl text-sm text-muted">{{ __('Svake nedelje možete dati do :n glasova, po jedan za svaku pesmu. Rezultati se zaključuju na kraju nedelje i meseca.', ['n' => setting('chart.votes_per_week', 5)]) }}</p>
        <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_300px]">
            <livewire:chart-vote />
            <aside class="space-y-6">
                <div class="card p-5">
                    <h2 class="panel-label mb-4">{{ __('Arhiva rezultata') }}</h2>
                    @if ($history->isEmpty())<p class="text-sm text-muted">{{ __('Prva zaključena lista biće objavljena po isteku nedelje.') }}</p>@endif
                    @foreach (['weekly' => __('Nedeljne'), 'monthly' => __('Mesečne')] as $type => $label)
                        @if (isset($history[$type]))
                            <p class="mt-3 mb-2 text-xs text-silver">{{ $label }}</p>
                            <ul class="flex flex-wrap gap-2">@foreach ($history[$type] as $snap)<li><a href="{{ lroute('chart.archive', ['type' => $type, 'period' => $snap->period_key]) }}" wire:navigate class="chip hover:border-accent">{{ $snap->period_key }}</a></li>@endforeach</ul>
                        @endif
                    @endforeach
                </div>
                <x-ad-slot placement="sidebar" />
            </aside>
        </div>
    </section>
</x-layouts.site>

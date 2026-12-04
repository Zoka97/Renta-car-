<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Vaš izbor') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Muzičke želje') }}</h1>
        <div class="mt-10 grid gap-10 lg:grid-cols-[1.3fr_1fr]">
            <div class="card p-6"><livewire:request-form /></div>
            <aside class="space-y-6">
                <div class="card p-5">
                    <h2 class="panel-label mb-4">{{ __('Nedavno ispunjene želje') }}</h2>
                    @forelse ($fulfilled as $r)
                        <div class="border-b border-line py-3 last:border-0"><p class="text-sm text-cream">♪ {{ $r->artist_name }} – {{ $r->track_title }}</p><p class="text-xs text-muted">{{ $r->name }}@if($r->dedicated_to) → {{ $r->dedicated_to }}@endif · {{ $r->fulfilled_at?->diffForHumans() }}</p></div>
                    @empty
                        <p class="text-sm text-muted">{{ __('Ovde će se pojaviti želje koje su emitovane.') }}</p>
                    @endforelse
                </div>
                <x-ad-slot placement="sidebar" />
            </aside>
        </div>
    </section>
</x-layouts.site>

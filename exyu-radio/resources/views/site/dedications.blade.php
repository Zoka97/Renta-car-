<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Zajednica') }}</p>
        <div class="flex flex-wrap items-end gap-4">
            <h1 class="section-title flex-1 !text-[clamp(2.4rem,5vw,4rem)]">{{ __('Posvete') }}</h1>
            @if (module_enabled('live_feed'))<a href="{{ lroute('messages') }}" class="btn btn-accent px-5 py-2.5">{{ __('Pošalji posvetu') }}</a>@endif
        </div>
        @include('site.partials.sponsor', ['sponsor' => $sponsor])
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($items as $m)
                <article class="card p-5">
                    <p class="text-xs uppercase tracking-widest text-accent">{{ __('Za') }}: {{ $m->dedicated_to }}</p>
                    <p class="mt-3 whitespace-pre-line text-silver">{{ $m->message }}</p>
                    <p class="mt-4 text-xs text-muted">— {{ $m->name }}{{ $m->city ? ', '.$m->city : '' }} · {{ $m->published_at?->format('d.m.Y') }}</p>
                </article>
            @empty
                <p class="text-muted sm:col-span-2 lg:col-span-3">{{ __('Još nema objavljenih posveta.') }}</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    </section>
</x-layouts.site>

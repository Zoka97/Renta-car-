<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Uživo') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Poruke slušalaca') }}</h1>
        <div class="mt-10 grid gap-10 lg:grid-cols-[1.3fr_1fr]">
            <livewire:live-feed :limit="24" />
            <aside class="card h-fit p-6 lg:sticky lg:top-24">
                <h2 class="font-display text-3xl text-cream">{{ __('Pošaljite pozdrav, poruku ili posvetu') }}</h2>
                <p class="mb-5 mt-1 text-sm text-muted">{{ __('Poruke se objavljuju nakon odobrenja moderatora.') }}</p>
                <livewire:message-form />
            </aside>
        </div>
    </section>
</x-layouts.site>

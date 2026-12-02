<section class="relative overflow-hidden pt-6 pb-14 sm:pt-10" aria-labelledby="hero-title">
    <div class="pointer-events-none absolute inset-0 -z-0">
        <div class="absolute -top-40 left-1/2 h-[520px] w-[900px] -translate-x-1/2 rounded-full bg-accent/10 blur-3xl"></div>
        <div class="absolute top-40 -right-40 h-[380px] w-[380px] rounded-full bg-teal/10 blur-3xl"></div>
    </div>
    <div class="container-x relative">
        <div class="mb-8 grid items-end gap-6 lg:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="section-kicker mb-4">{{ $section->t('title') ?: __('Slušajte uživo') }}</p>
                <h1 id="hero-title" class="font-display text-[clamp(3.2rem,9vw,7.5rem)] leading-[.85] text-cream">
                    {{ setting('site.name', 'EXYU RADIO') }}
                </h1>
                <p class="mt-4 font-panel text-xs tracking-[.3em] text-accent uppercase sm:text-sm">{{ tsetting('site.tagline') }}</p>
            </div>
            <p class="max-w-lg text-sm leading-7 text-muted lg:justify-self-end">{{ $section->t('subtitle') ?: tsetting('site.about_short') }}</p>
        </div>
        <x-deck :show="(array) $section->settings" />
    </div>
</section>

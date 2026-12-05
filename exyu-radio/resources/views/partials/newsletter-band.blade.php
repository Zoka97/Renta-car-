{{-- 2.7.8: newsletter band across the full width, just above the footer (Podešavanja → Pravni podaci i footer → „Newsletter iznad footera“). --}}
@php
    $nl = \App\Models\HomeSection::where('type', 'newsletter')->first();
    $title = $nl?->t('title') ?: __('Budite u toku');
    $sub = $nl?->t('subtitle') ?: __('Prijavite se na ExYu Radio newsletter');
@endphp
<section class="newsletter-band relative z-10 overflow-hidden border-t border-line" data-footer-newsletter aria-labelledby="nl-band-title">
    <div class="container-x grid items-center gap-6 py-10 lg:grid-cols-12 lg:gap-10 lg:py-12">
        <div class="lg:col-span-4">
            <p class="section-kicker mb-2">Newsletter</p>
            <h2 id="nl-band-title" class="font-display text-[clamp(1.9rem,3vw,2.6rem)] leading-none text-cream">{{ $title }}</h2>
            <p class="mt-2 text-sm text-muted">{{ $sub }}</p>
        </div>
        <div class="lg:col-span-8">
            <livewire:newsletter-form uid="nl-band" :wide="true" />
        </div>
    </div>
</section>

{{-- 2.7.8: newsletter band across the full width, just above the footer (Podešavanja → Pravni podaci i footer → „Newsletter iznad footera“). --}}
@php
    $nl = \App\Models\HomeSection::where('type', 'newsletter')->first();
    $title = $nl?->t('title') ?: __('Budite u toku');
    $sub = $nl?->t('subtitle') ?: __('Prijavite se na ExYu Radio newsletter');
@endphp
<section class="newsletter-band relative z-10 overflow-hidden border-t border-line" data-footer-newsletter aria-labelledby="nl-band-title">
    <div class="container-x py-10 lg:py-12">
        <livewire:newsletter-form uid="nl-band" :wide="true" :title="$title" :subtitle="$sub" />
    </div>
</section>

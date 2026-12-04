@if (module_enabled('newsletter'))
<section class="container-x py-14">
    <div class="metal-brushed relative overflow-hidden rounded-3xl p-1">
        <div class="grid gap-6 rounded-[22px] bg-(--c-bar) p-8 md:grid-cols-2 md:p-10">
            <div>
                <p class="section-kicker mb-3">Newsletter</p>
                <h2 class="section-title">{{ $section->t('title') ?: __('Budite u toku') }}</h2>
                <p class="mt-3 text-sm text-muted">{{ $section->t('subtitle') }}</p>
            </div>
            <livewire:newsletter-form />
        </div>
    </div>
</section>
@endif

@if (module_enabled('live_feed'))
<section class="container-x py-14" aria-labelledby="lf-{{ $section->id }}">
    <x-section-header :kicker="__('Uživo')" :title="$section->t('title') ?: __('Live feed slušalaca')" :subtitle="$section->t('subtitle')" :link="lroute('messages')" :link-text="__('Sve poruke')" />
    <div class="grid gap-8 lg:grid-cols-[1.3fr_1fr]">
        <div class="max-h-[640px] overflow-y-auto pr-1"><livewire:live-feed :limit="(int) $section->setting('count', setting('moderation.feed_size', 12))" /></div>
        <div class="card h-fit p-6">
            <h3 class="font-display text-3xl text-cream">{{ __('Pošaljite pozdrav') }}</h3>
            <p class="mb-5 mt-1 text-sm text-muted">{{ __('Poruke se objavljuju nakon odobrenja moderatora.') }}</p>
            <livewire:message-form />
        </div>
    </div>
</section>
@endif

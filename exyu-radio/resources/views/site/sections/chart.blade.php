@if (module_enabled('chart'))
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle')" :title="$section->t('title') ?: __('Top lista')" :link="lroute('chart')" :link-text="__('Glasaj i pogledaj celu listu')" />
    <livewire:chart-vote :compact="true" :limit="(int) $section->setting('count', 10)" />
</section>
@endif

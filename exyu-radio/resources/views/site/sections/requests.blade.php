@if (module_enabled('requests'))
<section class="container-x py-14" aria-labelledby="rq-{{ $section->id }}">
    <div class="grid gap-8 lg:grid-cols-[1fr_1.3fr]">
        <div>
            <x-section-header :kicker="__('Vaš izbor')" :title="$section->t('title') ?: __('Muzičke želje')" :subtitle="$section->t('subtitle')" class="!mb-6" />
            <div class="prose-exyu text-sm">{!! app(\App\Services\HtmlSanitizer::class)->clean($section->t('content')['html'] ?? '') !!}</div>
            <ul class="mt-6 space-y-3 text-sm text-silver">
                <li class="flex gap-3"><span class="led led-teal mt-1.5"></span>{{ __('Pronađite pesmu u arhivi ili upišite izvođača i naziv.') }}</li>
                <li class="flex gap-3"><span class="led led-teal mt-1.5"></span>{{ __('Dodajte posvetu i poruku za nekoga posebnog.') }}</li>
                <li class="flex gap-3"><span class="led led-teal mt-1.5"></span>{{ __('Urednik pregleda želju i uvrštava je u program.') }}</li>
            </ul>
        </div>
        <div class="card p-6"><livewire:request-form :compact="false" /></div>
    </div>
</section>
@endif

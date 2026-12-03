@if (module_enabled('requests'))
<section class="request-section container-x py-14">
    <div class="request-box card grid gap-8 p-6 sm:p-10 lg:grid-cols-[1fr_1.2fr]">
        <div>
            <p class="section-kicker mb-3">{{ $section->t('subtitle') ?: __('Vaša pesma u našem programu') }}</p>
            <h2 class="section-title">{{ $section->t('title') ?: __('Pošalji muzičku želju') }}</h2>
            <p class="mt-4 text-silver">{{ __('Pretražite našu muzičku biblioteku i pošaljite želju. Pesmu tražimo u bazi, proveravamo da li je dostupna za emitovanje i javljamo vam status.') }}</p>
            @unless ($section->setting('show_form', true))
                <a href="{{ lroute('requests') }}" class="btn btn-accent mt-6">{{ __('Pošalji želju') }}</a>
            @endunless
        </div>
        @if ($section->setting('show_form', true))
            <div><livewire:request-form :compact="true" /></div>
        @endif
    </div>
</section>
@endif

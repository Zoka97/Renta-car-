<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Pišite nam') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Kontakt') }}</h1>
        <div class="mt-10 grid gap-10 lg:grid-cols-[1.3fr_1fr]">
            <div class="card p-6"><livewire:contact-form /></div>
            <aside class="card h-fit space-y-4 p-6 text-sm">
                @if (setting('contact.email'))<p><span class="panel-label block">Email</span><a href="mailto:{{ setting('contact.email') }}" class="text-cream hover:text-accent">{{ setting('contact.email') }}</a></p>@endif
                @if (setting('contact.phone'))<p><span class="panel-label block">{{ __('Telefon') }}</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact.phone')) }}" class="text-cream hover:text-accent">{{ setting('contact.phone') }}</a></p>@endif
                @if (setting('contact.ads_email'))<p><span class="panel-label block">{{ __('Oglašavanje') }}</span><a href="mailto:{{ setting('contact.ads_email') }}" class="text-cream hover:text-accent">{{ setting('contact.ads_email') }}</a></p>@endif
                @if (tsetting('contact.address'))<p><span class="panel-label block">{{ __('Lokacija') }}</span><span class="text-cream">{{ tsetting('contact.address') }}</span></p>@endif
                <p class="text-muted">{{ __('Za muzičke želje i pozdrave koristite posebne forme na sajtu.') }}</p>
                <div class="flex flex-wrap gap-2"><a href="{{ lroute('requests') }}" wire:navigate class="btn btn-ghost px-3 py-2 text-xs">{{ __('Muzičke želje') }}</a><a href="{{ lroute('messages') }}" wire:navigate class="btn btn-ghost px-3 py-2 text-xs">{{ __('Poruke') }}</a></div>
            </aside>
        </div>
    </section>
</x-layouts.site>

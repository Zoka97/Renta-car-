<x-layouts.site>
    <section class="container-x max-w-3xl py-20 text-center">
        <p class="font-display text-[9rem] leading-none text-accent">404</p>
        <h1 class="section-title mt-2">{{ __('Ova traka je prazna') }}</h1>
        <p class="mt-4 text-silver">{{ __('Stranica koju tražite ne postoji ili je premeštena.') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ lroute('home') }}" class="btn btn-accent">{{ __('Početna') }}</a>
            <a href="{{ lroute('search') }}" class="btn btn-ghost">{{ __('Pretraga') }}</a>
        </div>
    </section>
</x-layouts.site>

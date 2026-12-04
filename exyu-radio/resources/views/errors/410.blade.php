<x-layouts.site>
    <section class="container-x max-w-3xl py-20 text-center">
        <p class="font-display text-[9rem] leading-none text-accent">410</p>
        <h1 class="section-title mt-2">{{ __('Ovaj članak je uklonjen') }}</h1>
        <p class="mt-4 text-silver">{{ __('Članak više nije dostupan na sajtu. Pogledajte najnovije priče u Magazinu.') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ lroute('magazine') }}" class="btn btn-accent">{{ __('Magazin') }}</a>
            <a href="{{ lroute('home') }}" class="btn btn-ghost">{{ __('Početna') }}</a>
        </div>
    </section>
</x-layouts.site>

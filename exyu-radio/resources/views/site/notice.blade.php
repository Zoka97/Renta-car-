<x-layouts.site>
    <section class="container-x max-w-2xl py-20 text-center">
        <h1 class="section-title">{{ $title }}</h1>
        <p class="mt-4 text-silver">{{ $text }}</p>
        <a href="{{ lroute('home') }}" class="btn btn-accent mt-8">{{ __('Početna') }}</a>
        @isset($unsubscribe)<p class="mt-6 text-xs text-muted"><a href="{{ $unsubscribe }}" class="underline">{{ __('Odjava sa newslettera') }}</a></p>@endisset
    </section>
</x-layouts.site>

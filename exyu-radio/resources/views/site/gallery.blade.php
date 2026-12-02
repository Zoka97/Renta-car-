<x-layouts.site>
    <section class="container-x py-10">
        <h1 class="section-title">{{ $gallery->t('title') }}</h1>
        @if ($gallery->t('description'))<p class="mt-3 max-w-2xl text-muted">{{ $gallery->t('description') }}</p>@endif
        <div class="mt-8">@include('site.partials.gallery-grid', ['items' => $gallery->media])</div>
    </section>
</x-layouts.site>

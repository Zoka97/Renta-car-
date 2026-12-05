@if (module_enabled('magazine'))
@php
    $articles = \App\Models\Article::visibleIn()->with('cover', 'categories')
        ->when($section->setting('category_id'), fn ($q, $c) => $q->whereHas('categories', fn ($w) => $w->whereKey($c)))
        ->latest('published_at')->take((int) $section->setting('count', 6))->get();
@endphp
@if ($articles->isNotEmpty() || ! request()->routeIs('*home'))
<section class="container-x py-14" data-magazine>
    <x-section-header :kicker="$section->t('subtitle') ?: __('Najnoviji članci')" :title="$section->t('title') ?: __('ExYu magazin')" :link="lroute('magazine')" />
    @if ($articles->isEmpty())
        <x-empty-state :text="__('Uskoro: priče o legendarnim izvođačima, kultnim albumima i koncertima.')" />
    @else
        {{-- 2.8.0: one large story + small ones; on a phone the small ones become a swipe row. --}}
        <div class="mag-mosaic grid gap-5 md:grid-cols-4 md:gap-4 lg:gap-5">
            @foreach ($articles as $i => $article)
                <x-article-card :article="$article" :large="$i === 0" class="{{ $i === 0 ? 'mag-lead md:col-span-2 md:row-span-2' : 'mag-small' }}" />
            @endforeach
        </div>
    @endif
</section>
@endif
@endif

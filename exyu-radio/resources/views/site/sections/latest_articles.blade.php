@if (module_enabled('magazine'))
@php
    $articles = \App\Models\Article::visibleIn()->with('cover', 'categories')
        ->when($section->setting('category_id'), fn ($q, $c) => $q->whereHas('categories', fn ($w) => $w->whereKey($c)))
        ->latest('published_at')->take((int) $section->setting('count', 6))->get();
@endphp
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Najnoviji članci')" :title="$section->t('title') ?: __('ExYu magazin')" :link="lroute('magazine')" />
    @if ($articles->isEmpty())
        <x-empty-state :text="__('Uskoro: priče o legendarnim izvođačima, kultnim albumima i koncertima.')" />
    @else
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($articles as $i => $article)
                <x-article-card :article="$article" :large="$i === 0" class="{{ $i === 0 ? 'md:col-span-2' : '' }}" />
            @endforeach
        </div>
    @endif
</section>
@endif

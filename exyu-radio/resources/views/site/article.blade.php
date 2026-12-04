<x-layouts.site>
    @if ($preview ?? false)
        <div class="sticky top-[72px] z-40 bg-teal px-4 py-2 text-center text-sm font-semibold text-black">{{ __('PREGLED – ova verzija možda još nije objavljena') }}</div>
    @endif
    <article class="pb-10">
        <header class="container-x max-w-4xl pt-8 pb-8 text-center">
            <div class="mb-4 flex flex-wrap justify-center gap-2">
                @foreach ($article->categories as $c)<a href="{{ $c->url() }}" wire:navigate class="chip border-accent/40 text-accent hover:bg-accent hover:text-black">{{ $c->t('name') }}</a>@endforeach
            </div>
            <h1 class="font-display text-[clamp(2.6rem,6vw,5rem)] leading-[.95] text-cream">{{ $article->t('title') }}</h1>
            @if ($article->t('excerpt'))<p class="mx-auto mt-5 max-w-2xl text-lg text-silver">{{ $article->t('excerpt') }}</p>@endif
            <p class="panel-label mt-6">
                @if ($article->author){{ $article->author->name }} · @endif{{ $article->published_at?->translatedFormat('d. F Y.') }} · {{ __(':m min čitanja', ['m' => $article->readingMinutes()]) }}
            </p>
        </header>
        @if ($article->cover)
            <figure class="container-x max-w-5xl">
                <img src="{{ $article->cover->url(isset($article->cover->variants['large']) ? 'large' : null) }}" @if($article->cover->srcset()) srcset="{{ $article->cover->srcset() }}" sizes="(max-width: 1024px) 100vw, 1024px" @endif alt="{{ $article->cover->altText() }}" class="w-full rounded-3xl border border-line" width="{{ $article->cover->width }}" height="{{ $article->cover->height }}">
                @if ($article->cover->t('caption'))<figcaption class="mt-2 text-center text-xs text-muted">{{ $article->cover->t('caption') }}</figcaption>@endif
            </figure>
        @endif
        <div class="container-x mt-10 grid max-w-6xl gap-10 lg:grid-cols-[1fr_300px]">
            <div>
                <div class="prose-exyu">{!! app(\App\Services\HtmlSanitizer::class)->clean($article->t('body')) !!}</div>
                @if ($article->gallery && $article->gallery->media->isNotEmpty())
                    <h2 class="mt-12 mb-4 font-display text-3xl text-cream">{{ $article->gallery->t('title') }}</h2>
                    @include('site.partials.gallery-grid', ['items' => $article->gallery->media])
                @endif
                @if ($article->tags->isNotEmpty())
                    <div class="mt-10 flex flex-wrap gap-2">@foreach ($article->tags as $t)<a href="{{ $t->url() }}" wire:navigate class="chip hover:border-accent">#{{ $t->t('name') }}</a>@endforeach</div>
                @endif
                <div class="mt-8 flex flex-wrap items-center gap-2 border-t border-line pt-6" x-data>
                    <span class="panel-label mr-2">{{ __('Podeli') }}</span>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($article->url()) }}">Facebook</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url={{ urlencode($article->url()) }}&text={{ urlencode($article->t('title')) }}">X</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($article->t('title').' '.$article->url()) }}">WhatsApp</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="viber://forward?text={{ urlencode($article->t('title').' '.$article->url()) }}">Viber</a>
                    <button type="button" class="btn btn-ghost px-3 py-2 text-xs" x-data="{ c: false }" @click="navigator.clipboard.writeText('{{ $article->url() }}'); c = true; setTimeout(() => c = false, 2000)" x-text="c ? '{{ __('Kopirano!') }}' : '{{ __('Kopiraj link') }}'">{{ __('Kopiraj link') }}</button>
                </div>
                <x-ad-slot placement="article" class="mt-10" />
                @if ($article->author && $article->author->bio)
                    <div class="card mt-10 flex gap-4 p-5">
                        @if ($article->author->avatar)<img src="{{ $article->author->avatar->url('thumb') }}" alt="{{ $article->author->name }}" class="h-14 w-14 rounded-full object-cover">@endif
                        <div><p class="panel-label">{{ __('Autor') }}</p><p class="font-semibold text-cream">{{ $article->author->name }}</p><p class="mt-1 text-sm text-muted">{{ $article->author->bio }}</p></div>
                    </div>
                @endif
                @include('site.partials.comments')
            </div>
            <aside class="space-y-8">
                <x-ad-slot placement="sidebar" />
                @if ($related->isNotEmpty())
                    <div>
                        <h2 class="panel-label mb-4">{{ __('Povezani članci') }}</h2>
                        <div class="space-y-4">@foreach ($related as $r)<x-article-card :article="$r" />@endforeach</div>
                    </div>
                @endif
            </aside>
        </div>
    </article>
</x-layouts.site>

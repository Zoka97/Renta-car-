<x-layouts.site>
    @php
        $cat = $article->categories->first();
        $cover = $article->cover ?: $cat?->image; // no photo → the category graphic, never a wrong photo
        $isCategoryImage = ! $article->cover && $cover;
        $shareUrl = $article->url();
        $shareTitle = (string) $article->t('title');
    @endphp
    @if ($preview ?? false)
        <div class="sticky top-[72px] z-40 bg-teal px-4 py-2 text-center text-sm font-semibold text-black">{{ __('PREGLED – ova verzija možda još nije objavljena') }}</div>
    @endif
    {{-- Reading progress --}}
    <div class="article-progress" x-data="{ p: 0 }" x-on:scroll.window.throttle.50ms="const a = document.getElementById('article-body'); if (a) { const r = a.getBoundingClientRect(); p = Math.max(0, Math.min(100, (-r.top + innerHeight * .3) / r.height * 100)); }" :style="`--p: ${p}%`" aria-hidden="true"></div>

    <article class="article-page pb-10" x-data="{ lb: null, open(e) { const img = e.target.closest('img'); if (img && img.closest('.article-zoom')) { this.lb = { src: img.dataset.full || img.currentSrc || img.src, alt: img.alt, cap: img.closest('figure')?.querySelector('figcaption')?.innerText || '' }; } } }" x-on:click="open($event)" x-on:keydown.escape.window="lb = null">
        <header class="container-x max-w-4xl pt-6 pb-6 text-center sm:pt-10 sm:pb-8">
            <div class="mb-4 flex flex-wrap justify-center gap-2">
                @foreach ($article->categories as $c)<a href="{{ $c->url() }}" wire:navigate class="chip border-accent/40 text-accent hover:bg-accent hover:text-black">{{ $c->t('name') }}</a>@endforeach
            </div>
            <h1 class="article-title font-display text-cream">{{ $article->t('title') }}</h1>
            @if ($article->t('excerpt'))<p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-silver sm:mt-5 sm:text-lg">{{ $article->t('excerpt') }}</p>@endif
            <div class="mt-5 flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-sm text-muted sm:mt-6">
                @if ($article->author)
                    <span class="inline-flex items-center gap-2">
                        @if ($article->author->avatar)<img src="{{ $article->author->avatar->url('thumb') }}" alt="" class="h-7 w-7 rounded-full object-cover">@endif
                        <span class="font-semibold text-cream">{{ $article->author->name }}</span>
                    </span><span aria-hidden="true">·</span>
                @endif
                <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->translatedFormat('d. F Y.') }}</time>
                <span aria-hidden="true">·</span>
                <span>{{ __(':m min čitanja', ['m' => $article->readingMinutes()]) }}</span>
            </div>
        </header>

        @if ($cover)
            <figure class="article-cover {{ $isCategoryImage ? 'is-category' : 'article-zoom' }}">
                <img src="{{ $cover->url(isset($cover->variants['large']) ? 'large' : null) }}" @if($cover->srcset()) srcset="{{ $cover->srcset() }}" sizes="(max-width: 1100px) 100vw, 1100px" @endif data-full="{{ $cover->url() }}"
                     alt="{{ $isCategoryImage ? '' : $cover->altText() }}" width="{{ $cover->width }}" height="{{ $cover->height }}" fetchpriority="high">
                @if (! $isCategoryImage && ($cover->t('caption') || $cover->credit))
                    <figcaption>
                        @if ($cover->t('caption')){{ $cover->t('caption') }}@endif
                        @if ($cover->credit)<span class="exyu-credit">{{ __('Foto:') }} {{ $cover->credit }}@if ($cover->source_url) <a href="{{ $cover->source_url }}" target="_blank" rel="noopener">{{ __('izvor') }}</a>@endif</span>@endif
                    </figcaption>
                @endif
            </figure>
        @else
            <div class="article-cover article-cover-fallback" aria-hidden="true"><span>{{ $cat?->t('name') ?? __('Magazin') }}</span></div>
        @endif

        <div class="container-x mt-8 grid max-w-6xl gap-10 sm:mt-10 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div class="min-w-0">
                <div id="article-body" class="prose-exyu article-zoom mx-auto max-w-[70ch]">{!! app(\App\Services\HtmlSanitizer::class)->clean($article->t('body')) !!}</div>
                @if ($article->gallery && $article->gallery->media->isNotEmpty())
                    <h2 class="mt-12 mb-4 font-display text-3xl text-cream">{{ $article->gallery->t('title') }}</h2>
                    @include('site.partials.gallery-grid', ['items' => $article->gallery->media])
                @endif
                @php $linkedArtists = module_enabled('music_archive') ? $article->linkedArtists()->with('image')->get() : collect(); @endphp
                @if ($linkedArtists->isNotEmpty())
                    <section class="mt-10" data-article-encyclopedia>
                        <h2 class="panel-label mb-3">{{ __('U enciklopediji') }}</h2>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($linkedArtists as $la)
                                <a href="{{ $la->url() }}" wire:navigate class="card flex items-center gap-3 px-3 py-2 hover:border-accent">
                                    @if ($la->image)<img src="{{ $la->image->url('thumb') }}" alt="" class="h-9 w-9 rounded-full object-cover" loading="lazy">@else<span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface-2 text-sm text-muted" aria-hidden="true">♪</span>@endif
                                    <span class="text-sm font-semibold text-cream">{{ $la->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
                @if ($article->tags->isNotEmpty())
                    <div class="mt-10 flex flex-wrap gap-2">@foreach ($article->tags as $t)<a href="{{ $t->url() }}" wire:navigate class="chip hover:border-accent">#{{ $t->t('name') }}</a>@endforeach</div>
                @endif
                <div class="mt-8 flex flex-wrap items-center gap-2 border-t border-line pt-6" data-share>
                    <span class="panel-label mr-2">{{ __('Podeli') }}</span>
                    <button type="button" class="btn btn-accent px-3 py-2 text-xs" x-data x-show="navigator.share" x-cloak @click="navigator.share({ title: @js($shareTitle), url: @js($shareUrl) }).catch(() => {})">{{ __('Podeli…') }}</button>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}">Facebook</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($shareTitle) }}">X</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($shareTitle.' '.$shareUrl) }}">WhatsApp</a>
                    <a class="btn btn-ghost px-3 py-2 text-xs" target="_blank" rel="noopener" href="viber://forward?text={{ urlencode($shareTitle.' '.$shareUrl) }}">Viber</a>
                    <button type="button" class="btn btn-ghost px-3 py-2 text-xs" x-data="{ c: false }" @click="navigator.clipboard.writeText(@js($shareUrl)); c = true; setTimeout(() => c = false, 2000)" x-text="c ? @js(__('Kopirano!')) : @js(__('Kopiraj link'))">{{ __('Kopiraj link') }}</button>
                </div>
                <x-ad-slot placement="article" class="mt-10" />
                @if ($article->author && $article->author->bio)
                    <div class="card mt-10 flex gap-4 p-5">
                        @if ($article->author->avatar)<img src="{{ $article->author->avatar->url('thumb') }}" alt="{{ $article->author->name }}" class="h-14 w-14 rounded-full object-cover">@endif
                        <div class="min-w-0"><p class="panel-label">{{ __('Autor') }}</p><p class="font-semibold text-cream">{{ $article->author->name }}</p><p class="mt-1 text-sm text-muted">{{ $article->author->bio }}</p></div>
                    </div>
                @endif
                @include('site.partials.comments')
            </div>
            <aside class="min-w-0 space-y-8">
                <x-ad-slot placement="sidebar" />
                @if ($related->isNotEmpty())
                    <div>
                        <h2 class="panel-label mb-4">{{ __('Povezani članci') }}</h2>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">@foreach ($related as $r)<x-article-card :article="$r" />@endforeach</div>
                    </div>
                @endif
            </aside>
        </div>

        {{-- Lightbox: photos in the article open full size --}}
        <template x-if="lb">
            <div class="fixed inset-0 z-[90] flex flex-col items-center justify-center gap-3 bg-black/90 p-4" role="dialog" aria-modal="true" :aria-label="lb.alt" @click.self="lb = null">
                <button type="button" class="absolute right-4 top-4 rounded-full bg-white/10 px-3 py-1 text-2xl text-white" @click="lb = null" aria-label="{{ __('Zatvori') }}">×</button>
                <img :src="lb.src" :alt="lb.alt" class="max-h-[80vh] max-w-full rounded-xl object-contain">
                <p class="max-w-3xl text-center text-sm text-silver" x-text="lb.cap"></p>
            </div>
        </template>
    </article>
</x-layouts.site>

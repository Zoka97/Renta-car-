@props(['article', 'large' => false])
@php $cat = $article->categories->first(); $img = $article->cover ?: $cat?->image; @endphp
<article {{ $attributes->merge(['class' => 'card card-hover group overflow-hidden']) }}>
    <a href="{{ $article->url() }}" wire:navigate class="block">
        <div class="relative {{ $large ? 'aspect-[16/9]' : 'aspect-[16/10]' }} overflow-hidden bg-surface-2">
            @if ($img)
                <img src="{{ $img->url(isset($img->variants['medium']) ? 'medium' : null) }}" @if($img->srcset()) srcset="{{ $img->srcset() }}" sizes="(max-width: 768px) 100vw, 33vw" @endif alt="{{ $article->cover ? $article->cover->altText() : '' }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @else
                <div class="flex h-full items-center justify-center bg-[radial-gradient(circle_at_30%_20%,#2a2a2d,#141415)]"><img src="{{ asset('brand/favicon.svg') }}" alt="" class="h-16 w-16 opacity-30"></div>
            @endif
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-transparent"></div>
            @if ($cat)<span class="chip absolute left-3 top-3 border-0 bg-accent font-semibold text-black">{{ $cat->t('name') }}</span>@endif
        </div>
        <div class="p-5">
            <p class="panel-label !text-[9px]">{{ $article->published_at?->translatedFormat('d. F Y.') }} · {{ $article->readingMinutes() }} min</p>
            <h3 class="mt-2 font-display {{ $large ? 'text-4xl' : 'text-[1.7rem]' }} leading-none text-cream group-hover:text-accent transition [overflow-wrap:break-word]">{{ $article->t('title') }}</h3>
            @if ($article->t('excerpt'))<p class="mt-3 line-clamp-3 text-sm leading-6 text-muted">{{ $article->t('excerpt') }}</p>@endif
        </div>
    </a>
</article>

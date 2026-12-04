<x-layouts.site>
    <section class="container-x py-10">
        <div class="mb-10">
            <p class="section-kicker mb-3">{{ __('ExYu muzički magazin') }}</p>
            <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">
                @if(isset($category)){{ $category->t('name') }}@elseif(isset($tag))#{{ $tag->t('name') }}@else{{ __('Magazin') }}@endif
            </h1>
            @isset($category)@if($category->t('description'))<p class="mt-3 max-w-2xl text-muted">{{ $category->t('description') }}</p>@endif @endisset
        </div>
        <div class="grid gap-10 lg:grid-cols-[1fr_300px]">
            <div>
                @if ($featured)
                    <x-article-card :article="$featured" :large="true" class="mb-8" />
                @endif
                @if ($articles->isEmpty() && ! $featured)
                    <x-empty-state :text="__('U ovoj sekciji još nema objavljenih članaka.')" />
                @else
                    <div class="grid gap-6 sm:grid-cols-2">
                        @foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
                    </div>
                    <div class="mt-10">{{ $articles->links() }}</div>
                @endif
            </div>
            <aside class="space-y-8">
                <div class="card p-5">
                    <h2 class="panel-label mb-4">{{ __('Kategorije') }}</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ lroute('magazine') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm {{ ! isset($category) && ! isset($tag) ? 'bg-accent text-black' : 'text-silver hover:bg-white/5' }}">{{ __('Svi članci') }}</a></li>
                        @foreach ($categories as $c)
                            <li><a href="{{ $c->url() }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm {{ isset($category) && $category->id === $c->id ? 'bg-accent text-black' : 'text-silver hover:bg-white/5' }}">{{ $c->t('name') }}</a>
                                @if ($c->relationLoaded('children') && $c->children->isNotEmpty())
                                    <ul class="ml-4 border-l border-line pl-2">@foreach ($c->children as $sub)<li><a href="{{ $sub->url() }}" wire:navigate class="block rounded-lg px-3 py-1.5 text-xs text-muted hover:text-cream">{{ $sub->t('name') }}</a></li>@endforeach</ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                <x-ad-slot placement="sidebar" />
            </aside>
        </div>
    </section>
</x-layouts.site>

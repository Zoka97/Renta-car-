<x-layouts.site>
    <section class="container-x max-w-5xl py-10">
        <h1 class="section-title">{{ __('Pretraga') }}</h1>
        <form method="GET" action="{{ lroute('search') }}" class="mt-6 flex gap-3" role="search">
            <label for="sq" class="sr-only">{{ __('Pojam za pretragu') }}</label>
            <input id="sq" type="search" name="q" value="{{ $q }}" class="form-input" placeholder="{{ __('Članci, izvođači, pesme…') }}" autofocus minlength="2" maxlength="100">
            <button class="btn btn-accent">{{ __('Traži') }}</button>
        </form>
        @if (mb_strlen($q) >= 2)
            @php $total = collect($results)->sum(fn ($r) => $r->count()); @endphp
            <p class="mt-6 text-sm text-muted">{{ __('Rezultata') }}: {{ $total }}</p>
            @if ($results['articles']->isNotEmpty())
                <h2 class="mt-8 mb-4 font-display text-3xl text-cream">{{ __('Članci') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($results['articles'] as $a)<x-article-card :article="$a" />@endforeach</div>
            @endif
            @if ($results['pages']->isNotEmpty())
                <h2 class="mt-8 mb-4 font-display text-3xl text-cream">{{ __('Stranice') }}</h2>
                <ul class="space-y-2">@foreach ($results['pages'] as $p)<li><a href="{{ $p->url() }}" wire:navigate class="text-accent hover:underline">{{ $p->t('title') }}</a></li>@endforeach</ul>
            @endif
            @if ($results['artists']->isNotEmpty() || $results['tracks']->isNotEmpty())
                <h2 class="mt-8 mb-4 font-display text-3xl text-cream">{{ __('Muzička arhiva') }}</h2>
                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach ($results['artists'] as $a)<li><a href="{{ $a->url() }}" wire:navigate class="card block p-3 text-cream hover:border-accent">{{ $a->name }}</a></li>@endforeach
                    @foreach ($results['tracks'] as $t)<li><a href="{{ $t->url() }}" data-panel="{{ $t->panelUrl() }}" class="card block p-3"><span class="text-cream">{{ $t->title }}</span> <span class="text-muted">— {{ $t->artist->name }}</span></a></li>@endforeach
                </ul>
            @endif
            @if ($total === 0)<x-empty-state class="mt-8" :text="__('Nema rezultata za „:q“.', ['q' => $q])" />@endif
        @endif
    </section>
</x-layouts.site>

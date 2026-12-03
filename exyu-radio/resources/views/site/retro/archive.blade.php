<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10" x-data="{ open: null }">
        <p class="section-kicker mb-3">{{ __('Omoti, plakati, fotografije') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Retro arhiva') }}</h1>
        <form method="GET" class="mt-6 flex flex-wrap gap-2">
            <select name="type" class="rounded-full border border-line bg-surface px-4 py-2 text-sm text-cream" onchange="this.form.submit()" aria-label="{{ __('Vrsta') }}">
                <option value="">{{ __('Sve vrste') }}</option>
                @foreach ($types as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ __($l) }}</option>@endforeach
                <option value="albums" @selected($type === 'albums')>{{ __('Omoti albuma iz muzičke arhive') }}</option>
            </select>
            <select name="decade" class="rounded-full border border-line bg-surface px-4 py-2 text-sm text-cream" onchange="this.form.submit()" aria-label="{{ __('Decenija') }}">
                <option value="">{{ __('Sve decenije') }}</option>
                @foreach (range(1950, 2020, 10) as $d)<option value="{{ $d }}" @selected($decade === $d)>{{ $d }}-e</option>@endforeach
            </select>
            <noscript><button class="btn btn-ghost px-4 py-2 text-xs">{{ __('Filtriraj') }}</button></noscript>
        </form>

        @if ($items->isEmpty())
            <x-empty-state class="mt-8" :text="__('U arhivi još nema materijala za izabrani filter.')" />
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($items as $it)
                    @if ($type === 'albums')
                        <a href="{{ $it->url() }}" wire:navigate class="card group overflow-hidden"><img src="{{ $it->cover->url(isset($it->cover->variants['small']) ? 'small' : null) }}" alt="{{ $it->title }} – {{ $it->artist?->name }}" class="aspect-square w-full object-cover transition group-hover:scale-105" loading="lazy">
                            <div class="p-3"><p class="truncate text-sm font-semibold text-cream">{{ $it->title }}</p><p class="truncate text-xs text-muted">{{ $it->artist?->name }} · {{ $it->release_year }}</p></div></a>
                    @else
                        <figure class="card overflow-hidden">
                            <button type="button" class="block w-full" @click="open = {{ $it->id }}" aria-label="{{ __('Uvećaj') }}: {{ $it->t('title') }}"><img src="{{ $it->media->url(isset($it->media->variants['small']) ? 'small' : null) }}" alt="{{ $it->t('title') }}" class="aspect-square w-full object-cover" loading="lazy"></button>
                            <figcaption class="p-3"><p class="truncate text-sm font-semibold text-cream">{{ $it->t('title') }}</p>
                                <p class="truncate text-xs text-muted">{{ __(\App\Models\ArchiveItem::TYPES[$it->type] ?? '') }}@if($it->year) · {{ $it->year }}@endif @if($it->artist) · {{ $it->artist->name }}@endif</p></figcaption>
                            <template x-if="open === {{ $it->id }}">
                                <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" @click.self="open = null" @keydown.escape.window="open = null" role="dialog" aria-modal="true">
                                    <div class="max-h-full max-w-4xl overflow-auto text-center">
                                        <img src="{{ $it->media->url(isset($it->media->variants['large']) ? 'large' : null) }}" alt="{{ $it->t('title') }}" class="mx-auto max-h-[80vh] rounded-lg">
                                        <p class="mt-3 text-sm text-cream">{{ $it->t('title') }}</p>
                                        <p class="text-xs text-muted">{{ collect([$it->source ? __('Izvor').': '.$it->source : null, $it->copyright ? '© '.$it->copyright : null])->filter()->implode(' · ') }}</p>
                                        <button type="button" class="btn btn-ghost mt-3 px-4 py-2 text-xs" @click="open = null">{{ __('Zatvori') }}</button>
                                    </div>
                                </div>
                            </template>
                        </figure>
                    @endif
                @endforeach
            </div>
            <div class="mt-6">{{ $items->links() }}</div>
        @endif
    </section>
</x-layouts.site>

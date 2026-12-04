<x-layouts.site>
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Baza ExYu muzike') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Muzička arhiva') }}</h1>
        <form method="GET" action="{{ lroute('archive') }}" class="card mt-8 grid gap-3 p-4 md:grid-cols-[1fr_auto_auto_auto_auto]" role="search">
            <label class="sr-only" for="aq">{{ __('Pretraga') }}</label>
            <input id="aq" type="search" name="q" value="{{ $q }}" class="form-input" placeholder="{{ __('Izvođač, pesma ili album…') }}">
            <select name="in" class="form-input" aria-label="{{ __('Prikaži') }}">
                <option value="tracks" @selected($in === 'tracks')>{{ __('Pesme') }}</option>
                <option value="artists" @selected($in === 'artists')>{{ __('Izvođači') }}</option>
                <option value="albums" @selected($in === 'albums')>{{ __('Albumi') }}</option>
            </select>
            <select name="genre" class="form-input" aria-label="{{ __('Žanr') }}">
                <option value="">{{ __('Svi žanrovi') }}</option>
                @foreach ($genres as $g)<option value="{{ $g->slug }}" @selected($genre === $g->slug)>{{ $g->t('name') }}</option>@endforeach
            </select>
            <select name="decade" class="form-input" aria-label="{{ __('Decenija') }}">
                <option value="">{{ __('Sve decenije') }}</option>
                @foreach ([1960, 1970, 1980, 1990, 2000, 2010, 2020] as $d)<option value="{{ $d }}" @selected($decade === $d)>{{ $d }}-e</option>@endforeach
            </select>
            <button class="btn btn-accent">{{ __('Traži') }}</button>
        </form>

        <div class="mt-10">
            @if ($in === 'artists')
                @if ($artists->isEmpty())<x-empty-state :text="__('Nema izvođača za zadati kriterijum.')" />@else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($artists as $a)
                        <a href="{{ $a->url() }}" wire:navigate class="card card-hover flex items-center gap-4 p-4">
                            <div class="h-14 w-14 shrink-0 overflow-hidden rounded-full bg-surface-2">@if($a->image)<img src="{{ $a->image->url('thumb') }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                            <div class="min-w-0"><p class="truncate font-semibold text-cream">{{ $a->name }}</p><p class="text-xs text-muted">{{ trans_choice(':count pesma|:count pesme|:count pesama', $a->tracks_count, ['count' => $a->tracks_count]) }}</p></div>
                        </a>
                    @endforeach
                </div>
                <div class="mt-8">{{ $artists->links() }}</div>@endif
            @elseif ($in === 'albums')
                @if ($albums->isEmpty())<x-empty-state :text="__('Nema albuma za zadati kriterijum.')" />@else
                <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($albums as $al)
                        <a href="{{ $al->url() }}" wire:navigate class="group">
                            <div class="aspect-square overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">@endif</div>
                            <p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p>
                            <p class="truncate text-xs text-muted">{{ $al->artist->name }} @if($al->release_year)· {{ $al->release_year }}@endif</p>
                        </a>
                    @endforeach
                </div>
                <div class="mt-8">{{ $albums->links() }}</div>@endif
            @else
                @if ($tracks->isEmpty())<x-empty-state :text="__('Muzička arhiva se popunjava. Nema pesama za zadati kriterijum.')" />@else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-xs text-muted uppercase"><tr><th class="p-3">{{ __('Pesma') }}</th><th class="p-3">{{ __('Izvođač') }}</th><th class="hidden p-3 md:table-cell">{{ __('Album') }}</th><th class="p-3">{{ __('Godina') }}</th><th class="hidden p-3 sm:table-cell">{{ __('Trajanje') }}</th><th class="hidden p-3 lg:table-cell">{{ __('Emitovano') }}</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($tracks as $t)
                                <tr class="hover:bg-white/[.02]">
                                    <td class="p-3 font-semibold text-cream">{{ $t->title }}</td>
                                    <td class="p-3"><a href="{{ $t->artist->url() }}" wire:navigate class="text-silver hover:text-accent">{{ $t->artist->name }}</a></td>
                                    <td class="hidden p-3 md:table-cell">@if($t->album)<a href="{{ $t->album->url() }}" wire:navigate class="text-muted hover:text-accent">{{ $t->album->title }}</a>@endif</td>
                                    <td class="p-3 text-muted">{{ $t->release_year ?? $t->album?->release_year }}</td>
                                    <td class="hidden p-3 font-mono text-xs text-muted sm:table-cell">{{ $t->durationLabel() }}</td>
                                    <td class="hidden p-3 text-xs text-muted lg:table-cell">{{ $t->play_count }}×</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-8">{{ $tracks->links() }}</div>@endif
            @endif
        </div>
    </section>
</x-layouts.site>

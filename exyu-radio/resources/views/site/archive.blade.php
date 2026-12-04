<x-layouts.site>
    @php
        $params = fn (array $over = []) => array_filter(array_merge(['q' => $q, 'in' => $in, 'genre' => $f['genre'], 'decade' => $f['decade'], 'country' => $f['country'], 'kind' => $f['kind'], 'role' => $f['role'],
            'letter' => $f['letter'], 'played' => $f['played'] ? 1 : null, 'sort' => $f['sort'] !== 'relevance' ? $f['sort'] : null], $over), fn ($v) => $v !== null && $v !== '' && $v !== false);
        $active = collect(['genre', 'decade', 'country', 'kind', 'role', 'letter', 'played'])->filter(fn ($k) => ! empty($f[$k]));
        $requests = module_enabled('requests');
        $num = fn ($n) => number_format($n, 0, ',', '.');
        $tabs = ['tracks' => __('Pesme'), 'artists' => __('Izvođači'), 'albums' => __('Albumi')];
    @endphp
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Baza ExYu muzike') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('Muzička arhiva') }}</h1>
        <p class="mt-3 text-sm text-muted" data-archive-totals>{{ __(':t pesama · :a izvođača · :l albuma', ['t' => $num($totals['tracks']), 'a' => $num($totals['artists']), 'l' => $num($totals['albums'])]) }}</p>

        {{-- Search with suggestions while typing (works without JavaScript as a normal form). --}}
        <form method="GET" action="{{ lroute('archive') }}" class="card relative mt-6 p-4" role="search" data-archive-search
              x-data="{ q: @js($q), open: false, busy: false, res: { artists: [], tracks: [], albums: [] }, t: null,
                    get any() { return this.res.artists.length + this.res.tracks.length + this.res.albums.length > 0 },
                    load() { clearTimeout(this.t); if (this.q.trim().length < 2) { this.open = false; return }
                        this.t = setTimeout(() => { this.busy = true; fetch('{{ lroute('archive.suggest') }}?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } })
                            .then(r => r.ok ? r.json() : null).then(d => { if (d) { this.res = d; this.open = true } }).finally(() => this.busy = false) }, 250) } }"
              @keydown.escape="open = false" @click.outside="open = false">
            <input type="hidden" name="in" value="{{ $in }}">
            @foreach (['genre', 'decade', 'country', 'kind', 'role'] as $k)@if (! empty($f[$k]))<input type="hidden" name="{{ $k }}" value="{{ $f[$k] }}">@endif @endforeach
            <div class="flex gap-2">
                <label class="sr-only" for="aq">{{ __('Pretraga') }}</label>
                <input id="aq" type="search" name="q" x-model="q" @input="load()" @focus="if (any) open = true" value="{{ $q }}" class="form-input flex-1 text-base" autocomplete="off"
                       placeholder="{{ __('Izvođač, pesma, album ili autor (npr. riblja lutka, bregovic)…') }}" aria-autocomplete="list" aria-controls="archive-suggest">
                <button class="btn btn-accent">{{ __('Traži') }}</button>
            </div>
            <div id="archive-suggest" x-show="open && any" x-cloak x-transition.opacity class="absolute inset-x-4 top-full z-30 mt-1 max-h-[70vh] overflow-y-auto rounded-xl border border-line bg-surface p-2 shadow-2xl" data-archive-suggest>
                <template x-if="res.artists.length"><p class="px-2 pt-1 text-[11px] uppercase tracking-wider text-muted">{{ __('Izvođači') }}</p></template>
                <template x-for="a in res.artists" :key="'a' + a.url"><a :href="a.url" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-white/5">
                    <span class="h-8 w-8 shrink-0 overflow-hidden rounded-full bg-surface-2"><img x-show="a.image" :src="a.image" alt="" class="h-full w-full object-cover"></span>
                    <span class="min-w-0"><span class="block truncate font-semibold text-cream" x-text="a.name"></span><span class="block truncate text-xs text-muted" x-text="a.meta"></span></span></a></template>
                <template x-if="res.tracks.length"><p class="px-2 pt-2 text-[11px] uppercase tracking-wider text-muted">{{ __('Pesme') }}</p></template>
                <template x-for="t in res.tracks" :key="'t' + t.url + t.name"><a :href="t.url" class="block rounded-lg px-2 py-2 hover:bg-white/5">
                    <span class="block truncate text-cream" x-text="t.name"></span><span class="block truncate text-xs text-muted" x-text="t.meta"></span></a></template>
                <template x-if="res.albums.length"><p class="px-2 pt-2 text-[11px] uppercase tracking-wider text-muted">{{ __('Albumi') }}</p></template>
                <template x-for="l in res.albums" :key="'l' + l.url"><a :href="l.url" class="block rounded-lg px-2 py-2 hover:bg-white/5">
                    <span class="block truncate text-cream" x-text="l.name"></span><span class="block truncate text-xs text-muted" x-text="l.meta"></span></a></template>
                <button type="submit" class="mt-1 w-full rounded-lg px-2 py-2 text-left text-sm text-accent hover:bg-white/5">{{ __('Svi rezultati za') }} „<span x-text="q"></span>“ →</button>
            </div>
        </form>

        {{-- Tabs with result counts --}}
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Vrsta rezultata') }}">
            @foreach ($tabs as $key => $label)
                <a href="{{ lroute('archive', $params(['in' => $key])) }}" wire:navigate data-archive-tab="{{ $key }}" @if ($in === $key) aria-current="page" @endif
                   class="rounded-full border px-4 py-2 text-sm transition {{ $in === $key ? 'border-accent bg-accent/10 text-cream' : 'border-line text-muted hover:text-cream' }}">
                    {{ $label }} <span class="ml-1 text-xs {{ $in === $key ? 'text-accent' : 'text-muted' }}">{{ $num($counts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Filters --}}
        <form method="GET" action="{{ lroute('archive') }}" class="mt-4 flex flex-wrap items-center gap-2" x-data data-archive-filters>
            <input type="hidden" name="q" value="{{ $q }}"><input type="hidden" name="in" value="{{ $in }}">
            @if ($f['letter'])<input type="hidden" name="letter" value="{{ $f['letter'] }}">@endif
            <select name="decade" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Decenija') }}" @change="$el.form.submit()">
                <option value="">{{ __('Sve decenije') }}</option>
                @foreach (\App\Http\Controllers\Site\MusicController::DECADES as $d)<option value="{{ $d }}" @selected($decade === $d)>{{ $d }}-e</option>@endforeach
            </select>
            @if ($countries->isNotEmpty())
                <select name="country" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Država') }}" @change="$el.form.submit()">
                    <option value="">{{ __('Sve države') }}</option>
                    @foreach ($countries as $c)<option value="{{ $c }}" @selected($f['country'] === $c)>{{ __($c) }}</option>@endforeach
                </select>
            @endif
            @if ($in !== 'artists' && $genres->isNotEmpty())
                <select name="genre" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Žanr') }}" @change="$el.form.submit()">
                    <option value="">{{ __('Svi žanrovi') }}</option>
                    @foreach ($genres as $g)<option value="{{ $g->slug }}" @selected($genre === $g->slug)>{{ $g->t('name') }}</option>@endforeach
                </select>
            @endif
            @if ($in === 'artists')
                <select name="kind" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Vrsta izvođača') }}" @change="$el.form.submit()">
                    <option value="">{{ __('Grupe i solo izvođači') }}</option>
                    @foreach (\App\Services\ArchiveSearch::KINDS as $k => $l)<option value="{{ $k }}" @selected($f['kind'] === $k)>{{ __($l) }}</option>@endforeach
                </select>
                <select name="role" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Uloga') }}" @change="$el.form.submit()">
                    <option value="">{{ __('Sve uloge') }}</option>
                    @foreach (\App\Models\Artist::ROLES as $k => $l)<option value="{{ $k }}" @selected($f['role'] === $k)>{{ __($l) }}</option>@endforeach
                </select>
            @endif
            <select name="sort" class="form-input w-auto py-2 text-sm" aria-label="{{ __('Sortiranje') }}" @change="$el.form.submit()">
                @foreach (\App\Services\ArchiveSearch::SORTS as $k => $l)@if (! ($k === 'plays' && $in === 'albums'))<option value="{{ $k }}" @selected($f['sort'] === $k)>{{ __($l) }}</option>@endif @endforeach
            </select>
            @if ($in !== 'albums')
                <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="played" value="1" @checked($f['played']) @change="$el.form.submit()"> {{ __('Emitovano na radiju') }}</label>
            @endif
            <noscript><button class="btn btn-ghost px-4 py-2 text-xs">{{ __('Filtriraj') }}</button></noscript>
            @if ($active->isNotEmpty())
                <a href="{{ lroute('archive', array_filter(['q' => $q, 'in' => $in])) }}" wire:navigate class="text-sm text-accent hover:underline">{{ __('Poništi filtere') }}</a>
            @endif
        </form>

        @if ($in === 'artists')
            <nav class="mt-4 flex flex-wrap gap-1" aria-label="{{ __('Izvođači po početnom slovu') }}">
                @foreach (array_merge(range('a', 'z'), ['0']) as $l)
                    <a href="{{ lroute('archive', $params(['letter' => $f['letter'] === $l ? null : $l, 'ap' => null])) }}" wire:navigate
                       class="flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-sm uppercase {{ $f['letter'] === $l ? 'bg-accent text-on-accent' : 'text-muted hover:bg-white/5 hover:text-cream' }}">{{ $l === '0' ? '0–9' : $l }}</a>
                @endforeach
            </nav>
        @endif

        @if ($top && $in !== 'artists')
            <a href="{{ $top->url() }}" wire:navigate class="card card-hover mt-6 flex items-center gap-4 p-4" data-archive-top>
                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full bg-surface-2">@if ($top->image)<img src="{{ $top->image->url('thumb') }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wider text-accent">{{ __('Izvođač') }}</p>
                    <p class="truncate text-xl font-semibold text-cream">{{ $top->name }}</p>
                    <p class="text-sm text-muted">{{ collect([$top->country ? __($top->country) : null, $top->active_from ? $top->active_from.($top->active_to ? '–'.$top->active_to : '') : null, trans_choice(':count pesma|:count pesme|:count pesama', $top->tracks_count, ['count' => $top->tracks_count])])->filter()->implode(' · ') }}</p>
                </div>
                <span class="ml-auto hidden text-sm text-accent sm:inline">{{ __('Profil izvođača →') }}</span>
            </a>
        @endif

        <div class="mt-6" data-archive-results="{{ $in }}">
            @if ($in === 'artists')
                @if ($artists->isEmpty())<x-empty-state :text="__('Nema izvođača za zadati kriterijum. Proverite pravopis, pokušajte deo imena ili poništite filtere.')" />@else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($artists as $a)
                        <a href="{{ $a->url() }}" wire:navigate class="card card-hover flex items-center gap-4 p-4">
                            <div class="h-14 w-14 shrink-0 overflow-hidden rounded-full bg-surface-2">@if($a->image)<img src="{{ $a->image->url('thumb') }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                            <div class="min-w-0"><p class="truncate font-semibold text-cream">{{ $a->name }}</p>
                                <p class="truncate text-xs text-muted">{{ collect([$a->country ? __($a->country) : null, $a->active_from ?: ($a->birth_year ? '*'.$a->birth_year : null), trans_choice(':count pesma|:count pesme|:count pesama', $a->tracks_count, ['count' => $a->tracks_count])])->filter()->implode(' · ') }}</p></div>
                        </a>
                    @endforeach
                </div>
                <div class="mt-8">{{ $artists->links() }}</div>@endif
            @elseif ($in === 'albums')
                @if ($albums->isEmpty())<x-empty-state :text="__('Nema albuma za zadati kriterijum. Proverite pravopis, pokušajte deo naziva ili poništite filtere.')" />@else
                <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($albums as $al)
                        <a href="{{ $al->url() }}" wire:navigate class="group">
                            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-line bg-surface-2">@if($al->cover)<img src="{{ $al->cover->url(isset($al->cover->variants['small']) ? 'small' : null) }}" alt="{{ $al->title }}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">@else<svg class="h-12 w-12 text-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/></svg>@endif</div>
                            <p class="mt-2 truncate text-sm font-semibold text-cream">{{ $al->title }}</p>
                            <p class="truncate text-xs text-muted">{{ $al->artist->name }} @if($al->release_year)· {{ $al->release_year }}@endif</p>
                        </a>
                    @endforeach
                </div>
                <div class="mt-8">{{ $albums->links() }}</div>@endif
            @else
                @if ($tracks->isEmpty())<x-empty-state :text="$q !== '' || $active->isNotEmpty() ? __('Nema pesama za zadati kriterijum. Proverite pravopis, pokušajte samo ime izvođača ili deo naziva pesme.') : __('Muzička arhiva se popunjava. Nema pesama za zadati kriterijum.')" />@else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-xs text-muted uppercase"><tr><th class="p-3">{{ __('Pesma') }}</th><th class="p-3">{{ __('Izvođač') }}</th><th class="hidden p-3 md:table-cell">{{ __('Album') }}</th><th class="p-3">{{ __('Godina') }}</th><th class="hidden p-3 sm:table-cell">{{ __('Trajanje') }}</th><th class="hidden p-3 lg:table-cell">{{ __('Emitovano') }}</th>@if ($requests)<th class="p-3"><span class="sr-only">{{ __('Muzička želja') }}</span></th>@endif</tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($tracks as $t)
                                <tr class="hover:bg-white/[.02]">
                                    <td class="p-3"><div class="flex items-start gap-1"><x-favorite-button :track="$t" />
                                        <div class="min-w-0"><p class="font-semibold text-cream">{{ $t->title }}</p>
                                        @if ($t->composer || $t->lyricist)<p class="text-xs text-muted">{{ collect([$t->composer ? __('muzika: :n', ['n' => $t->composer]) : null, $t->lyricist && $t->lyricist !== $t->composer ? __('tekst: :n', ['n' => $t->lyricist]) : null, $t->lyricist && $t->lyricist === $t->composer ? __('i tekst') : null])->filter()->implode(', ') }}</p>@endif
                                        </div></div></td>
                                    <td class="p-3"><a href="{{ $t->artist->url() }}" wire:navigate class="text-silver hover:text-accent">{{ $t->artist->name }}</a></td>
                                    <td class="hidden p-3 md:table-cell">@if($t->album)<a href="{{ $t->album->url() }}" wire:navigate class="text-muted hover:text-accent">{{ $t->album->title }}</a>@endif</td>
                                    <td class="p-3 text-muted">{{ $t->release_year ?? $t->album?->release_year }}</td>
                                    <td class="hidden p-3 font-mono text-xs text-muted sm:table-cell">{{ $t->durationLabel() }}</td>
                                    <td class="hidden p-3 text-xs text-muted lg:table-cell">{{ $t->play_count ? $t->play_count.'×' : '—' }}</td>
                                    @if ($requests)<td class="p-3 text-right">@if (\App\Models\RequestQueueItem::trackIsBroadcastable($t))<a href="{{ lroute('requests', ['track' => $t->id]) }}" class="whitespace-nowrap text-xs text-accent hover:underline" data-request-track="{{ $t->id }}">{{ __('Zatraži') }}</a>@endif</td>@endif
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

{{-- 2.9.0: instant search window – opens over the page (the radio keeps playing), results appear while typing. --}}
<div x-data="siteSearch(@js(['url' => lroute('search.instant'), 'page' => lroute('search')]))" x-cloak
     @exyu-search.window="show()" @keydown.window="hotkey($event)" data-search-overlay>
    <div x-show="open" x-transition.opacity class="search-backdrop" @click="close()" aria-hidden="true"></div>
    <div x-show="open" x-transition class="search-panel" role="dialog" aria-modal="true" aria-label="{{ __('Pretraga sajta') }}" @keydown.escape.prevent="close()">
        <form class="search-bar" role="search" :action="cfg.page" method="GET" @submit.prevent="submit()">
            <svg class="h-5 w-5 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input x-ref="input" type="search" name="q" x-model="q" @input.debounce.180ms="fetchResults()" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
                   class="search-input" placeholder="{{ __('Izvođač, pesma, album, članak…') }}" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="100" enterkeyhint="search"
                   role="combobox" aria-autocomplete="list" aria-controls="search-results" :aria-expanded="(flat.length > 0).toString()" :aria-activedescendant="active >= 0 ? 'sr-' + active : null" aria-label="{{ __('Pojam za pretragu') }}">
            <span x-show="loading" class="search-spin" aria-hidden="true"></span>
            <button type="button" x-show="q" @click="q = ''; results = null; $refs.input.focus()" class="search-x" aria-label="{{ __('Obriši') }}">✕</button>
            <button type="button" @click="close()" class="search-esc">{{ __('Zatvori') }}</button>
        </form>

        <div class="search-body" id="search-results" role="listbox">
            {{-- empty: recent searches + most played artists --}}
            <template x-if="!q.trim()">
                <div class="grid gap-5 p-4 sm:p-5">
                    <template x-if="recent.length">
                        <div>
                            <div class="mb-2 flex items-center justify-between"><p class="panel-label">{{ __('Nedavne pretrage') }}</p><button type="button" class="text-xs text-muted hover:text-accent" @click="clearRecent()">{{ __('Obriši sve') }}</button></div>
                            <div class="flex flex-wrap gap-2"><template x-for="r in recent" :key="r"><button type="button" class="chip text-cream hover:border-accent" @click="q = r; fetchResults()" x-text="r"></button></template></div>
                        </div>
                    </template>
                    <template x-if="popular.length">
                        <div>
                            <p class="panel-label mb-2">{{ __('Najslušaniji izvođači ovog meseca') }}</p>
                            <div class="flex flex-wrap gap-2"><template x-for="p in popular" :key="p.url"><a :href="p.url" class="chip text-cream hover:border-accent" @click.prevent="go(p)" x-text="p.title"></a></template></div>
                        </div>
                    </template>
                    <p class="text-xs text-muted">{{ __('Savet: možete kucati bez kvačica (corba = čorba, djordje = Đorđe) i ćirilicom. Reči mogu biti bilo kojim redom.') }}</p>
                </div>
            </template>

            <template x-if="q.trim().length === 1"><p class="p-5 text-sm text-muted">{{ __('Upišite bar 2 slova…') }}</p></template>

            <template x-if="results && q.trim().length >= 2">
                <div>
                    <template x-if="results.similar"><p class="px-5 pt-4 text-xs text-amber-300">{{ __('Nema rezultata za sve reči – prikazani su slični rezultati.') }}</p></template>
                    <template x-for="g in results.groups" :key="g.key">
                        <div class="search-group">
                            <p class="search-group-label" x-text="g.label"></p>
                            <template x-for="it in g.items" :key="it.url + it.title">
                                <a :href="it.url" :id="'sr-' + it._i" role="option" :aria-selected="(active === it._i).toString()" class="search-row" :class="active === it._i && 'is-active'"
                                   @mouseenter="active = it._i" @click.prevent="go(it)">
                                    <span class="search-hit-media"><template x-if="it.image"><img :src="it.image" alt="" loading="lazy"></template><template x-if="!it.image"><span x-text="icon(it.type)"></span></template></span>
                                    <span class="min-w-0 flex-1"><span class="block truncate text-cream" x-html="mark(it.title)"></span><span x-show="it.sub" class="block truncate text-xs text-muted" x-text="it.sub"></span></span>
                                    <span class="search-kind" x-text="kind(it.type)"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="results.total === 0 && !loading"><p class="p-6 text-center text-sm text-muted">{{ __('Nema rezultata. Pokušajte drugačije – npr. samo prezime izvođača ili deo naziva pesme.') }}</p></template>
                    <a x-show="results.all && results.total > 0" :href="results.all" class="search-all" @click.prevent="go({ url: results.all })">{{ __('Prikaži sve rezultate') }} →</a>
                </div>
            </template>
        </div>
        <div class="search-foot hidden sm:flex"><span><kbd>↑</kbd><kbd>↓</kbd> {{ __('izbor') }}</span><span><kbd>Enter</kbd> {{ __('otvori') }}</span><span><kbd>Esc</kbd> {{ __('zatvori') }}</span><span class="ml-auto"><kbd>Ctrl</kbd>+<kbd>K</kbd> {{ __('ili') }} <kbd>/</kbd> {{ __('otvara pretragu') }}</span></div>
    </div>
</div>

<div x-data="globalSearch" @open-search.window="show()" @keydown.escape.window="close()" x-cloak x-show="open" class="fixed inset-0 z-[80] flex items-start justify-center bg-[var(--a-overlay)] p-3 pt-[10vh]" role="dialog" aria-modal="true" aria-label="{{ __('Globalna pretraga') }}">
    <div class="a-card w-full max-w-2xl overflow-hidden" @click.outside="close()">
        <div class="flex items-center gap-3 border-b border-line px-4">
            <svg class="h-5 w-5 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4"/></svg>
            <input x-ref="input" x-model="q" @input="input()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()" type="search"
                   class="h-14 flex-1 bg-transparent text-base text-cream outline-none placeholder:text-muted" placeholder="{{ __('Pesme, izvođači, albumi, članci, korisnici, poruke, reklame, podešavanja…') }}" aria-label="{{ __('Pojam za pretragu') }}">
            <span x-show="loading" class="text-xs text-muted">{{ __('Traži…') }}</span>
            <kbd class="hidden rounded border border-line px-1.5 text-[10px] text-muted sm:block">Esc</kbd>
        </div>
        <div class="max-h-[60vh] overflow-y-auto p-2">
            <p x-show="error" x-text="error" class="empty-state text-danger"></p>
            <template x-if="!loading && !error && q.length >= 2 && !flat.length"><p class="empty-state">{{ __('Nema rezultata za „') }}<span x-text="q"></span>“.</p></template>
            <template x-for="g in groups" :key="g.label">
                <div class="mb-2">
                    <p class="px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted" x-text="g.label"></p>
                    <template x-for="it in g.items" :key="it.url + it.title">
                        <a :href="it.url" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm" :class="indexOf(it) === active ? 'bg-panel-2 text-cream' : 'hover:bg-panel-2'" :data-active="indexOf(it) === active" @mouseenter="active = indexOf(it)">
                            <span class="flex-1 truncate"><span class="text-cream" x-text="it.title"></span> <span class="text-muted" x-show="it.meta" x-text="'· ' + it.meta"></span></span>
                            <span class="badge" x-show="it.badge" x-text="it.badge"></span>
                        </a>
                    </template>
                </div>
            </template>
        </div>
        <p class="border-t border-line px-4 py-2 text-[11px] text-muted">{{ __('↑↓ izbor · Enter otvori · rezultati poštuju vaše dozvole i uključene module') }}</p>
    </div>
</div>

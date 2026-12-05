{{-- Drag & drop page builder. $blocks [locale => [...]], $blockTypes, $galleries, $categories, $placements --}}
<div class="a-card p-5" x-data="pageBuilder(@js($blocks), @js(locales()))">
    <input type="hidden" name="blocks" :value="json">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <h2 class="font-display text-xl text-cream">{{ __('Sadržaj stranice (blokovi)') }}</h2>
        <div class="ml-auto flex gap-1">
            <template x-for="l in locales"><button type="button" class="tab !py-1 !text-[11px] uppercase" :aria-selected="locale === l" @click="locale = l" x-text="l + ' (' + blocks[l].length + ')'"></button></template>
        </div>
    </div>
    <template x-for="l in locales">
        <div x-show="locale === l">
            <template x-if="blocks[l].length === 0">
                <div class="rounded-xl border border-dashed border-line p-8 text-center text-sm text-muted">
                    {{ __('Nema blokova za jezik') }} <span class="uppercase" x-text="l"></span>.
                    <template x-for="src in locales.filter(x => x !== l && blocks[x].length)"><button type="button" class="ml-2 text-accent underline" @click="copyFrom(src)" x-text="'Kopiraj iz ' + src.toUpperCase()"></button></template>
                </div>
            </template>
            <div class="space-y-3" :data-list="l">
                <template x-for="(b, i) in blocks[l]" :key="b.id">
                    <div class="pb-block rounded-xl border border-line bg-black/20">
                        <div class="flex items-center gap-2 border-b border-line px-3 py-2">
                            <span class="drag-handle cursor-grab select-none text-muted" title="{{ __('Prevucite za promenu redosleda') }}">⠿</span>
                            <span class="text-xs font-semibold uppercase tracking-wide text-cream" x-text="@js($blockTypes->all() + config('exyu.page_block_types'))[b.type] || b.type"></span>
                            <div class="ml-auto flex gap-1">
                                <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="move(i, -1)" title="{{ __('Gore') }}">↑</button>
                                <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="move(i, 1)" title="{{ __('Dole') }}">↓</button>
                                <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="duplicate(i)" title="{{ __('Dupliraj') }}">⧉</button>
                                <button type="button" class="a-btn a-btn-danger a-btn-sm" @click="remove(i)" title="{{ __('Ukloni') }}">✕</button>
                            </div>
                        </div>
                        <div class="grid gap-3 p-3 sm:grid-cols-2">
                            <template x-if="b.type === 'heading'"><div class="contents">
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Tekst naslova') }}</label><input class="a-input" x-model="b.data.text"></div>
                                <div><label class="a-label">{{ __('Nivo') }}</label><select class="a-input" x-model="b.data.level"><option value="h2">{{ __('H2') }}</option><option value="h3">{{ __('H3') }}</option><option value="h4">{{ __('H4') }}</option></select></div>
                                <div><label class="a-label">{{ __('Sidro (#anchor, opciono)') }}</label><input class="a-input" x-model="b.data.anchor"></div>
                            </div></template>
                            <template x-if="b.type === 'text'"><div class="sm:col-span-2" x-data="richEditor(b.data.html)" x-effect="b.data.html = html"><div x-ref="editor"></div></div></template>
                            <template x-if="b.type === 'columns'"><div class="contents">
                                <div x-data="richEditor(b.data.left)" x-effect="b.data.left = html"><p class="a-label">{{ __('Leva kolona') }}</p><div x-ref="editor"></div></div>
                                <div x-data="richEditor(b.data.right)" x-effect="b.data.right = html"><p class="a-label">{{ __('Desna kolona') }}</p><div x-ref="editor"></div></div>
                            </div></template>
                            <template x-if="b.type === 'image'"><div class="contents">
                                <div class="sm:col-span-2 flex items-center gap-3" x-data="mediaField(b.data.media || null)" x-effect="b.data.media_id = items[0]?.id || null; b.data.media = items[0] || null">
                                    <div class="h-24 w-32 overflow-hidden rounded-lg border border-line bg-black/40"><template x-if="items[0]"><img :src="items[0].thumb || items[0].url" class="h-full w-full object-cover" alt=""></template></div>
                                    <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="pick()">{{ __('Izaberi sliku') }}</button>
                                    <button type="button" class="text-xs text-muted" x-show="items[0]" @click="remove(0)">{{ __('Ukloni') }}</button>
                                </div>
                                <div><label class="a-label">{{ __('Potpis') }}</label><input class="a-input" x-model="b.data.caption"></div>
                                <div><label class="a-label">{{ __('Alt tekst (prazno = iz Media Library)') }}</label><input class="a-input" x-model="b.data.alt"></div>
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Link (opciono)') }}</label><input class="a-input" x-model="b.data.link" placeholder="{{ __('/sr/... ili https://') }}"></div>
                            </div></template>
                            <template x-if="b.type === 'gallery'"><div class="sm:col-span-2"><label class="a-label">{{ __('Galerija') }}</label>
                                <select class="a-input" x-model="b.data.gallery_id"><option value="">{{ __('— izaberite —') }}</option>@foreach ($galleries as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select>
                                @if ($galleries->isEmpty())<p class="a-help">{{ __('Još nema galerija.') }} <a class="text-accent" href="{{ route('admin.galleries.create') }}" target="_blank">{{ __('Napravite galeriju') }}</a>.</p>@endif
                            </div></template>
                            <template x-if="b.type === 'quote'"><div class="contents">
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Citat') }}</label><textarea class="a-input" rows="3" x-model="b.data.text"></textarea></div>
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Autor') }}</label><input class="a-input" x-model="b.data.author"></div>
                            </div></template>
                            <template x-if="b.type === 'button'"><div class="contents">
                                <div><label class="a-label">{{ __('Tekst dugmeta') }}</label><input class="a-input" x-model="b.data.label"></div>
                                <div><label class="a-label">{{ __('Link') }}</label><input class="a-input" x-model="b.data.url" placeholder="{{ __('/sr/kontakt ili https://') }}"></div>
                                <div><label class="a-label">{{ __('Stil') }}</label><select class="a-input" x-model="b.data.style"><option value="accent">{{ __('Narandžasto') }}</option><option value="ghost">{{ __('Obrub') }}</option></select></div>
                                <div><label class="a-label">{{ __('Poravnanje') }}</label><select class="a-input" x-model="b.data.align"><option value="left">{{ __('Levo') }}</option><option value="center">{{ __('Centar') }}</option><option value="right">{{ __('Desno') }}</option></select></div>
                            </div></template>
                            <template x-if="b.type === 'embed'"><div class="contents">
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Link (YouTube, Vimeo, Spotify, SoundCloud, Mixcloud)') }}</label><input class="a-input" x-model="b.data.url" placeholder="{{ __('https://www.youtube.com/watch?v=…') }}"></div>
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Naslov (pristupačnost)') }}</label><input class="a-input" x-model="b.data.title"></div>
                            </div></template>
                            <template x-if="b.type === 'articles'"><div class="contents">
                                <div class="sm:col-span-2"><label class="a-label">{{ __('Naslov bloka') }}</label><input class="a-input" x-model="b.data.title"></div>
                                <div><label class="a-label">{{ __('Broj članaka') }}</label><input type="number" min="1" max="24" class="a-input" x-model="b.data.count"></div>
                                <div><label class="a-label">{{ __('Kategorija') }}</label><select class="a-input" x-model="b.data.category_id"><option value="">{{ __('Sve kategorije') }}</option>@foreach ($categories as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
                            </div></template>
                            <template x-if="b.type === 'chart'"><div><label class="a-label">{{ __('Broj pesama') }}</label><input type="number" min="3" max="50" class="a-input" x-model="b.data.count"></div></template>
                            <template x-if="b.type === 'ad'"><div><label class="a-label">{{ __('Reklamna pozicija') }}</label><select class="a-input" x-model="b.data.placement">@foreach ($placements as $code => $n)<option value="{{ $code }}">{{ $n }}</option>@endforeach</select></div></template>
                            <template x-if="b.type === 'html'"><div class="sm:col-span-2">
                                @if ($blockTypes->has('html'))<label class="a-label">{{ __('HTML kod (prikazuje se bez filtriranja – koristite pažljivo)') }}</label><textarea class="a-input font-mono text-xs" rows="8" x-model="b.data.html"></textarea>
                                @else<p class="text-sm text-muted">{{ __('HTML blok može menjati samo administrator. Blok će ostati nepromenjen.') }}</p>@endif
                            </div></template>
                            <template x-if="b.type === 'legal_document'"><div class="sm:col-span-2">
                                <label class="a-label">{{ __('Dokument') }}</label>
                                <select class="a-input" x-model="b.data.document">@foreach (\App\Services\Legal\LegalPages::DOCS as $k => $d)<option value="{{ $k }}">{{ __((string) $d['title']['sr']) }}</option>@endforeach</select>
                                <p class="a-help">{{ __('Tekst se pravi automatski iz Podešavanja → Pravni podaci i footer (ko vodi sajt, kontakt) i iz uključenih modula. Iznad i ispod možete dodati sopstvene blokove.') }} <a class="text-accent" href="{{ route('admin.settings.edit', 'legal') }}">{{ __('Pravni podaci') }} →</a></p>
                            </div></template>
                            <template x-if="['divider', 'player', 'request_form', 'message_form', 'contact_form'].includes(b.type)"><p class="sm:col-span-2 text-xs text-muted">{{ __('Ovaj blok nema podešavanja – prikazuje se automatski (tekstovi forme dolaze iz prevoda interfejsa).') }}</p></template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
    <div class="relative mt-4">
        <button type="button" class="a-btn a-btn-ghost w-full border-dashed" @click="adding = !adding">{{ __('+ Dodaj blok') }}</button>
        <div x-cloak x-show="adding" @click.outside="adding = false" class="absolute inset-x-0 z-20 mt-2 grid gap-1 rounded-xl border border-line bg-panel p-2 shadow-2xl sm:grid-cols-3">
            @foreach ($blockTypes as $type => $label)<button type="button" class="rounded-lg px-3 py-2 text-left text-sm hover:bg-white/5" @click="add('{{ $type }}')">{{ __((string) ($label)) }}</button>@endforeach
        </div>
    </div>
</div>

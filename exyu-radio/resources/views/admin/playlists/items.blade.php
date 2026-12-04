<div class="sm:col-span-2">
@if (! $item)
    <p class="text-sm text-muted">{{ __('Sačuvajte plejlistu, pa dodajte pesme.') }}</p>
@else
    @php $tracks = $item->items()->with('track.artist')->orderBy('position')->get()->filter(fn ($i) => $i->track)->map(fn ($i) => ['id' => $i->track->id, 'label' => $i->track->label()])->values(); @endphp
    <div x-data="{ list: @js($tracks), q: '', res: [],
            async search() { if (this.q.length < 2) { this.res = []; return; } const r = await fetch(@js(route('admin.tracks.search')) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } }); this.res = await r.json(); },
            add(t) { this.list.push({ id: t.id, label: t.label }); },
            mv(i, d) { const j = i + d; if (j < 0 || j >= this.list.length) return; [this.list[i], this.list[j]] = [this.list[j], this.list[i]]; } }">
        <h3 class="font-display text-xl text-cream">{{ __('Pesme u plejlisti (') }}<span x-text="list.length"></span>)</h3>
        <p class="mb-3 text-xs text-muted">{{ __('Kada je ova plejlista aktivna u podešavanjima streama, „sledeća pesma“ je ona posle trenutne pesme (koja mora biti u arhivi i na ovoj listi).') }}</p>
        <div class="relative mb-3">
            <input x-model="q" @input.debounce.300ms="search()" class="a-input" placeholder="{{ __('Pretraži arhivu i dodaj pesmu…') }}">
            <div x-show="res.length" @click.outside="res = []" class="absolute inset-x-0 z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-line bg-panel">
                <template x-for="t in res" :key="t.id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-white/5" @click="add(t)" x-text="t.label + (t.year ? ' (' + t.year + ')' : '')"></button></template>
            </div>
        </div>
        <ol class="max-h-[32rem] space-y-1 overflow-y-auto">
            <template x-for="(t, i) in list" :key="i + '-' + t.id">
                <li class="flex items-center gap-2 rounded-lg border border-line bg-black/20 px-3 py-1.5 text-sm">
                    <span class="w-8 text-right text-xs text-muted" x-text="i + 1"></span>
                    <span class="flex-1" x-text="t.label"></span>
                    <input type="hidden" name="tracks[]" :value="t.id" form="pl-items">
                    <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="mv(i, -1)">↑</button>
                    <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="mv(i, 1)">↓</button>
                    <button type="button" class="a-btn a-btn-danger a-btn-sm" @click="list.splice(i, 1)">✕</button>
                </li>
            </template>
        </ol>
        <button type="submit" form="pl-items" class="a-btn a-btn-primary mt-3">{{ __('Sačuvaj pesme i redosled') }}</button>
    </div>
    @push('outside')
        <form id="pl-items" method="POST" action="{{ route('admin.playlists.items', $item) }}">@csrf @method('PUT')</form>
    @endpush
@endif
</div>

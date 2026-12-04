<x-admin.layout :title="__('Zanimljivosti o pesmama i albumima')" :subtitle="__('Kratke činjenice koje slušaoci vide kada otvore pesmu ili album. Iz MusicBrainz-a i Wikidata (uvek sa izvorom) ili koje upiše urednik. Ništa ne piše AI.')">
    <div class="mb-6 grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.encyclopedia-facts.store') }}" class="a-card p-5 lg:col-span-2" data-fact-create
              x-data="{ q: '', list: [], subject: '', label: '', async find() { if (this.q.length < 2) { this.list = []; return } const r = await fetch(@js(route('admin.encyclopedia-facts.subjects')) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } }); this.list = await r.json() } }">
            @csrf
            <h2 class="font-display text-2xl text-cream">{{ __('Dodaj zanimljivost') }}</h2>
            <label class="a-label mt-3">{{ __('Pesma ili album') }}</label>
            <input type="hidden" name="subject" :value="subject">
            <input class="a-input" x-model="q" @input.debounce.300ms="find()" :placeholder="label || @js(__('Počnite da kucate naziv pesme, albuma ili izvođača…'))" autocomplete="off" data-fact-subject>
            <ul class="mt-1 max-h-60 overflow-y-auto rounded-lg border border-line" x-show="list.length" x-cloak>
                <template x-for="s in list" :key="s.id"><li><button type="button" class="w-full px-3 py-2 text-left text-sm hover:bg-white/5" @click="subject = s.id; label = s.name; q = ''; list = []"><span class="text-cream" x-text="s.name"></span> <span class="text-xs text-muted" x-text="s.kind"></span></button></li></template>
            </ul>
            <p class="mt-1 text-sm text-green-300" x-show="label" x-text="'✓ ' + label" x-cloak></p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div><label class="a-label">{{ __('Tekst (srpski)') }}</label><textarea name="body_sr" class="a-input" rows="3" maxlength="600" required></textarea></div>
                <div><label class="a-label">{{ __('Tekst (engleski, nije obavezno)') }}</label><textarea name="body_en" class="a-input" rows="3" maxlength="600"></textarea></div>
                <div><label class="a-label">{{ __('Izvor (link)') }}</label><input type="url" name="source_url" class="a-input" placeholder="https://…"></div>
                <div><label class="a-label">{{ __('Naziv izvora') }}</label><input name="source_title" class="a-input" maxlength="255"></div>
            </div>
            <p class="mt-2 text-xs text-muted">{{ __('Upišite samo proverenu činjenicu, po mogućstvu sa izvorom. Slušaoci vide link ka izvoru ispod zanimljivosti.') }}</p>
            <button class="a-btn a-btn-primary mt-3" :disabled="! subject">{{ __('Dodaj') }}</button>
        </form>
        <div class="a-card p-5">
            <h2 class="font-display text-xl text-cream">{{ __('Odakle stižu') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted">
                <li>{{ __('MusicBrainz: drugi izvođači koji su snimili pesmu (obrade) i broj izdanja albuma.') }}</li>
                <li>{{ __('Wikidata: nagrade, nominacije, festivali i takmičenja (sa plasmanom), studio i producent.') }}</li>
                <li>{{ __('Urednik: ono što upišete ovde.') }}</li>
                <li>{{ __('Zanimljivosti se preuzimaju tokom uvoza i kada slušalac prvi put otvori pesmu ili album.') }}</li>
            </ul>
            <p class="mt-3 text-sm text-silver">@foreach (\App\Models\EncyclopediaFact::ORIGINS as $k => $l){{ __($l) }}: {{ number_format($counts[$k] ?? 0, 0, ',', '.') }}{{ $loop->last ? '' : ' · ' }}@endforeach</p>
        </div>
    </div>

    <div class="a-card p-5">
        <form class="mb-4 flex flex-wrap items-end gap-2" method="GET">
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="a-input max-w-xs" placeholder="{{ __('Pesma, album ili izvođač') }}">
            <select name="origin" class="a-input max-w-[12rem]"><option value="">{{ __('Svi izvori') }}</option>@foreach (\App\Models\EncyclopediaFact::ORIGINS as $k => $l)<option value="{{ $k }}" @selected(($filters['origin'] ?? '') === $k)>{{ __($l) }}</option>@endforeach</select>
            <select name="kind" class="a-input max-w-[14rem]"><option value="">{{ __('Sve vrste') }}</option>@foreach (\App\Models\EncyclopediaFact::KINDS as $k => $l)<option value="{{ $k }}" @selected(($filters['kind'] ?? '') === $k)>{{ __($l) }}</option>@endforeach</select>
            <select name="state" class="a-input max-w-[12rem]"><option value="">{{ __('Sve') }}</option><option value="hidden" @selected(($filters['state'] ?? '') === 'hidden')>{{ __('Samo sakrivene') }}</option></select>
            <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
        </form>
        @if ($facts->isEmpty())<x-empty-state :text="__('Još nema zanimljivosti. Stižu tokom uvoza iz MusicBrainz-a ili ih dodajte iznad.')" />@else
        <div class="overflow-x-auto">
            <table class="a-table">
                <thead><tr><th>{{ __('Pesma / album') }}</th><th>{{ __('Zanimljivost') }}</th><th>{{ __('Izvor') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($facts as $f)
                    @php $s = $f->subject; @endphp
                    <tr class="{{ $f->is_active ? '' : 'opacity-50' }}" data-fact-row="{{ $f->id }}">
                        <td class="text-sm">@if ($s instanceof \App\Models\Track)<a href="{{ $s->url('sr') }}" target="_blank" class="text-cream hover:text-accent">{{ $s->title }}</a><span class="block text-xs text-muted">{{ __('Pesma') }} · {{ $s->artist?->name }}</span>@elseif ($s instanceof \App\Models\Album)<a href="{{ $s->url('sr') }}" target="_blank" class="text-cream hover:text-accent">{{ $s->title }}</a><span class="block text-xs text-muted">{{ __('Album') }} · {{ $s->artist?->name }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="max-w-xl text-sm" x-data="{ edit: false }">
                            <span x-show="! edit">{{ $f->t('body', 'sr') }}</span>
                            <span class="block text-xs text-muted">{{ __(\App\Models\EncyclopediaFact::KINDS[$f->kind] ?? $f->kind) }}</span>
                            @if ($f->origin === 'editor')
                                <button type="button" class="text-xs text-accent" @click="edit = ! edit" x-show="! edit">{{ __('Izmeni') }}</button>
                                <form method="POST" action="{{ route('admin.encyclopedia-facts.update', $f) }}" x-show="edit" x-cloak class="space-y-1">@csrf @method('PUT')
                                    <textarea name="body_sr" class="a-input" rows="2" maxlength="600" required>{{ $f->t('body', 'sr', false) }}</textarea>
                                    <textarea name="body_en" class="a-input" rows="2" maxlength="600">{{ $f->t('body', 'en', false) }}</textarea>
                                    <button class="a-btn a-btn-primary a-btn-sm">{{ __('Sačuvaj') }}</button>
                                </form>
                            @endif
                        </td>
                        <td class="text-xs">{{ __(\App\Models\EncyclopediaFact::ORIGINS[$f->origin] ?? $f->origin) }}@if ($f->source_url)<a href="{{ $f->source_url }}" target="_blank" rel="noopener" class="block text-accent hover:underline">{{ __('izvor') }}</a>@endif</td>
                        <td class="whitespace-nowrap text-right">
                            <form method="POST" action="{{ route('admin.encyclopedia-facts.update', $f) }}" class="inline">@csrf @method('PUT')<input type="hidden" name="is_active" value="{{ $f->is_active ? 0 : 1 }}"><button class="a-btn a-btn-ghost a-btn-sm" data-fact-toggle>{{ $f->is_active ? __('Sakrij') : __('Prikaži') }}</button></form>
                            @if ($f->origin === 'editor')<form method="POST" action="{{ route('admin.encyclopedia-facts.destroy', $f) }}" class="inline" onsubmit="return confirm(@js(__('Obrisati zanimljivost?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši') }}</button></form>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $facts->links() }}</div>@endif
    </div>
</x-admin.layout>

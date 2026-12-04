<x-admin.layout :title="__('Top lista i glasanje')">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="stat"><p class="a-label">{{ __('Glasova ove nedelje (:weekkey)', ['weekkey' => $weekKey]) }}</p><p class="stat-value">{{ $votesWeek }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Glasača ove nedelje') }}</p><p class="stat-value">{{ $votersWeek }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Pesama u glasanju') }}</p><p class="stat-value">{{ $votable->count() }}</p></div>
    </div>
    <p class="mt-3 text-xs text-muted">{{ __('Zaštita: jedan glas po pesmi nedeljno po pregledaču i IP adresi, ograničen broj glasova nedeljno (:value), anti-bot provere i rate limit. Završene nedelje i meseci arhiviraju se automatski (cron).', ['value' => setting('chart.votes_per_week', 5)]) }}</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        @foreach (['weekly' => [__('Nedeljna lista'), $weekly, $weekKey], 'monthly' => [__('Mesečna lista'), $monthly, $monthKey]] as $type => [$label, $rows, $key])
            <div class="a-card">
                <div class="flex items-center border-b border-line p-4">
                    <h2 class="font-display text-xl text-cream">{{ __((string) ($label)) }} · {{ $key }} {{ __('(uživo)') }}</h2>
                    <form method="POST" action="{{ route('admin.chart.snapshot') }}" class="ml-auto" onsubmit="return window.confirm(@js(__('Arhivirati trenutne rezultate za :key? Postojeći arhivski zapis za isti period biće zamenjen.', ['key' => $key])))">@csrf<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="key" value="{{ $key }}"><button class="a-btn a-btn-ghost a-btn-sm">{{ __('Arhiviraj sada') }}</button></form>
                </div>
                <table class="a-table"><tbody>
                    @forelse ($rows as $r)<tr><td class="w-10 font-display text-xl text-accent">{{ $r->position }}</td><td>{{ $r->track->label() }}</td><td class="text-right">{{ $r->votes }}</td></tr>
                    @empty<tr><td class="py-6 text-center text-muted">{{ __('Još nema glasova u ovom periodu.') }}</td></tr>@endforelse
                </tbody></table>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.chart.votable') }}" class="a-card mt-6 p-5"
          x-data="{ list: @js($votable->map(fn ($t) => ['id' => $t->id, 'label' => $t->label()])->values()), q: '', res: [],
                async search() { if (this.q.length < 2) { this.res = []; return; } const r = await fetch(@js(route('admin.tracks.search')) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } }); this.res = await r.json(); },
                add(t) { if (!this.list.some(x => x.id === t.id)) this.list.push(t); } }">
        @csrf @method('PUT')
        <h2 class="font-display text-xl text-cream">{{ __('Pesme u glasanju') }}</h2>
        <p class="mb-3 text-xs text-muted">{{ __('Posetioci mogu glasati samo za pesme sa ove liste. Pesme se dodaju iz muzičke arhive.') }}</p>
        <div class="relative mb-3 max-w-xl">
            <input x-model="q" @input.debounce.300ms="search()" class="a-input" placeholder="{{ __('Pretraži arhivu i dodaj pesmu…') }}">
            <div x-show="res.length" @click.outside="res = []" class="absolute inset-x-0 z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-line bg-panel">
                <template x-for="t in res" :key="t.id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-white/5" @click="add(t)" x-text="t.label"></button></template>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <template x-for="(t, i) in list" :key="t.id">
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-black/30 py-1 pl-3 pr-1 text-sm"><input type="hidden" name="tracks[]" :value="t.id"><span x-text="t.label"></span><button type="button" class="h-6 w-6 rounded-full hover:bg-red-900/60" @click="list.splice(i, 1)">✕</button></span>
            </template>
            <p x-show="!list.length" class="text-sm text-muted">{{ __('Lista je prazna – glasanje nije moguće dok ne dodate pesme.') }}</p>
        </div>
        <button class="a-btn a-btn-primary mt-4">{{ __('Sačuvaj listu za glasanje') }}</button>
    </form>

    <div class="a-card mt-6">
        <h2 class="border-b border-line p-4 font-display text-xl text-cream">{{ __('Arhiva rezultata') }}</h2>
        <table class="a-table"><tbody>
            @forelse ($snapshots as $s)
                <tr><td>{{ $s->period_type === 'weekly' ? __('Nedeljna') : __('Mesečna') }} · {{ $s->period_key }}</td><td>{{ $s->total_votes }} {{ __('glasova') }}</td><td class="text-right"><a href="{{ route('admin.chart.show', $s) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Prikaži') }}</a></td></tr>
            @empty
                <tr><td class="py-6 text-center text-muted">{{ __('Još nema arhiviranih rezultata.') }}</td></tr>
            @endforelse
        </tbody></table>
        <div class="p-3">{{ $snapshots->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

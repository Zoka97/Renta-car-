<x-admin.layout :title="__('AI urednik enciklopedije')" :subtitle="__('Kompletnost enciklopedije, odrednice koje nedostaju i AI predlozi sa izvorima. Ništa se ne upisuje bez urednika.')">
    @php
        $c = fn ($k) => old($k, $agent->cfg($k));
        $bar = fn (int $p) => $p >= 80 ? 'bg-green-500' : ($p >= 50 ? 'bg-orange-400' : 'bg-red-500');
        $sBadge = ['pending' => 'badge-orange', 'applied' => 'badge-green', 'rejected' => 'badge-gray'];
        $state = $agent->killed_at || ! $agent->is_enabled ? 'disabled' : (! app(\App\Services\Ai\AiGateway::class)->configured() ? 'not_connected' : ($blocked ? 'error' : 'active'));
    @endphp

    <div class="mb-6 grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2" data-encyclopedia-overall="{{ $report['overall'] }}">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-display text-2xl text-cream">{{ __('Kompletnost') }}</h2>
                <span class="text-3xl font-bold text-cream">{{ $report['overall'] }}%</span>
                <span class="text-xs text-muted">{{ __('prosek: bendovi, solo izvođači, albumi, izdavači, festivali') }}</span>
                <form method="POST" action="{{ route('admin.encyclopedia-ai.scan') }}" class="ml-auto">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Preračunaj i potraži duplikate') }}</button></form>
            </div>
            <p class="mt-1 text-xs text-muted">{{ __('Računa se iz podataka u bazi (bez AI). Ažurirano: :t', ['t' => \Illuminate\Support\Carbon::parse($report['at'])->format('d.m.Y H:i')]) }}</p>
            <div class="mt-4 overflow-x-auto">
                <table class="a-table">
                    <thead><tr><th>{{ __('Kategorija') }}</th><th class="text-right">{{ __('Unosa') }}</th><th class="w-48">{{ __('Popunjenost') }}</th><th>{{ __('Najslabija polja') }}</th></tr></thead>
                    <tbody>
                    @foreach ($report['categories'] as $key => $cat)
                        <tr data-category="{{ $key }}">
                            <td class="text-sm text-cream">{{ __($cat['label']) }}</td>
                            <td class="text-right text-sm">{{ number_format($cat['total'], 0, ',', '.') }}</td>
                            <td><div class="flex items-center gap-2"><div class="h-2 w-28 overflow-hidden rounded bg-white/10"><div class="h-2 {{ $bar($cat['pct']) }}" style="width: {{ $cat['pct'] }}%"></div></div><span class="text-xs">{{ $cat['pct'] }}%</span></div></td>
                            <td class="text-xs text-muted">@foreach ($cat['weakest'] as $f => $p){{ __($f) }} {{ $p }}%@if (! $loop->last), @endif @endforeach</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($thin)
                <p class="mt-3 text-sm text-orange-300">{{ __('Slabo popunjeno:') }} {{ implode(' · ', $thin) }}</p>
            @endif
        </div>

        <div class="space-y-5">
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Izvođači po državama') }}</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($report['countries'] as $country => $row)
                        <li class="flex justify-between gap-2"><span>{{ __($country) }}</span><span class="text-muted">{{ $row['n'] }} · {{ $row['pct'] }}%</span></li>
                    @endforeach
                </ul>
                <h3 class="stat-label mt-4">{{ __('Po decenijama (izvođači / albumi)') }}</h3>
                <ul class="mt-2 grid grid-cols-2 gap-x-4 text-xs text-muted">
                    @foreach (collect(array_keys($report['decades']))->merge(array_keys($report['album_decades'] ?? []))->unique()->sort() as $d)
                        <li class="flex justify-between"><span>{{ is_numeric($d) ? $d.'-e' : __('nepoznato') }}</span><span>{{ $report['decades'][$d] ?? 0 }} / {{ $report['album_decades'][$d] ?? 0 }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="a-card p-5" data-encyclopedia-state="{{ $state }}">
                <div class="flex flex-wrap items-center gap-2"><h2 class="font-display text-xl text-cream">{{ __('Agent') }}</h2><x-admin.status :state="$state" /></div>
                @if ($blocked)<p class="mt-1 text-sm text-orange-300">{{ $blocked }}</p>@endif
                <p class="mt-2 text-sm text-muted">{{ __('Mesec / budžet') }}: ${{ number_format($monthCost, 2) }} / ${{ number_format((float) $agent->monthly_budget_usd, 2) }}</p>
                <p class="text-sm text-muted">{{ __('Noćni rad: :h h, :n odrednica', ['h' => $agent->cfg('run_hour'), 'n' => $agent->cfg('research_per_day')]) }} · {{ $agent->cfg('schedule_on') ? __('uključeno') : __('isključeno') }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if (! $agent->killed_at)
                        <form method="POST" action="{{ route('admin.ai.agents.kill', $agent) }}" onsubmit="return window.confirm(@js(__('Odmah zaustaviti agenta?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('■ Kill switch') }}</button></form>
                    @endif
                    @if ($canManage)
                        <form method="POST" action="{{ route('admin.ai.agents.toggle', $agent) }}">@csrf<input type="hidden" name="enabled" value="{{ $agent->is_enabled ? 0 : 1 }}"><button class="a-btn {{ $agent->is_enabled ? 'a-btn-ghost' : 'a-btn-primary' }} a-btn-sm">{{ $agent->is_enabled ? __('Isključi') : __('Uključi') }}</button></form>
                    @endif
                    <a href="{{ route('admin.ai.runs.index', ['agent' => 'encyclopedia']) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Dnevnik AI aktivnosti') }}</a>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-6 grid gap-5 xl:grid-cols-3">
        <div class="a-card overflow-x-auto xl:col-span-2">
            <div class="flex flex-wrap items-center gap-2 border-b border-line p-4">
                <h2 class="mr-auto font-display text-2xl text-cream">{{ __('Predlozi') }}</h2>
                @foreach (['pending' => __('Čekaju pregled'), 'applied' => __('Primenjeni'), 'rejected' => __('Odbijeni'), 'all' => __('Svi')] as $k => $l)
                    <a href="{{ route('admin.encyclopedia-ai.index', ['status' => $k, 'kind' => $kind]) }}" class="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}">{{ $l }} @if (isset($counts[$k]))<span class="text-muted">({{ $counts[$k] }})</span>@endif</a>
                @endforeach
                <select class="a-input !w-44" onchange="location.href=this.value">
                    <option value="{{ route('admin.encyclopedia-ai.index', ['status' => $status]) }}">{{ __('Sve vrste') }}</option>
                    @foreach (\App\Models\EncyclopediaSuggestion::KINDS as $k => $l)<option value="{{ route('admin.encyclopedia-ai.index', ['status' => $status, 'kind' => $k]) }}" @selected($kind === $k)>{{ __($l) }}</option>@endforeach
                </select>
            </div>
            <table class="a-table">
                <thead><tr><th>{{ __('Odrednica') }}</th><th>{{ __('Vrsta') }}</th><th>{{ __('Podaci') }}</th><th>{{ __('Potvrđenost') }}</th><th>{{ __('Poreklo') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($suggestions as $s)
                    <tr>
                        <td class="max-w-xs"><a href="{{ route('admin.encyclopedia-ai.show', $s) }}" class="text-cream hover:text-accent">{{ $s->name }}</a> <span class="text-xs text-muted">{{ __(\App\Models\EncyclopediaSuggestion::ENTITY_TYPES[$s->entity_type] ?? $s->entity_type) }}</span></td>
                        <td class="text-xs">{{ __(\App\Models\EncyclopediaSuggestion::KINDS[$s->kind] ?? $s->kind) }}</td>
                        <td class="text-xs text-muted">
                            @if ($s->kind === 'fill_fields'){{ __(':f polja, :c razlika', ['f' => count((array) data_get($s->payload, 'facts', [])), 'c' => count((array) $s->conflicts)]) }}@if (data_get($s->payload, 'members')), {{ count(data_get($s->payload, 'members')) }} {{ __('članova') }}@endif @if (data_get($s->payload, 'albums')), {{ count(data_get($s->payload, 'albums')) }} {{ __('albuma') }}@endif
                            @elseif ($s->kind === 'duplicate'){{ implode(' / ', (array) data_get($s->payload, 'names', [])) }}
                            @else{{ \Illuminate\Support\Str::limit((string) data_get($s->payload, 'facts.summary_sr'), 80) }}@endif
                        </td>
                        <td class="text-xs">{{ $s->confidence }}%</td>
                        <td class="text-xs">{{ ['encyclopedia' => __('AI urednik'), 'trivia' => __('Zanimljivosti'), 'editor' => __('Urednik')][$s->origin] ?? $s->origin }}</td>
                        <td><span class="badge {{ $sBadge[$s->status] ?? 'badge-gray' }}">{{ __(\App\Models\EncyclopediaSuggestion::STATUSES[$s->status] ?? $s->status) }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.encyclopedia-ai.show', $s) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ __('Nema predloga u ovoj listi.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $suggestions->links() }}</div>
        </div>

        <div class="space-y-5">
            <div class="a-card overflow-x-auto">
                <h2 class="p-4 font-display text-xl text-cream">{{ __('Prvo dopuniti') }}</h2>
                <p class="px-4 text-xs text-muted">{{ __('Najslušaniji izvođači sa najmanje podataka.') }}</p>
                <ul class="divide-y divide-line text-sm">
                    @forelse ($gaps as $a)
                        <li class="flex items-center gap-2 px-4 py-2">
                            <a href="{{ route('admin.artists.edit', $a) }}" class="flex-1 text-cream hover:text-accent">{{ $a->name }}</a>
                            <span class="text-xs text-muted">{{ $a->completeness }}%</span>
                            @if ($canManage && ! $blocked)
                                <form method="POST" action="{{ route('admin.encyclopedia-ai.research') }}">@csrf<input type="hidden" name="type" value="artist"><input type="hidden" name="id" value="{{ $a->id }}"><button class="a-btn a-btn-ghost a-btn-sm" title="{{ __('AI istraživanje sa izvorima') }}">{{ __('Istraži') }}</button></form>
                            @endif
                        </li>
                    @empty
                        <li class="px-4 py-3 text-muted">{{ __('Nema izvođača ispod 80% kompletnosti.') }}</li>
                    @endforelse
                </ul>
            </div>
            @if ($canManage)
                <form method="POST" action="{{ route('admin.encyclopedia-ai.discover') }}" class="a-card space-y-3 p-5">@csrf
                    <h2 class="font-display text-xl text-cream">{{ __('Pronađi odrednice koje nedostaju') }}</h2>
                    <select name="type" class="a-input">@foreach (\App\Models\EncyclopediaSuggestion::ENTITY_TYPES as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
                    <select name="country" class="a-input"><option value="">{{ __('Sve ex-Yu države') }}</option>@foreach (\App\Services\Ai\EncyclopediaCurator::COUNTRIES as $ct)<option value="{{ $ct }}">{{ __($ct) }}</option>@endforeach</select>
                    <select name="decade" class="a-input"><option value="">{{ __('Sve decenije') }}</option>@foreach (range(1950, 2020, 10) as $d)<option value="{{ $d }}">{{ $d }}-e</option>@endforeach</select>
                    <button class="a-btn a-btn-primary" @disabled($blocked)>{{ __('Pretraži (AI + web)') }}</button>
                    <p class="a-help">{{ __('Svaki predlog mora imati izvor; postojeće odrednice, nazivi i ranije odbijeni predlozi se preskaču.') }}</p>
                </form>
            @endif
        </div>
    </div>

    @if ($canManage)
        <form method="POST" action="{{ route('admin.encyclopedia-ai.settings') }}" class="a-card mb-6 space-y-4 p-5">@csrf @method('PUT')
            <h2 class="font-display text-2xl text-cream">{{ __('Pravila agenta') }}</h2>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="schedule_on" value="1" @checked($c('schedule_on'))> {{ __('Noćno dopunjavanje (najslabije odrednice)') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="discover_weekly" value="1" @checked($c('discover_weekly'))> {{ __('Ponedeljkom: traži odrednice koje nedostaju') }}</label>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="a-label" for="rh">{{ __('Sat noćnog rada (0–23)') }}</label><input id="rh" type="number" min="0" max="23" name="run_hour" value="{{ $c('run_hour') }}" class="a-input"></div>
                <div><label class="a-label" for="rpd">{{ __('Odrednica po noći (0–20)') }}</label><input id="rpd" type="number" min="0" max="20" name="research_per_day" value="{{ $c('research_per_day') }}" class="a-input"></div>
                <div><label class="a-label" for="dc">{{ __('Novih predloga po pretrazi') }}</label><input id="dc" type="number" min="1" max="20" name="discover_count" value="{{ $c('discover_count') }}" class="a-input"></div>
                <div><label class="a-label" for="ms">{{ __('Najviše web pretraga po odrednici') }}</label><input id="ms" type="number" min="1" max="15" name="max_searches" value="{{ $c('max_searches') }}" class="a-input"></div>
                <div><label class="a-label" for="mns">{{ __('Nezavisnih izvora za „potvrđeno“') }}</label><input id="mns" type="number" min="1" max="5" name="min_sources" value="{{ $c('min_sources') }}" class="a-input"></div>
                <div><label class="a-label" for="rad">{{ __('Ponovo istraži posle (dana)') }}</label><input id="rad" type="number" min="7" max="730" name="research_again_after_days" value="{{ $c('research_again_after_days') }}" class="a-input"></div>
                <div><label class="a-label" for="model">{{ __('Model') }}</label><select id="model" name="model" class="a-input"><option value="">{{ __('Podrazumevani model') }}</option>@foreach ($models as $id => $m)@if ($m['web_search'])<option value="{{ $id }}" @selected(old('model', $agent->model) === $id)>{{ __((string) $m['label']) }}</option>@endif @endforeach</select></div>
                <div><label class="a-label" for="bud">{{ __('Mesečni budžet (USD)') }}</label><input id="bud" type="number" step="0.01" min="0" name="monthly_budget_usd" value="{{ old('monthly_budget_usd', $agent->monthly_budget_usd) }}" class="a-input"></div>
                <div><label class="a-label" for="drl">{{ __('Dnevni limit AI zahteva') }}</label><input id="drl" type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $agent->daily_request_limit) }}" class="a-input"></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="td">{{ __('Pouzdani izvori (domen po redu)') }}</label><textarea id="td" name="trusted_domains" rows="5" class="a-input font-mono text-xs">{{ $c('trusted_domains') }}</textarea></div>
                <div><label class="a-label" for="bd">{{ __('Nepouzdani izvori (nikada se ne koriste)') }}</label><textarea id="bd" name="blocked_domains" rows="5" class="a-input font-mono text-xs">{{ $c('blocked_domains') }}</textarea></div>
            </div>
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
        </form>
    @endif

    <div class="a-card overflow-x-auto">
        <h2 class="p-4 font-display text-2xl text-cream">{{ __('Poslednje AI aktivnosti') }}</h2>
        @include('admin.ai._runs-table', ['runs' => $runs])
    </div>
</x-admin.layout>

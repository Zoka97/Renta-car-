<x-admin.layout title="Pravila agenta: {{ $agent->name }}">
    @include('admin.ai._tabs')
    @php
        $c = fn ($k) => old('config.'.$k, $agent->cfg($k, \App\Models\AiAgent::defaults()[$agent->key]['config'][$k] ?? null));
        $n = fn ($k) => (bool) data_get($agent->notifications, $k);
        $num = fn ($k, $label, $step = 1, $help = null) => compact('k', 'label', 'step', 'help');
    @endphp
    <form method="POST" action="{{ route('admin.ai.agents.update', $agent) }}" class="space-y-6">@csrf @method('PUT')
        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">Režim rada, model i limiti</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <span class="a-label">Režim autonomije</span>
                    @foreach (\App\Models\AiAgent::MODES as $k => $l)
                        <label class="mt-1 flex items-start gap-2 text-sm"><input type="radio" name="mode" value="{{ $k }}" @checked(old('mode', $agent->mode) === $k) class="mt-1"> {{ $l }}</label>
                    @endforeach
                    @if ($agent->key === 'historian')
                        <p class="mt-2 text-xs text-muted">Dugački članci se u svakom režimu čuvaju kao „Čeka odobrenje“. Automatski se mogu objaviti samo kratke zanimljivosti, i to samo ako ih ispod izričito dozvolite.</p>
                    @else
                        <p class="mt-2 text-xs text-muted">Pretnje se uvek prosleđuju moderatoru. Pesma koja nije u bazi ili nema prava za emitovanje nikada ne ulazi u red – to proverava kod, ne AI.</p>
                    @endif
                </div>
                <div>
                    <label class="a-label" for="model">Model</label>
                    <select id="model" name="model" class="a-input">
                        <option value="">Podrazumevani ({{ $models[setting('ai.default_model', config('exyu_ai.default_model'))]['label'] ?? '' }})</option>
                        @foreach ($models as $id => $m)<option value="{{ $id }}" @selected(old('model', $agent->model) === $id)>{{ $m['label'] }}{{ $agent->key === 'historian' && ! $m['web_search'] ? ' – bez web pretrage, nije za istoričara' : '' }}</option>@endforeach
                    </select>
                </div>
                <div><label class="a-label" for="drl">Dnevni limit AI zahteva</label><input id="drl" type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $agent->daily_request_limit) }}" class="a-input"></div>
                <div><label class="a-label" for="mb">Mesečni budžet agenta (USD)</label><input id="mb" type="number" min="0" step="0.01" name="monthly_budget_usd" value="{{ old('monthly_budget_usd', $agent->monthly_budget_usd) }}" class="a-input"></div>
            </div>
        </div>

        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">Pravila i zadaci</h2>
            @if ($agent->key === 'historian')
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="a-label" for="freq">Učestalost automatskog rada</label>
                        <select id="freq" name="config[frequency]" class="a-input">@foreach (['off' => 'Isključeno (samo ručno)', 'daily' => 'Svakog dana', 'weekly' => 'Jednom nedeljno'] as $k => $l)<option value="{{ $k }}" @selected($c('frequency') === $k)>{{ $l }}</option>@endforeach</select></div>
                    @foreach ([$num('run_hour', 'Sat pokretanja (0–23)'), $num('topics_per_run', 'Novih tema po pokretanju'), $num('articles_per_run', 'Članaka po pokretanju'), $num('facts_per_run', 'Zanimljivosti po pokretanju'),
                        $num('min_confidence', 'Min. pouzdanost za auto-objavu (%)'), $num('min_sources', 'Min. broj proverenih izvora'), $num('max_searches', 'Maks. web pretraga po koraku')] as $f)
                        <div><label class="a-label" for="c_{{ $f['k'] }}">{{ $f['label'] }}</label><input id="c_{{ $f['k'] }}" type="number" min="0" name="config[{{ $f['k'] }}]" value="{{ $c($f['k']) }}" class="a-input"></div>
                    @endforeach
                </div>
                <fieldset class="mt-5"><legend class="a-label">Teme koje agent obrađuje</legend>
                    <div class="grid gap-1 sm:grid-cols-2">@foreach ($categories as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="config[categories][]" value="{{ $k }}" @checked(in_array($k, (array) $c('categories'), true))> {{ $l }}</label>@endforeach</div>
                </fieldset>
                <fieldset class="mt-5"><legend class="a-label">Unapred odobreni tipovi za automatsku objavu (samo u automatskom režimu)</legend>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="config[auto_publish_types][]" value="fact" @checked(in_array('fact', (array) $c('auto_publish_types'), true))> Kratke zanimljivosti (sa izvorom i pouzdanošću iznad minimuma)</label>
                    <p class="mt-1 text-xs text-muted">Dugački članci i objave za društvene mreže se nikada ne objavljuju automatski.</p>
                </fieldset>
                @foreach ((array) $c('languages') as $l)<input type="hidden" name="config[languages][]" value="{{ $l }}">@endforeach
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['moderate_messages' => 'Moderiši poruke slušalaca', 'process_requests' => 'Obrađuj muzičke želje', 'use_ai_for_messages' => 'Koristi AI za klasifikaciju poruka (inače samo pravila)', 'use_ai_for_ambiguous' => 'Koristi AI kada pretraga pesme nije jednoznačna'] as $k => $l)
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="config[{{ $k }}]" value="0"><input type="checkbox" name="config[{{ $k }}]" value="1" @checked($c($k))> {{ $l }}</label>
                    @endforeach
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    @foreach ([['approve_threshold', 'Prag sigurnosti za automatsko odobrenje (0–1)'], ['reject_threshold', 'Prag sigurnosti za automatsko odbijanje (0–1)'], ['match_threshold', 'Prag za siguran pronalazak pesme (0–1)'], ['ambiguous_threshold', 'Donji prag „možda je ova pesma“ (0–1)']] as [$k, $l])
                        <div><label class="a-label" for="c_{{ $k }}">{{ $l }}</label><input id="c_{{ $k }}" type="number" min="0" max="1" step="0.01" name="config[{{ $k }}]" value="{{ $c($k) }}" class="a-input"></div>
                    @endforeach
                    @foreach ([$num('repeat_minutes', 'Ista pesma ne ponovo pre (min)'), $num('artist_separation_minutes', 'Razmak istog izvođača (min)'), $num('max_per_listener_day', 'Maks. želja po slušaocu dnevno'),
                        $num('max_queue', 'Maks. pesama u redu'), $num('max_sent_per_hour', 'Maks. poslatih želja na sat'), $num('hours_from', 'Želje se šalju od (sat)'), $num('hours_to', 'do (sat, 24 = ponoć)'), $num('request_expiry_hours', 'Neposlate želje ističu posle (h)')] as $f)
                        <div><label class="a-label" for="c_{{ $f['k'] }}">{{ $f['label'] }}</label><input id="c_{{ $f['k'] }}" type="number" min="0" name="config[{{ $f['k'] }}]" value="{{ $c($f['k']) }}" class="a-input"></div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">Obaveštenja</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['escalation' => 'Kada je potrebna odluka moderatora', 'errors' => 'Greške i neuspele operacije', 'budget' => 'Potrošen budžet / limit', 'drafts' => 'Novi nacrti za odobrenje'] as $k => $l)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notifications[{{ $k }}]" value="1" @checked($n($k))> {{ $l }}</label>
                @endforeach
            </div>
        </div>
        <button class="a-btn a-btn-primary">Sačuvaj pravila</button>
    </form>
</x-admin.layout>

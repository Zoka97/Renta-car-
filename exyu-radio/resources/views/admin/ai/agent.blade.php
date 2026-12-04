<x-admin.layout :title="__('Pravila agenta: :name', ['name' => stored_text($agent->name)])">
    @php
        $c = fn ($k) => old('config.'.$k, $agent->cfg($k, \App\Models\AiAgent::defaults()[$agent->key]['config'][$k] ?? null));
        $n = fn ($k) => (bool) data_get($agent->notifications, $k);
        $num = fn ($k, $label, $step = 1, $help = null) => compact('k', 'label', 'step', 'help');
    @endphp
    <form method="POST" action="{{ route('admin.ai.agents.update', $agent) }}" class="space-y-6">@csrf @method('PUT')
        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">{{ __('Režim rada, model i limiti') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <span class="a-label">{{ __('Režim autonomije') }}</span>
                    @foreach (\App\Models\AiAgent::MODES as $k => $l)
                        <label class="mt-1 flex items-start gap-2 text-sm"><input type="radio" name="mode" value="{{ $k }}" @checked(old('mode', $agent->mode) === $k) class="mt-1"> {{ __((string) ($l)) }}</label>
                    @endforeach
                    @if ($agent->key === 'historian')
                        <p class="mt-2 text-xs text-muted">{{ __('Dugački članci čekaju odobrenje, osim ako vlasnik ispod ne uključi automatsko objavljivanje članaka. Kratke zanimljivosti se objavljuju automatski samo u automatskom režimu i samo ako ih ispod izričito dozvolite.') }}</p>
                    @elseif ($agent->key === 'seo')
                        <p class="mt-2 text-xs text-muted">{{ __('SEO agent u svakom režimu samo predlaže. Jedini izuzetak: u automatskom režimu, ako to ispod izričito dozvolite, sme da popuni') }} <strong>{{ __('prazan') }}</strong> {{ __('SEO naslov i opis – nikada ne menja postojeće.') }}</p>
                    @else
                        <p class="mt-2 text-xs text-muted">{{ __('Pretnje se uvek prosleđuju moderatoru. Pesma koja nije u bazi ili nema prava za emitovanje nikada ne ulazi u red – to proverava kod, ne AI.') }}</p>
                    @endif
                </div>
                <div>
                    <label class="a-label" for="model">{{ __('Model') }}</label>
                    <select id="model" name="model" class="a-input">
                        <option value="">{{ __('Podrazumevani (:models)', ['models' => $models[setting('ai.default_model', config('exyu_ai.default_model'))]['label'] ?? '']) }}</option>
                        @foreach ($models as $id => $m)<option value="{{ $id }}" @selected(old('model', $agent->model) === $id)>{{ __((string) ($m['label'])) }}{{ $agent->key === 'historian' && ! $m['web_search'] ? __(' – bez web pretrage, nije za istoričara') : '' }}</option>@endforeach
                    </select>
                </div>
                <div><label class="a-label" for="drl">{{ __('Dnevni limit AI zahteva') }}</label><input id="drl" type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $agent->daily_request_limit) }}" class="a-input"></div>
                <div><label class="a-label" for="mb">{{ __('Mesečni budžet agenta (USD)') }}</label><input id="mb" type="number" min="0" step="0.01" name="monthly_budget_usd" value="{{ old('monthly_budget_usd', $agent->monthly_budget_usd) }}" class="a-input"></div>
            </div>
        </div>

        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">{{ __('Pravila i zadaci') }}</h2>
            @if ($agent->key === 'historian')
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="a-label" for="freq">{{ __('Učestalost automatskog rada') }}</label>
                        <select id="freq" name="config[frequency]" class="a-input">@foreach (['off' => __('Isključeno (samo ručno)'), 'daily' => __('Svakog dana'), 'weekly' => __('Jednom nedeljno')] as $k => $l)<option value="{{ $k }}" @selected($c('frequency') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select></div>
                    @foreach ([$num('run_hour', __('Sat pokretanja (0–23)')), $num('topics_per_run', __('Novih tema po pokretanju')), $num('articles_per_run', __('Članaka po pokretanju')), $num('facts_per_run', __('Zanimljivosti po pokretanju')),
                        $num('min_confidence', __('Min. pouzdanost za auto-objavu (%)')), $num('min_sources', __('Min. broj proverenih izvora')), $num('max_searches', __('Maks. web pretraga po koraku'))] as $f)
                        <div><label class="a-label" for="c_{{ $f['k'] }}">{{ __((string) ($f['label'])) }}</label><input id="c_{{ $f['k'] }}" type="number" min="0" name="config[{{ $f['k'] }}]" value="{{ $c($f['k']) }}" class="a-input"></div>
                    @endforeach
                </div>
                <fieldset class="mt-5"><legend class="a-label">{{ __('Teme koje agent obrađuje') }}</legend>
                    <div class="grid gap-1 sm:grid-cols-2">@foreach ($categories as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="config[categories][]" value="{{ $k }}" @checked(in_array($k, (array) $c('categories'), true))> {{ __((string) ($l)) }}</label>@endforeach</div>
                </fieldset>
                <fieldset class="mt-5"><legend class="a-label">{{ __('Unapred odobreni tipovi za automatsku objavu (samo u automatskom režimu)') }}</legend>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="config[auto_publish_types][]" value="fact" @checked(in_array('fact', (array) $c('auto_publish_types'), true))> {{ __('Kratke zanimljivosti (sa izvorom i pouzdanošću iznad minimuma)') }}</label>
                    <p class="mt-1 text-xs text-muted">{{ __('Objave za društvene mreže se nikada ne objavljuju automatski.') }}</p>
                </fieldset>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="a-label" for="c_ws">{{ __('Stil pisanja') }}</label>
                        <select id="c_ws" name="config[writing_style]" class="a-input">@foreach (\App\Services\Ai\WritingStyle::OPTIONS as $k => $l)<option value="{{ $k }}" @selected($c('writing_style') === $k)>{{ __($l) }}</option>@endforeach</select>
                        <p class="a-help">{{ __('Stil menja samo ton teksta. Pravila o činjenicama važe u svakom stilu.') }}</p></div>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="flex items-start gap-2 text-sm"><input type="hidden" name="config[photos]" value="0"><input type="checkbox" name="config[photos]" value="1" class="mt-1" @checked($c('photos'))> <span>{{ __('Prave fotografije uz članak (naslovna + fotografije u tekstu)') }}<span class="a-help block">{{ __('Samo iz izvora sa dozvolom: vaša Media Library, Wikimedia Commons, Openverse (Creative Commons). AI pregleda svaku fotografiju; ako nijedna ne odgovara temi, članak dobija grafiku kategorije.') }}</span></span></label>
                    <div><label class="a-label" for="c_photos_max">{{ __('Najviše fotografija po članku (1–5)') }}</label><input id="c_photos_max" type="number" min="1" max="5" name="config[photos_max]" value="{{ $c('photos_max') }}" class="a-input"></div>
                </div>
                <fieldset class="mt-5" data-historian-auto="{{ $c('auto_publish_articles') ? 'on' : 'off' }}"><legend class="a-label">{{ __('Automatsko objavljivanje članaka (bez odobrenja)') }}</legend>
                    @if (auth()->user()->isOwner())
                        <label class="flex items-start gap-2 text-sm"><input type="hidden" name="config[auto_publish_articles]" value="0"><input type="checkbox" name="config[auto_publish_articles]" value="1" class="mt-1" @checked($c('auto_publish_articles'))> <span>{{ __('AI istoričar sam objavljuje članke koji prođu SVE provere kvaliteta (druga provera činjenica, originalnost, izvori, jezik, SEO, fotografija) i imaju pouzdanost iznad minimuma. Članak koji ne prođe čeka urednika.') }}</span></label>
                    @else
                        <input type="hidden" name="config[auto_publish_articles]" value="{{ $c('auto_publish_articles') ? 1 : 0 }}">
                        <p class="text-sm text-muted">{{ $c('auto_publish_articles') ? __('Uključeno.') : __('Isključeno.') }} {{ __('Ovo podešavanje može da menja samo vlasnik sistema.') }}</p>
                    @endif
                </fieldset>
                @foreach ((array) $c('languages') as $l)<input type="hidden" name="config[languages][]" value="{{ __((string) ($l)) }}">@endforeach
            @elseif ($agent->key === 'seo')
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="a-label" for="sfreq">{{ __('Automatski rad') }}</label>
                        <select id="sfreq" name="config[frequency]" class="a-input">@foreach (['off' => __('Isključeno (samo ručno)'), 'weekly' => __('Nedeljno, uz SEO izveštaj (ponedeljkom)')] as $k => $l)<option value="{{ $k }}" @selected($c('frequency') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select></div>
                    @foreach ([$num('meta_per_run', 'SEO naslov/opis predloga nedeljno'), $num('alt_per_run', 'ALT predloga nedeljno'), $num('topics_per_run', __('Predloga tema nedeljno'))] as $f)
                        <div><label class="a-label" for="c_{{ $f['k'] }}">{{ __((string) ($f['label'])) }}</label><input id="c_{{ $f['k'] }}" type="number" min="0" max="50" name="config[{{ $f['k'] }}]" value="{{ $c($f['k']) }}" class="a-input"></div>
                    @endforeach
                </div>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach (['weekly_summary' => __('AI rezime i prioriteti u nedeljnom izveštaju'), 'review_duplicates' => __('AI procena mogućih duplikata'), 'auto_fill_empty_meta' => __('Samo u automatskom režimu: popuni PRAZAN SEO naslov i opis (postojeći se nikad ne menjaju)')] as $k => $l)
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="config[{{ $k }}]" value="0"><input type="checkbox" name="config[{{ $k }}]" value="1" @checked($c($k))> {{ __((string) ($l)) }}</label>
                    @endforeach
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="a-label" for="c_ws">{{ __('Stil pisanja') }}</label>
                        <select id="c_ws" name="config[writing_style]" class="a-input">@foreach (\App\Services\Ai\WritingStyle::OPTIONS as $k => $l)<option value="{{ $k }}" @selected($c('writing_style') === $k)>{{ __($l) }}</option>@endforeach</select>
                        <p class="a-help">{{ __('Stil menja samo ton teksta. Pravila o činjenicama važe u svakom stilu.') }}</p></div>
                </div>
                <p class="mt-3 text-xs text-muted">{{ __('ALT predlozi šalju sliku modelu (umanjenu verziju). Model ne prepoznaje osobe po licu – imena navodi samo kada ih sajt već navodi uz sliku.') }}</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['moderate_messages' => __('Moderiši poruke slušalaca'), 'process_requests' => __('Obrađuj muzičke želje'), 'use_ai_for_messages' => __('Koristi AI za klasifikaciju poruka (inače samo pravila)'), 'use_ai_for_ambiguous' => __('Koristi AI kada pretraga pesme nije jednoznačna')] as $k => $l)
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="config[{{ $k }}]" value="0"><input type="checkbox" name="config[{{ $k }}]" value="1" @checked($c($k))> {{ __((string) ($l)) }}</label>
                    @endforeach
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    @foreach ([['approve_threshold', __('Prag sigurnosti za automatsko odobrenje (0–1)')], ['reject_threshold', __('Prag sigurnosti za automatsko odbijanje (0–1)')], ['match_threshold', __('Prag za siguran pronalazak pesme (0–1)')], ['ambiguous_threshold', __('Donji prag „možda je ova pesma“ (0–1)')]] as [$k, $l])
                        <div><label class="a-label" for="c_{{ $k }}">{{ __((string) ($l)) }}</label><input id="c_{{ $k }}" type="number" min="0" max="1" step="0.01" name="config[{{ $k }}]" value="{{ $c($k) }}" class="a-input"></div>
                    @endforeach
                    @foreach ([$num('repeat_minutes', __('Ista pesma ne ponovo pre (min)')), $num('artist_separation_minutes', __('Razmak istog izvođača (min)')), $num('max_per_listener_day', __('Maks. želja po slušaocu dnevno')),
                        $num('max_queue', __('Maks. pesama u redu')), $num('max_sent_per_hour', __('Maks. poslatih želja na sat')), $num('hours_from', __('Želje se šalju od (sat)')), $num('hours_to', __('do (sat, 24 = ponoć)')), $num('request_expiry_hours', __('Neposlate želje ističu posle (h)'))] as $f)
                        <div><label class="a-label" for="c_{{ $f['k'] }}">{{ __((string) ($f['label'])) }}</label><input id="c_{{ $f['k'] }}" type="number" min="0" name="config[{{ $f['k'] }}]" value="{{ $c($f['k']) }}" class="a-input"></div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="a-card p-5">
            <h2 class="mb-4 font-display text-xl text-cream">{{ __('Obaveštenja') }}</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['escalation' => __('Kada je potrebna odluka moderatora'), 'errors' => __('Greške i neuspele operacije'), 'budget' => __('Potrošen budžet / limit'), 'drafts' => __('Novi nacrti za odobrenje')] as $k => $l)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notifications[{{ $k }}]" value="1" @checked($n($k))> {{ __((string) ($l)) }}</label>
                @endforeach
            </div>
        </div>
        <button class="a-btn a-btn-primary">{{ __('Sačuvaj pravila') }}</button>
    </form>
</x-admin.layout>

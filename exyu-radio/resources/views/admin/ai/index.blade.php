<x-admin.layout :title="__('AI agenti – kontrolna tabla')">
    @php $canManage = auth()->user()->hasPermission('ai.manage'); @endphp

    @unless ($configured && setting('ai.enabled'))
        <div class="a-card mb-6 border border-orange-400/40 p-4 text-sm">
            <span class="badge badge-orange">{{ __('Not Connected') }}</span>
            {{ __('AI agenti trenutno') }} <strong>{{ __('ne rade') }}</strong>:
            {{ ! $configured ? __('API ključ nije unet.') : __('AI je globalno isključen.') }}
            {{ __('Sve funkcije bez AI-ja (ručna moderacija, ručni red želja, pravila) rade normalno.') }}
        </div>
    @endunless

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="a-card p-4"><p class="text-xs text-muted">{{ __('Potrošnja ovog meseca') }}</p><p class="text-2xl font-bold text-cream">${{ number_format($monthTotal, 2) }}</p>
            <p class="text-xs text-muted">{{ __('globalni limit:') }} {{ (float) setting('ai.monthly_budget_usd', 0) > 0 ? '$'.number_format((float) setting('ai.monthly_budget_usd'), 2) : __('nije postavljen') }}</p></div>
        <a href="{{ route('admin.ai.drafts.index') }}" class="a-card p-4"><p class="text-xs text-muted">{{ __('Nacrti čekaju odobrenje') }}</p><p class="text-2xl font-bold text-cream">{{ $pendingDrafts }}</p></a>
        <a href="{{ route('admin.ai.decisions.index', ['open' => 1]) }}" class="a-card p-4"><p class="text-xs text-muted">{{ __('Prosleđeno moderatoru (7 dana)') }}</p><p class="text-2xl font-bold text-cream">{{ $escalations }}</p></a>
        <a href="{{ route('admin.ai.queue.index') }}" class="a-card p-4"><p class="text-xs text-muted">{{ __('Otvoren red želja') }}</p><p class="text-2xl font-bold text-cream">{{ $queueOpen }}</p></a>
        <a href="{{ route('admin.ai.queue.index') }}" class="a-card p-4"><p class="text-xs text-muted">{{ __('Streaming veza za želje') }}</p>
            @php $st = $stream->request_driver === 'none' ? 'not_connected' : ($stream->request_driver_status ?: 'unknown'); @endphp
            <p class="mt-1"><span class="badge {{ ['connected' => 'badge-green', 'waiting' => 'badge-orange', 'error' => 'badge-red'][$st] ?? 'badge-gray' }}">{{ ['not_connected' => __('Not Connected'), 'connected' => __('Povezano'), 'waiting' => __('Čeka automation softver'), 'error' => __('Greška'), 'unknown' => __('Nije provereno')][$st] ?? $st }}</span></p>
            <p class="mt-1 text-xs text-muted">{{ __((string) ($driver->label())) }}</p></a>
    </div>

    <div class="mb-6 grid gap-5 lg:grid-cols-2">
        @foreach ($agents as $a)
            @php $s = $stats[$a->key]; @endphp
            <div class="a-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-2xl text-cream">{{ stored_text($a->name) }}</h2>
                        <p class="text-xs text-muted">{{ __(\App\Models\AiAgent::MODES[$a->mode] ?? $a->mode) }}</p>
                    </div>
                    @if ($a->killed_at)<span class="badge badge-red">{{ __('Zaustavljen (kill switch)') }}</span>
                    @elseif (! $a->is_enabled)<span class="badge badge-gray">{{ __('Isključen') }}</span>
                    @elseif ($s['blocked'])<span class="badge badge-orange">{{ __('Ne radi') }}</span>
                    @else<span class="badge badge-green">{{ __('Aktivan') }}</span>@endif
                </div>
                @if ($s['blocked'])<p class="mt-2 text-sm text-orange-300">{{ $s['blocked'] }}</p>@endif
                @if ($a->killed_at)<p class="mt-1 text-xs text-muted">{{ __('Zaustavljen') }} {{ $a->killed_at->format('d.m.Y H:i') }}</p>@endif
                <dl class="mt-4 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-muted">{{ __('Model') }}</dt><dd class="text-cream">{{ $models[$a->modelId()]['label'] ?? $a->modelId() }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('Zahteva danas') }}</dt><dd class="text-cream">{{ $s['today'] }} / {{ $a->daily_request_limit }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('Mesec') }}</dt><dd class="text-cream">${{ number_format($s['month_cost'], 2) }} / ${{ number_format((float) $a->monthly_budget_usd, 2) }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('Greške (7 d)') }}</dt><dd class="{{ $s['errors'] ? 'text-red-400' : 'text-cream' }}">{{ $s['errors'] }}</dd></div>
                </dl>
                <div class="mt-4 flex flex-wrap gap-2">
                    @if (! $a->killed_at)
                        <form method="POST" action="{{ route('admin.ai.agents.kill', $a) }}" onsubmit="return window.confirm(@js(__('Odmah zaustaviti agenta?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('■ Kill switch') }}</button></form>
                    @endif
                    @if ($canManage)
                        <form method="POST" action="{{ route('admin.ai.agents.toggle', $a) }}">@csrf
                            <input type="hidden" name="enabled" value="{{ $a->is_enabled ? 0 : 1 }}">
                            <button class="a-btn {{ $a->is_enabled ? 'a-btn-ghost' : 'a-btn-primary' }} a-btn-sm">{{ $a->is_enabled ? __('Isključi') : ($a->killed_at ? __('Ponovo pokreni') : __('Uključi')) }}</button>
                        </form>
                        @if (! in_array($a->key, ['journalist', 'trivia', 'encyclopedia'], true))<a href="{{ route('admin.ai.agents.edit', $a) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pravila, režim i limiti') }}</a>@endif
                    @endif
                    <a href="{{ route('admin.ai.runs.index', ['agent' => $a->key]) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Aktivnost') }}</a>
                </div>
                @if ($a->key === 'journalist')
                    <div class="mt-4 border-t border-white/10 pt-4 text-sm"><a href="{{ route('admin.ai.journalist.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('AI novinar – raspored, članci i odobravanje →') }}</a></div>
                @endif
                @if ($a->key === 'trivia')
                    <div class="mt-4 border-t border-white/10 pt-4 text-sm"><a href="{{ route('admin.ai.trivia.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Ex-Yu Muzičke Zanimljivosti – raspored, priče i odobravanje →') }}</a></div>
                @endif
                @if ($a->key === 'encyclopedia' && module_enabled('encyclopedia'))
                    <div class="mt-4 border-t border-white/10 pt-4 text-sm"><a href="{{ route('admin.encyclopedia-ai.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('AI urednik enciklopedije – kompletnost i predlozi →') }}</a></div>
                @endif
                @if ($a->key === 'seo')
                    <div class="mt-4 border-t border-white/10 pt-4 text-sm">
                        @if (module_enabled('ai_seo') && module_enabled('seo_advanced'))
                            <a href="{{ route('admin.seo.assistant') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('SEO Assistant – predlozi i ručno pokretanje →') }}</a>
                        @else
                            <span class="text-xs text-muted">{{ __('Modul „AI SEO i menadžer sajta“ (ili „Napredni SEO“) je isključen u Modulima.') }}</span>
                        @endif
                    </div>
                @endif
                @if ($a->key === 'historian' && $canManage)
                    <div class="mt-4 border-t border-white/10 pt-4">
                        <p class="mb-2 text-xs text-muted">{{ __('Ručno pokretanje (koristi AI i web pretragu; rezultat ide u nacrte na odobrenje):') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.ai.historian.run') }}">@csrf<input type="hidden" name="task" value="topics"><button class="a-btn a-btn-ghost a-btn-sm" @disabled($s['blocked'])>{{ __('Predloži nove teme') }}</button></form>
                            <form method="POST" action="{{ route('admin.ai.historian.run') }}">@csrf<input type="hidden" name="task" value="facts"><button class="a-btn a-btn-ghost a-btn-sm" @disabled($s['blocked'])>{{ __('Napiši kratke zanimljivosti') }}</button></form>
                            <a href="{{ route('admin.ai.topics.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Napiši članak iz registra tema →') }}</a>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @if ($canManage)
        <form method="POST" action="{{ route('admin.ai.settings') }}" class="a-card mb-6 p-5">@csrf @method('PUT')
            <h2 class="mb-4 font-display text-xl text-cream">{{ __('Globalna AI podešavanja') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex items-center gap-3 text-sm"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked(setting('ai.enabled'))> {{ __('AI je uključen (glavni prekidač za sve agente)') }}</label>
                <label class="flex items-center gap-3 text-sm"><input type="hidden" name="notify_email" value="0"><input type="checkbox" name="notify_email" value="1" @checked(setting('ai.notify_email'))> {{ __('Obaveštenja i e-poštom (pored obaveštenja u adminu)') }}</label>
                <div>
                    <label class="a-label" for="ai_key">{{ __('Anthropic API ključ') }}</label>
                    <input id="ai_key" type="password" name="api_key" class="a-input" autocomplete="off" placeholder="{{ $configured ? __('•••••••• (sačuvan, šifrovan – unesite novi da zamenite)') : 'sk-ant-…' }}">
                    <p class="mt-1 text-xs text-muted">{{ __('Ključ se čuva šifrovan u bazi i nikada se ne prikazuje niti šalje u pregledač.') }}</p>
                    @if ($configured)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="api_key_clear" value="1"> {{ __('Obriši sačuvan ključ') }}</label>@endif
                </div>
                <div>
                    <label class="a-label" for="ai_model">{{ __('Podrazumevani model') }}</label>
                    <select id="ai_model" name="default_model" class="a-input">
                        @foreach ($models as $id => $m)<option value="{{ $id }}" @selected(setting('ai.default_model', config('exyu_ai.default_model')) === $id)>{{ __((string) ($m['label'])) }} – ${{ $m['input'] }}/${{ $m['output'] }} {{ __('po 1M tokena') }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="a-label" for="ai_budget">{{ __('Globalni mesečni budžet (USD, 0 = bez globalnog limita)') }}</label>
                    <input id="ai_budget" type="number" step="0.01" min="0" name="monthly_budget_usd" value="{{ (float) setting('ai.monthly_budget_usd', 0) }}" class="a-input">
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.ai.content-settings') }}" class="a-card mb-6 p-5" id="ai-content-settings">@csrf @method('PUT')
            <h2 class="mb-1 font-display text-xl text-cream">{{ __('Fotografije i čišćenje AI članaka') }}</h2>
            <p class="mb-4 text-sm text-muted">{{ __('Važi za AI novinara i AI istoričara.') }}</p>
            <div class="grid gap-6 lg:grid-cols-2">
                <fieldset>
                    <legend class="a-label">{{ __('Izvori fotografija (samo sa dozvolom korišćenja)') }}</legend>
                    @foreach (\App\Services\Ai\PhotoFinder::SOURCES as $k => $l)
                        <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="photo_sources[]" value="{{ $k }}" @checked(in_array($k, $photoSources, true))> {{ __($l) }}</label>
                    @endforeach
                    <p class="a-help mt-2">{{ __('Koriste se samo licence koje dozvoljavaju upotrebu na sajtu sa reklamama i smanjivanje slike (CC0, javno dobro, CC BY, CC BY-SA). Licence „NC“ i „ND“ se nikad ne koriste. AI pregleda svaku fotografiju pre upotrebe; autor i licenca se prikazuju ispod fotografije. Fotografije se čuvaju u Media Library (folder „ai-foto“) kao WebP verzije.') }}</p>
                </fieldset>
                <fieldset data-retention="{{ $retention['enabled'] ? 'on' : 'off' }}">
                    <legend class="a-label">{{ __('Automatsko brisanje starih AI članaka') }}</legend>
                    @php $sa = auth()->user()->isSuperAdmin(); @endphp
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="retention_enabled" value="1" @checked($retention['enabled']) @disabled(! $sa)> {{ __('Uključeno') }}</label>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div><label class="a-label" for="rd">{{ __('Posle koliko dana (1–180)') }}</label><input id="rd" type="number" min="1" max="180" name="retention_days" value="{{ $retention['days'] }}" class="a-input" @readonly(! $sa)></div>
                        <div class="sm:col-span-2"><label class="a-label" for="rm">{{ __('Šta se radi') }}</label>
                            <select id="rm" name="retention_mode" class="a-input">@foreach (\App\Services\Ai\ArticleRetention::MODES as $k => $l)<option value="{{ $k }}" @selected($retention['mode'] === $k) @disabled(! $sa && $retention['mode'] !== $k)>{{ __($l) }}</option>@endforeach</select></div>
                        <div><label class="a-label" for="rv">{{ __('Sačuvaj popularne: najmanje pregleda (0 = isključeno)') }}</label><input id="rv" type="number" min="0" name="retention_protect_views" value="{{ $retention['protect_views'] }}" class="a-input" @readonly(! $sa)></div>
                        <label class="flex items-center gap-2 self-end text-sm"><input type="checkbox" name="retention_protect_featured" value="1" @checked($retention['protect_featured']) @disabled(! $sa)> {{ __('Ne briši istaknute članke') }}</label>
                    </div>
                    <p class="a-help mt-2">{{ __('Briše samo članke koje su napisali AI agenti. Obrisan članak ide u otpad, njegova adresa vraća „410 – uklonjeno“ (nestaje iz pretrage, mape sajta i RSS-a), a njegove fotografije se brišu sa servera – samo ako ih ništa drugo na sajtu ne koristi. Radi jednom dnevno (04:35).') }}</p>
                    @if (! $sa)<p class="mt-1 text-xs text-orange-300">{{ __('Pravila brisanja može da menja samo Super Admin.') }}</p>@endif
                    <p class="mt-2 text-sm">{{ __('Po trenutnim pravilima za uklanjanje: :n članaka.', ['n' => $retentionDue]) }}</p>
                    @if ($retentionLast)<p class="text-xs text-muted">{{ __('Poslednje čišćenje :at: :a članaka, :p fotografija, oslobođeno :mb MB.', ['at' => \Illuminate\Support\Carbon::parse($retentionLast['at'])->format('d.m.Y H:i'), 'a' => $retentionLast['articles'] ?? 0, 'p' => $retentionLast['photos'] ?? 0, 'mb' => round(($retentionLast['bytes'] ?? 0) / 1048576, 2)]) }}</p>@endif
                </fieldset>
            </div>
            <button class="a-btn a-btn-primary mt-4">{{ __('Sačuvaj') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.ai.test') }}" class="mb-6">@csrf<button class="a-btn a-btn-ghost a-btn-sm" @disabled(! $configured)>{{ __('Testiraj vezu sa AI servisom (mali stvarni zahtev)') }}</button></form>
    @endif

    <div class="a-card overflow-x-auto">
        <div class="flex items-center justify-between p-4"><h2 class="font-display text-xl text-cream">{{ __('Poslednje aktivnosti') }}</h2><a href="{{ route('admin.ai.runs.index') }}" class="text-sm text-accent">{{ __('Sve →') }}</a></div>
        @include('admin.ai._runs-table', ['runs' => $recent])
    </div>
</x-admin.layout>

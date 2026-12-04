<x-admin.layout :title="__('Ex-Yu Muzičke Zanimljivosti')">
    @php
        $c = fn ($k) => old($k, $agent->cfg($k));
        $state = $agent->killed_at || ! $agent->is_enabled ? 'disabled' : (! app(\App\Services\Ai\AiGateway::class)->configured() ? 'not_connected' : ($blocked ? 'error' : 'active'));
        $statusBadge = ['pending_approval' => 'badge-orange', 'needs_sources' => 'badge-red', 'published' => 'badge-green', 'rejected' => 'badge-gray'];
        $qBadge = ['pass' => ['badge-green', __('Prošla')], 'warn' => ['badge-orange', __('Upozorenja')], 'fail' => ['badge-red', __('Nije prošla')]];
    @endphp

    <p class="mb-5 max-w-4xl text-sm text-muted">{{ __('Agent svakog dana traži proverene priče sa ex-Yu muzičke scene (na današnji dan, rođendani, godišnjice, koncerti, priče iza pesama, manje poznate činjenice, saradnje, vesti), piše originalan tekst na srpskom sa SEO poljima i izvorima, dodaje prave fotografije sa dozvolom i zvanične video snimke, povezuje priču sa enciklopedijom i čuva je kao nacrt koji čeka vaše odobrenje. Kada nema pouzdanog materijala – ne piše ništa.') }}</p>

    <div class="mb-6 grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2" data-trivia-state="{{ $state }}">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-display text-2xl text-cream">{{ __('Status') }}</h2>
                <x-admin.status :state="$state" />
                @if ($blocked)<span class="text-sm text-orange-300">{{ $blocked }}</span>@endif
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div><dt class="text-xs text-muted">{{ __('Priča ovog meseca') }}</dt><dd class="text-cream">{{ $monthItems }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Objavljeno ovog meseca') }}</dt><dd class="text-cream">{{ $monthPublished }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Mesec / budžet') }}</dt><dd class="text-cream">${{ number_format($monthCost, 2) }} / ${{ number_format((float) $agent->monthly_budget_usd, 2) }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Režim') }}</dt><dd>@if ($agent->cfg('auto_publish'))<span class="badge badge-green">{{ __('Automatski (posle svih provera)') }}</span>@else<span class="badge badge-gray">{{ __('Nacrti čekaju odobrenje') }}</span>@endif</dd></div>
            </dl>
            <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-muted">{{ __('Današnji raspored') }}</h3>
            @if (! $agent->cfg('schedule_on'))
                <p class="mt-1 text-sm text-muted">{{ __('Automatski rad po rasporedu je isključen.') }}</p>
            @else
                <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                    @foreach ($slots as $s)
                        <li class="rounded-lg border border-line px-3 py-1.5">{{ $s['time'] }} ·
                            @if ($s['done'])<span class="text-green-400">{{ __('urađeno') }}</span>@elseif ($s['due'])<span class="text-orange-300">{{ $blocked ? __('preskočeno – agent ne radi') : __('u toku / na redu') }}</span>@else<span class="text-muted">{{ __('čeka') }}</span>@endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-muted">{{ __('Sledeća tema: :t', ['t' => __($topics[$nextTopic] ?? $nextTopic)]) }}</p>
            @endif
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @if (! $agent->killed_at)
                    <form method="POST" action="{{ route('admin.ai.agents.kill', $agent) }}" onsubmit="return window.confirm(@js(__('Odmah zaustaviti agenta?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('■ Kill switch') }}</button></form>
                @endif
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.ai.agents.toggle', $agent) }}">@csrf
                        <input type="hidden" name="enabled" value="{{ $agent->is_enabled ? 0 : 1 }}">
                        <button class="a-btn {{ $agent->is_enabled ? 'a-btn-ghost' : 'a-btn-primary' }} a-btn-sm">{{ $agent->is_enabled ? __('Isključi agenta') : __('Uključi agenta') }}</button>
                    </form>
                @endif
                <a href="{{ route('admin.ai.runs.index', ['agent' => 'trivia']) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Dnevnik AI aktivnosti') }}</a>
            </div>
        </div>

        <div class="space-y-5">
            <div class="a-card p-5">
                <h2 class="font-display text-2xl text-cream">{{ __('Napiši sada') }}</h2>
                @if (! $canManage)
                    <p class="mt-2 text-sm text-muted">{{ __('Potrebna je dozvola za upravljanje AI agentima.') }}</p>
                @elseif ($blocked)
                    <p class="mt-2 text-sm text-orange-300">{{ __('Agent ne može da radi: :reason', ['reason' => $blocked]) }}</p>
                @else
                    <form method="POST" action="{{ route('admin.ai.trivia.run') }}" class="mt-3 space-y-3">@csrf
                        <select name="topic" class="a-input">@foreach ($topics as $k => $l)<option value="{{ $k }}" @selected($k === $nextTopic)>{{ __($l) }}</option>@endforeach</select>
                        <button class="a-btn a-btn-primary">{{ __('Istraži i napiši') }}</button>
                        <p class="a-help">{{ __('AI i web pretraga (2–4 minuta). Priča se čuva kao nacrt.') }}</p>
                    </form>
                @endif
            </div>
            <div class="a-card p-5 text-sm">
                <h2 class="font-display text-xl text-cream">{{ __('Danas u našoj enciklopediji') }}</h2>
                @php $any = collect($hints)->flatten()->isNotEmpty(); @endphp
                @if (! $any)
                    <p class="mt-2 text-muted">{{ __('Nema rođendana, godišnjica ni događaja za danas u bazi. Agent ih traži web pretragom; dopunjena enciklopedija (datumi rođenja, osnivanja, izdanja) daje bolje priče.') }}</p>
                @else
                    @foreach (['birthdays' => __('Rođendani'), 'remembrance' => __('Godišnjice smrti'), 'events' => __('Događaji'), 'anniversaries' => __('Okrugle godišnjice')] as $k => $l)
                        @if (! empty($hints[$k]))<p class="mt-2 text-xs font-bold uppercase text-muted">{{ $l }}</p><ul class="text-xs">@foreach (array_slice($hints[$k], 0, 5) as $h)<li>{{ $h }}</li>@endforeach</ul>@endif
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <div class="a-card mb-6 overflow-x-auto">
        <div class="flex flex-wrap items-center gap-2 border-b border-line p-4">
            <h2 class="mr-auto font-display text-2xl text-cream">{{ __('Priče') }}</h2>
            @foreach (['open' => __('Čekaju pregled'), 'published' => __('Objavljene'), 'rejected' => __('Odbijene'), 'all' => __('Sve')] as $k => $l)
                <a href="{{ route('admin.ai.trivia.index', ['status' => $k]) }}" class="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}">{{ $l }}</a>
            @endforeach
        </div>
        <table class="a-table">
            <thead><tr><th>{{ __('Naslov') }}</th><th>{{ __('Vrsta') }}</th><th>{{ __('Napisano') }}</th><th>{{ __('Pouzdanost') }}</th><th>{{ __('Kontrola kvaliteta') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($drafts as $d)
                @php $q = $d->qualityState(); @endphp
                <tr>
                    <td class="max-w-md"><a href="{{ route('admin.ai.trivia.show', $d) }}" class="text-cream hover:text-accent">{{ $d->title() }}</a></td>
                    <td class="text-xs">{{ __($topics[$d->category] ?? (string) $d->category) }}</td>
                    <td class="whitespace-nowrap text-xs">{{ $d->created_at->format('d.m.Y H:i') }}</td>
                    <td class="text-xs">{{ $d->confidence }}%</td>
                    <td>@if ($q)<span class="badge {{ $qBadge[$q][0] }}">{{ $qBadge[$q][1] }}</span>@else<span class="text-xs text-muted">—</span>@endif</td>
                    <td><span class="badge {{ $statusBadge[$d->status] ?? 'badge-gray' }}">{{ __((string) (\App\Models\AiDraft::STATUSES[$d->status] ?? $d->status)) }}</span>@if ($d->status === 'published' && ! $d->reviewed_by)<span class="ml-1 text-xs text-muted">{{ __('automatski') }}</span>@endif</td>
                    <td class="text-right"><a href="{{ route('admin.ai.trivia.show', $d) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">{{ __('Još nema priča.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $drafts->links() }}</div>
    </div>

    @if ($canManage)
    <div class="mb-6 grid gap-5 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.ai.trivia.settings') }}" class="a-card space-y-4 p-5 xl:col-span-2">@csrf @method('PUT')
            <h2 class="font-display text-2xl text-cream">{{ __('Raspored, teme i pravila') }}</h2>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="schedule_on" value="1" @checked($c('schedule_on'))> {{ __('Svakodnevni rad po rasporedu') }}</label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="ipd">{{ __('Najviše priča dnevno (1–3)') }}</label><input id="ipd" type="number" min="1" max="3" name="items_per_day" value="{{ $c('items_per_day') }}" class="a-input"><p class="a-help">{{ __('Gornja granica, ne obaveza: bez pouzdanog materijala agent ne piše.') }}</p></div>
                <div><label class="a-label">{{ __('Termini (koristi se prvih N)') }}</label>
                    <div class="flex flex-wrap gap-2">@foreach (range(0, 2) as $i)<input type="time" name="times[]" value="{{ old('times.'.$i, $agent->cfg('times')[$i] ?? '') }}" class="a-input !w-36">@endforeach</div>
                </div>
            </div>
            <div>
                <label class="a-label">{{ __('Vrste priča') }}</label>
                <div class="grid gap-1 sm:grid-cols-2">@foreach ($topics as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="topics[]" value="{{ $k }}" @checked(in_array($k, (array) $c('topics'), true))> {{ __($l) }}</label>@endforeach</div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="mc">{{ __('Kategorija u Magazinu') }}</label>
                    <select id="mc" name="magazine_category_id" class="a-input"><option value="">{{ __('Automatski (kategorija „Zanimljivosti“ ako postoji)') }}</option>@foreach ($magazineCategories as $mc)<option value="{{ $mc->id }}" @selected((int) $c('magazine_category_id') === $mc->id)>{{ $mc->t('name') }}</option>@endforeach</select></div>
                <div><label class="a-label" for="model">{{ __('Model') }}</label>
                    <select id="model" name="model" class="a-input"><option value="">{{ __('Podrazumevani model') }}</option>@foreach ($models as $id => $m)@if ($m['web_search'])<option value="{{ $id }}" @selected(old('model', $agent->model) === $id)>{{ __((string) $m['label']) }}</option>@endif @endforeach</select></div>
                <div><label class="a-label" for="bud">{{ __('Mesečni budžet (USD)') }}</label><input id="bud" type="number" step="0.01" min="0" name="monthly_budget_usd" value="{{ old('monthly_budget_usd', $agent->monthly_budget_usd) }}" class="a-input"></div>
                <div><label class="a-label" for="drl">{{ __('Dnevni limit AI zahteva') }}</label><input id="drl" type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $agent->daily_request_limit) }}" class="a-input"></div>
                <div><label class="a-label" for="ms">{{ __('Najviše web pretraga po priči') }}</label><input id="ms" type="number" min="1" max="20" name="max_searches" value="{{ $c('max_searches') }}" class="a-input"></div>
                <div><label class="a-label" for="mins">{{ __('Najmanje različitih izvora') }}</label><input id="mins" type="number" min="1" max="10" name="min_sources" value="{{ $c('min_sources') }}" class="a-input"></div>
                <div><label class="a-label" for="minc">{{ __('Najmanja pouzdanost za automatsko objavljivanje (%)') }}</label><input id="minc" type="number" min="0" max="100" name="min_confidence" value="{{ $c('min_confidence') }}" class="a-input"></div>
                <div><label class="a-label" for="sim">{{ __('Najveća dozvoljena sličnost sa postojećim člankom (%)') }}</label><input id="sim" type="number" min="5" max="95" name="similarity_limit" value="{{ $c('similarity_limit') }}" class="a-input"></div>
                <div><label class="a-label" for="delay">{{ __('Automatsko objavljivanje posle (sati)') }}</label><input id="delay" type="number" min="0" max="168" name="auto_publish_delay_hours" value="{{ $c('auto_publish_delay_hours') }}" class="a-input"></div>
                <div><label class="a-label" for="ws">{{ __('Stil pisanja') }}</label><select id="ws" name="writing_style" class="a-input">@foreach (\App\Services\Ai\WritingStyle::OPTIONS as $k => $l)<option value="{{ $k }}" @selected($c('writing_style') === $k)>{{ __($l) }}</option>@endforeach</select></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="photos" value="1" class="mt-1" @checked($c('photos'))> <span>{{ __('Prave fotografije (samo sa dozvolom za korišćenje)') }}<span class="a-help block">{{ __('Bez AI-generisanih slika. Fotografije sa nejasnim pravima se ne preuzimaju – čuva se samo link za urednika.') }}</span></span></label>
                <div><label class="a-label" for="pmax">{{ __('Najviše fotografija (1–4)') }}</label><input id="pmax" type="number" min="1" max="4" name="photos_max" value="{{ $c('photos_max') }}" class="a-input"></div>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="videos" value="1" class="mt-1" @checked($c('videos'))> <span>{{ __('Zvanični video snimci (YouTube/Vimeo embed)') }}<span class="a-help block">{{ __('Video se nikada ne preuzima; proverava se da postoji i da je sa zvaničnog kanala.') }}</span></span></label>
                <div><label class="a-label" for="vmax">{{ __('Najviše video snimaka (0–3)') }}</label><input id="vmax" type="number" min="0" max="3" name="videos_max" value="{{ $c('videos_max') }}" class="a-input"></div>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="link_encyclopedia" value="1" class="mt-1" @checked($c('link_encyclopedia'))> <span>{{ __('Poveži sa enciklopedijom') }}<span class="a-help block">{{ __('Izvođači iz priče dobijaju link ka profilu; oni kojih nema postaju predlozi za novu odrednicu (čekaju urednika).') }}</span></span></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="fact_check" value="1" @checked($c('fact_check'))> {{ __('Druga provera činjenica i jezika') }}</label>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="a-label" for="td">{{ __('Pouzdani izvori') }}</label><textarea id="td" name="trusted_domains" rows="6" class="a-input font-mono text-xs">{{ $c('trusted_domains') }}</textarea></div>
                <div><label class="a-label" for="bd">{{ __('Nepouzdani izvori') }}</label><textarea id="bd" name="blocked_domains" rows="6" class="a-input font-mono text-xs">{{ $c('blocked_domains') }}</textarea></div>
                <div><label class="a-label" for="oc">{{ __('Zvanični video kanali') }}</label><textarea id="oc" name="official_channels" rows="6" class="a-input font-mono text-xs">{{ $agent->cfg('official_channels', \App\Services\Ai\VideoEmbeds::OFFICIAL_CHANNELS) }}</textarea></div>
            </div>
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
        </form>

        <div class="a-card space-y-3 p-5" data-auto-publish="{{ $agent->cfg('auto_publish') ? 'on' : 'off' }}">
            <h2 class="font-display text-2xl text-cream">{{ __('Automatski režim') }}</h2>
            <p class="text-sm text-muted">{{ __('Podrazumevano isključeno: svaka priča čeka urednika. U automatskom režimu priča se objavljuje posle zadatog vremena samo ako: ima dovoljnu pouzdanost, druga provera nije osporila nijednu činjenicu, izvori su pouzdani, tekst je originalan i nije duplikat, sve fotografije imaju potvrđena prava i video snimci su zvanični.') }}</p>
            @if ($agent->cfg('auto_publish'))
                <p class="text-sm">{{ __('Uključio: :name, :at', ['name' => \App\Models\User::find($agent->cfg('auto_publish_by'))?->name ?? '—', 'at' => $agent->cfg('auto_publish_at') ? \Illuminate\Support\Carbon::parse($agent->cfg('auto_publish_at'))->format('d.m.Y H:i') : '—']) }}</p>
                <form method="POST" action="{{ route('admin.ai.trivia.auto-publish') }}">@csrf<input type="hidden" name="enabled" value="0"><button class="a-btn a-btn-danger">{{ __('Isključi automatski režim') }}</button></form>
            @elseif ($autoBlocker)
                <p class="text-sm text-orange-300">{{ $autoBlocker }}</p>
            @else
                <form method="POST" action="{{ route('admin.ai.trivia.auto-publish') }}" class="space-y-2" onsubmit="return window.confirm(@js(__('Uključiti automatsko objavljivanje zanimljivosti?')))">@csrf
                    <input type="hidden" name="enabled" value="1">
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="without_photo" value="1" class="mt-1" checked> {{ __('Dozvoli objavu bez fotografije (grafika kategorije)') }}</label>
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm" value="1" class="mt-1" required> {{ __('Pregledao/la sam priče i odobravam automatsko objavljivanje po ovim pravilima.') }}</label>
                    <button class="a-btn a-btn-primary">{{ __('Uključi automatski režim') }}</button>
                </form>
            @endif
        </div>
    </div>
    @endif

    <div class="a-card overflow-x-auto">
        <h2 class="p-4 font-display text-2xl text-cream">{{ __('Dnevnik aktivnosti') }}</h2>
        @include('admin.ai._runs-table', ['runs' => $runs])
    </div>
</x-admin.layout>

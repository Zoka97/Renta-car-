<x-admin.layout :title="__('AI novinar (ExYu Magazine)')">
    @php
        $c = fn ($k) => old($k, $agent->cfg($k));
        $state = $agent->killed_at || ! $agent->is_enabled ? 'disabled' : (! app(\App\Services\Ai\AiGateway::class)->configured() ? 'not_connected' : ($blocked ? 'error' : 'active'));
        $statusBadge = ['pending_approval' => 'badge-orange', 'needs_sources' => 'badge-red', 'published' => 'badge-green', 'rejected' => 'badge-gray'];
        $qBadge = ['pass' => ['badge-green', __('Prošla')], 'warn' => ['badge-orange', __('Upozorenja')], 'fail' => ['badge-red', __('Nije prošla')]];
    @endphp

    <p class="mb-5 max-w-4xl text-sm text-muted">{{ __('AI novinar istražuje teme web pretragom, piše originalne članke na srpskom i engleskom sa SEO poljima, izvorima i pravim fotografijama sa dozvolom, proverava činjenice i jezik i čuva članke kao nacrte u ExYu Magazine. Objavljuje urednik – ili sam AI, ako vlasnik uključi automatsko objavljivanje.') }}</p>

    <div class="mb-6 grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2" data-journalist-state="{{ $state }}">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-display text-2xl text-cream">{{ __('Status') }}</h2>
                <x-admin.status :state="$state" />
                @if ($blocked)<span class="text-sm text-orange-300">{{ $blocked }}</span>@endif
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div><dt class="text-xs text-muted">{{ __('Članaka ovog meseca') }}</dt><dd class="text-cream">{{ $monthArticles }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Objavljeno ovog meseca') }}</dt><dd class="text-cream">{{ $monthPublished }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Mesec / budžet') }}</dt><dd class="text-cream">${{ number_format($monthCost, 2) }} / ${{ number_format((float) $agent->monthly_budget_usd, 2) }}</dd></div>
                <div><dt class="text-xs text-muted">{{ __('Automatsko objavljivanje') }}</dt><dd>@if ($agent->cfg('auto_publish'))<span class="badge badge-green">{{ __('Uključeno') }}</span>@else<span class="badge badge-gray">{{ __('Isključeno') }}</span>@endif</dd></div>
            </dl>
            <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-muted">{{ __('Današnji raspored') }}</h3>
            @if (! $agent->cfg('schedule_on'))
                <p class="mt-1 text-sm text-muted">{{ __('Automatsko pisanje po rasporedu je isključeno.') }}</p>
            @else
                <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                    @foreach ($slots as $s)
                        <li class="rounded-lg border border-line px-3 py-1.5">{{ $s['time'] }} ·
                            @if ($s['done'])<span class="text-green-400">{{ __('urađeno') }}</span>@elseif ($s['due'])<span class="text-orange-300">{{ $blocked ? __('preskočeno – agent ne radi') : __('u toku / na redu') }}</span>@else<span class="text-muted">{{ __('čeka') }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @if (! $agent->killed_at)
                    <form method="POST" action="{{ route('admin.ai.agents.kill', $agent) }}" onsubmit="return window.confirm(@js(__('Odmah zaustaviti agenta?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('■ Kill switch') }}</button></form>
                @endif
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.ai.agents.toggle', $agent) }}">@csrf
                        <input type="hidden" name="enabled" value="{{ $agent->is_enabled ? 0 : 1 }}">
                        <button class="a-btn {{ $agent->is_enabled ? 'a-btn-ghost' : 'a-btn-primary' }} a-btn-sm">{{ $agent->is_enabled ? __('Isključi AI novinara') : __('Uključi AI novinara') }}</button>
                    </form>
                @endif
                <a href="{{ route('admin.ai.runs.index', ['agent' => 'journalist']) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Dnevnik AI aktivnosti') }}</a>
                @unless ($agent->is_enabled && ! $agent->killed_at)<span class="text-xs text-muted">{{ __('Ne trošite budžet dok je isključen.') }}</span>@endunless
            </div>
        </div>

        <div class="a-card p-5">
            <h2 class="font-display text-2xl text-cream">{{ __('Napiši članak sada') }}</h2>
            @if (! $canManage)
                <p class="mt-2 text-sm text-muted">{{ __('Potrebna je dozvola za upravljanje AI agentima.') }}</p>
            @elseif ($blocked)
                <p class="mt-2 text-sm text-orange-300">{{ __('Agent ne može da radi: :reason', ['reason' => $blocked]) }}</p>
            @else
                <form method="POST" action="{{ route('admin.ai.journalist.run') }}" class="mt-3 space-y-3">@csrf
                    <select name="category" class="a-input">@foreach ($categories as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
                    <button class="a-btn a-btn-primary">{{ __('Istraži i napiši') }}</button>
                    <p class="a-help">{{ __('Koristi AI i web pretragu (2–4 minuta). Članak se čuva kao nacrt.') }}</p>
                </form>
            @endif
        </div>
    </div>

    <div class="a-card mb-6 overflow-x-auto">
        <div class="flex flex-wrap items-center gap-2 border-b border-line p-4">
            <h2 class="mr-auto font-display text-2xl text-cream">{{ __('Generisani članci') }}</h2>
            @foreach (['open' => __('Čekaju pregled'), 'published' => __('Objavljeni'), 'rejected' => __('Odbijeni'), 'all' => __('Svi')] as $k => $l)
                <a href="{{ route('admin.ai.journalist.index', ['status' => $k]) }}" class="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}">{{ $l }}</a>
            @endforeach
        </div>
        <table class="a-table">
            <thead><tr><th>{{ __('Članak') }}</th><th>{{ __('Tema') }}</th><th>{{ __('Napisan') }}</th><th>{{ __('Pouzdanost') }}</th><th>{{ __('Kontrola kvaliteta') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($drafts as $d)
                @php $q = $d->qualityState(); @endphp
                <tr>
                    <td class="max-w-md"><a href="{{ route('admin.ai.journalist.show', $d) }}" class="text-cream hover:text-accent">{{ $d->title() }}</a></td>
                    <td class="text-xs">{{ __($categories[$d->category] ?? (string) $d->category) }}</td>
                    <td class="whitespace-nowrap text-xs">{{ $d->created_at->format('d.m.Y H:i') }}</td>
                    <td class="text-xs">{{ $d->confidence }}%</td>
                    <td>@if ($q)<span class="badge {{ $qBadge[$q][0] }}">{{ $qBadge[$q][1] }}</span>@else<span class="text-xs text-muted">—</span>@endif</td>
                    <td><span class="badge {{ $statusBadge[$d->status] ?? 'badge-gray' }}">{{ __((string) (\App\Models\AiDraft::STATUSES[$d->status] ?? $d->status)) }}</span>@if ($d->status === 'published' && ! $d->reviewed_by)<span class="ml-1 text-xs text-muted">{{ __('automatski') }}</span>@endif</td>
                    <td class="text-right"><a href="{{ route('admin.ai.journalist.show', $d) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">{{ __('Još nema članaka AI novinara.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $drafts->links() }}</div>
    </div>

    @if ($canManage)
    <div class="mb-6 grid gap-5 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.ai.journalist.settings') }}" class="a-card space-y-4 p-5 xl:col-span-2">@csrf @method('PUT')
            <h2 class="font-display text-2xl text-cream">{{ __('Raspored, teme i pravila') }}</h2>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="schedule_on" value="1" @checked($c('schedule_on'))> {{ __('Svakodnevno pisanje po rasporedu') }}</label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="apd">{{ __('Broj članaka dnevno (1–5)') }}</label><input id="apd" type="number" min="1" max="5" name="articles_per_day" value="{{ $c('articles_per_day') }}" class="a-input"></div>
                <div><label class="a-label">{{ __('Termini (koristi se prvih N)') }}</label>
                    <div class="flex flex-wrap gap-2">@foreach (range(0, 4) as $i)<input type="time" name="times[]" value="{{ old('times.'.$i, $agent->cfg('times')[$i] ?? '') }}" class="a-input !w-36">@endforeach</div>
                </div>
            </div>
            <div>
                <label class="a-label">{{ __('Teme (smenjuju se redom)') }}</label>
                <div class="grid gap-1 sm:grid-cols-2">@foreach ($categories as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="categories[]" value="{{ $k }}" @checked(in_array($k, (array) $c('categories'), true))> {{ __($l) }}</label>@endforeach</div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="mc">{{ __('Kategorija u Magazinu') }}</label>
                    <select id="mc" name="magazine_category_id" class="a-input"><option value="">{{ __('AI bira među postojećim kategorijama') }}</option>@foreach ($magazineCategories as $mc)<option value="{{ $mc->id }}" @selected((int) $c('magazine_category_id') === $mc->id)>{{ $mc->t('name') }}</option>@endforeach</select></div>
                <div><label class="a-label" for="model">{{ __('Model') }}</label>
                    <select id="model" name="model" class="a-input"><option value="">{{ __('Podrazumevani model') }}</option>@foreach ($models as $id => $m)@if ($m['web_search'])<option value="{{ $id }}" @selected(old('model', $agent->model) === $id)>{{ __((string) $m['label']) }}</option>@endif @endforeach</select></div>
                <div><label class="a-label" for="bud">{{ __('Mesečni budžet za AI i istraživanje (USD)') }}</label><input id="bud" type="number" step="0.01" min="0" name="monthly_budget_usd" value="{{ old('monthly_budget_usd', $agent->monthly_budget_usd) }}" class="a-input"></div>
                <div><label class="a-label" for="drl">{{ __('Dnevni limit AI zahteva') }}</label><input id="drl" type="number" min="0" name="daily_request_limit" value="{{ old('daily_request_limit', $agent->daily_request_limit) }}" class="a-input"></div>
                <div><label class="a-label" for="ms">{{ __('Najviše web pretraga po članku') }}</label><input id="ms" type="number" min="1" max="20" name="max_searches" value="{{ $c('max_searches') }}" class="a-input"></div>
                <div><label class="a-label" for="mins">{{ __('Najmanje različitih izvora') }}</label><input id="mins" type="number" min="1" max="10" name="min_sources" value="{{ $c('min_sources') }}" class="a-input"></div>
                <div><label class="a-label" for="minc">{{ __('Najmanja pouzdanost za automatsko objavljivanje (%)') }}</label><input id="minc" type="number" min="0" max="100" name="min_confidence" value="{{ $c('min_confidence') }}" class="a-input"></div>
                <div><label class="a-label" for="sim">{{ __('Najveća dozvoljena sličnost sa postojećim člankom (%)') }}</label><input id="sim" type="number" min="5" max="95" name="similarity_limit" value="{{ $c('similarity_limit') }}" class="a-input"></div>
                <div><label class="a-label" for="delay">{{ __('Automatsko objavljivanje posle (sati)') }}</label><input id="delay" type="number" min="0" max="168" name="auto_publish_delay_hours" value="{{ $c('auto_publish_delay_hours') }}" class="a-input"><p class="a-help">{{ __('Vreme da urednik zaustavi članak pre objave.') }}</p></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="ws">{{ __('Stil pisanja') }}</label>
                    <select id="ws" name="writing_style" class="a-input">@foreach (\App\Services\Ai\WritingStyle::OPTIONS as $k => $l)<option value="{{ $k }}" @selected($c('writing_style') === $k)>{{ __($l) }}</option>@endforeach</select>
                    <p class="a-help">{{ __('Stil menja samo ton teksta. Pravila o činjenicama važe u svakom stilu.') }}</p></div>
                <div><label class="a-label" for="dfa">{{ __('Odbaci članke koji ne prođu kontrolu posle (dana)') }}</label><input id="dfa" type="number" min="0" max="60" name="discard_failed_after_days" value="{{ $c('discard_failed_after_days') }}" class="a-input"><p class="a-help">{{ __('Samo uz automatsko objavljivanje. 0 = nikad; takvi članci čekaju urednika.') }}</p></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="photos" value="1" class="mt-1" @checked($c('photos'))> <span>{{ __('Prave fotografije uz članak (naslovna + fotografije u tekstu)') }}<span class="a-help block">{{ __('Samo iz izvora sa dozvolom: vaša Media Library, Wikimedia Commons, Openverse (Creative Commons). AI pregleda svaku fotografiju; ako nijedna ne odgovara temi, članak dobija grafiku kategorije.') }}</span></span></label>
                <div><label class="a-label" for="pmax">{{ __('Najviše fotografija po članku (1–5)') }}</label><input id="pmax" type="number" min="1" max="5" name="photos_max" value="{{ $c('photos_max') }}" class="a-input"></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="fact_check" value="1" @checked($c('fact_check'))> {{ __('Druga provera činjenica i jezika (dodatni AI poziv sa web pretragom)') }}</label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="a-label" for="td">{{ __('Pouzdani izvori (domen po redu)') }}</label><textarea id="td" name="trusted_domains" rows="6" class="a-input font-mono text-xs">{{ $c('trusted_domains') }}</textarea></div>
                <div><label class="a-label" for="bd">{{ __('Nepouzdani izvori (članak ne prolazi kontrolu)') }}</label><textarea id="bd" name="blocked_domains" rows="6" class="a-input font-mono text-xs">{{ $c('blocked_domains') }}</textarea></div>
            </div>
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
        </form>

        <div class="a-card space-y-3 p-5" data-auto-publish="{{ $agent->cfg('auto_publish') ? 'on' : 'off' }}">
            <h2 class="font-display text-2xl text-cream">{{ __('Automatsko objavljivanje') }}</h2>
            <p class="text-sm text-muted">{{ __('Podrazumevano isključeno: svi članci čekaju urednika. Kada je uključeno, AI objavljuje članak sam, bez vašeg odobrenja, posle podešenog vremena – ali samo ako prođe SVE provere kvaliteta i ima dovoljnu pouzdanost. Članak koji ne prođe ne objavljuje se; čeka urednika ili se odbacuje posle podešenog broja dana.') }}</p>
            @if ($agent->cfg('auto_publish'))
                <p class="text-sm">{{ __('Uključio: :name, :at', ['name' => \App\Models\User::find($agent->cfg('auto_publish_by'))?->name ?? '—', 'at' => $agent->cfg('auto_publish_at') ? \Illuminate\Support\Carbon::parse($agent->cfg('auto_publish_at'))->format('d.m.Y H:i') : '—']) }}</p>
                <p class="text-sm">{{ $agent->cfg('auto_publish_without_photo') ? __('Dozvoljeno i bez naslovne fotografije.') : __('Samo sa naslovnom fotografijom čija su prava potvrđena.') }}</p>
                <form method="POST" action="{{ route('admin.ai.journalist.auto-publish') }}">@csrf<input type="hidden" name="enabled" value="0"><button class="a-btn a-btn-danger">{{ __('Isključi automatsko objavljivanje') }}</button></form>
            @elseif ($autoBlocker)
                <p class="text-sm text-orange-300">{{ $autoBlocker }}</p>
            @else
                <form method="POST" action="{{ route('admin.ai.journalist.auto-publish') }}" class="space-y-2" onsubmit="return window.confirm(@js(__('Uključiti automatsko objavljivanje AI članaka?')))">@csrf
                    <input type="hidden" name="enabled" value="1">
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="without_photo" value="1" class="mt-1"> {{ __('Dozvoli objavu bez naslovne fotografije') }}</label>
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm" value="1" class="mt-1" required> {{ __('Pregledao/la sam članke AI novinara i odobravam automatsko objavljivanje po ovim pravilima.') }}</label>
                    <button class="a-btn a-btn-primary">{{ __('Uključi automatsko objavljivanje') }}</button>
                </form>
            @endif
        </div>
    </div>
    @endif

    <div class="a-card overflow-x-auto">
        <h2 class="p-4 font-display text-2xl text-cream">{{ __('Poslednje AI aktivnosti') }}</h2>
        @include('admin.ai._runs-table', ['runs' => $runs])
    </div>
</x-admin.layout>

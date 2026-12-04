<x-admin.layout :title="__('AI SEO i upravljanje sajtom')" :subtitle="__('Treći AI agent. Samo predlaže: ništa se na sajtu ne menja dok predlog ne primenite.')">
    @php
        $canDecide = auth()->user()->hasPermission('seo.manage');
        $recs = ['keep_both' => __('Zadržati oba'), 'differentiate' => __('Različit ugao'), 'merge' => __('Spojiti'), 'redirect' => __('Preusmeriti')];
    @endphp
    <div class="a-card mb-5 p-5">
        <div class="flex flex-wrap items-center gap-3">
            @if ($agent->killed_at)<span class="badge badge-red">{{ __('Zaustavljen (kill switch)') }}</span>
            @elseif (! $agent->is_enabled)<span class="badge badge-gray">{{ __('Isključen') }}</span>
            @elseif ($blocked)<span class="badge badge-orange">{{ __('Ne radi') }}</span>
            @else<span class="badge badge-green">{{ __('Aktivan') }}</span>@endif
            <span class="text-sm">{{ __(\App\Models\AiAgent::MODES[$agent->mode] ?? $agent->mode) }}</span>
            <span class="text-xs text-muted">{{ __('Ovog meseca: $:monthcost / $:agent · automatski rad:', ['monthcost' => number_format($monthCost, 2), 'agent' => number_format((float) $agent->monthly_budget_usd, 2)]) }} {{ $agent->cfg('frequency') === 'weekly' ? __('nedeljno (ponedeljkom, uz izveštaj)') : __('isključen') }}</span>
            <div class="ml-auto flex flex-wrap gap-2">
                @if (! $agent->killed_at)<form method="POST" action="{{ route('admin.ai.agents.kill', $agent) }}" onsubmit="return window.confirm(@js(__('Odmah zaustaviti agenta?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('■ Kill switch') }}</button></form>@endif
                @can('ai.manage')<a href="{{ route('admin.ai.agents.edit', $agent) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pravila, režim i limiti') }}</a>
                    <a href="{{ route('admin.ai.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ $agent->is_enabled ? 'AI kontrolna tabla' : __('Uključi na AI kontrolnoj tabli') }}</a>@endcan
                <a href="{{ route('admin.ai.runs.index', ['agent' => 'seo']) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Aktivnost') }}</a>
            </div>
        </div>
        @if ($blocked)<p class="mt-2 text-sm text-orange-300">{{ $blocked }}</p>@endif
        @if ($canRunAi)
            <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                @foreach (['alt' => 'ALT predlozi za slike bez ALT-a', 'topics' => __('Predloži teme iz praznina u sadržaju'), 'duplicates' => __('Proceni moguće duplikate')] as $t => $l)
                    <form method="POST" action="{{ route('admin.seo.assistant.run') }}">@csrf<input type="hidden" name="task" value="{{ $t }}"><button class="a-btn a-btn-ghost a-btn-sm" @disabled($blocked)>{{ __((string) ($l)) }}</button></form>
                @endforeach
                <span class="self-center text-xs text-muted">{{ __('SEO naslov i opis za pojedinačni članak: SEO Manager › Analiza › Detalji. Teme idu u') }} <a class="text-accent" href="{{ route('admin.ai.topics.index') }}">{{ __('registar tema') }}</a>.</span>
            </div>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.seo.assistant') }}" class="a-btn {{ ! $kind && request('status') !== 'all' ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __('Na čekanju (:sum)', ['sum' => $counts->sum()]) }}</a>
        @foreach (\App\Models\SeoSuggestion::KINDS as $k => $l)<a href="{{ route('admin.seo.assistant', ['kind' => $k]) }}" class="a-btn {{ $kind === $k ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($l)) }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
        <a href="{{ route('admin.seo.assistant', ['status' => 'all', 'kind' => $kind]) }}" class="a-btn {{ request('status') === 'all' ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __('Uključujući rešene') }}</a>
    </div>

    <div class="space-y-4">
        @forelse ($suggestions as $s)
            @continue(! $s->subject)
            <form method="POST" action="{{ route('admin.seo.assistant.decide', $s) }}" class="a-card p-5">@csrf
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="badge badge-gray">{{ __((string) (\App\Models\SeoSuggestion::KINDS[$s->kind])) }}</span>
                    @if ($s->status !== 'pending')<span class="badge {{ $s->status === 'applied' ? 'badge-green' : 'badge-gray' }}">{{ __((string) (\App\Models\SeoSuggestion::STATUSES[$s->status])) }}</span><span class="text-xs text-muted">{{ $s->decider?->name ?? ($s->status === 'applied' ? 'automatski (AI)' : '') }} {{ $s->decided_at?->format('d.m.Y H:i') }}</span>@endif
                    <span class="ml-auto text-xs text-muted">{{ $s->created_at->format('d.m.Y H:i') }}@if ($s->ai_run_id) · <a class="text-accent" href="{{ route('admin.ai.runs.show', $s->ai_run_id) }}">{{ __('zapis') }}</a>@endif</span>
                </div>

                @if ($s->kind === 'meta')
                    @php
                        $type = \App\Services\Seo\ContentSource::typeOf($s->subject);
                    @endphp
                    <h3 class="text-lg text-cream"><a class="hover:text-accent" href="{{ route('admin.seo.edit', [$type, $s->subject_id]) }}?locale={{ $s->locale }}">{{ \App\Services\Seo\ContentSource::title($s->subject, $s->locale) }}</a> <span class="text-xs uppercase text-muted">{{ $s->locale }} {{ __('· ocena u trenutku predloga') }} {{ $s->payload['score'] ?? '—' }}</span></h3>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        @foreach (['seo_title' => 'SEO naslov', 'meta_description' => __('Meta opis'), 'focus_keyword' => __('Ključna reč')] as $f => $l)
                            <div class="{{ $f === 'meta_description' ? 'md:col-span-2' : '' }} {{ $f === 'focus_keyword' ? 'md:col-span-1' : '' }}">
                                <label class="a-label" for="s{{ $s->id }}{{ $f }}">{{ __((string) ($l)) }} <span class="normal-case text-muted">{{ __('(sada: :s)', ['s' => $s->payload['before'][$f] ?: '—']) }}</span></label>
                                @if ($f === 'meta_description')<textarea id="s{{ $s->id }}{{ $f }}" name="{{ $f }}" rows="2" maxlength="300" class="a-input" @disabled($s->status !== 'pending')>{{ $s->payload[$f] }}</textarea>
                                @else<input id="s{{ $s->id }}{{ $f }}" name="{{ $f }}" value="{{ $s->payload[$f] }}" maxlength="{{ $f === 'seo_title' ? 120 : 100 }}" class="a-input" @disabled($s->status !== 'pending')>@endif
                                <p class="mt-1 text-xs text-muted">{{ mb_strlen($s->payload[$f]) }} {{ __('znakova') }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if ($s->payload['recommendations'] ?? [])<ul class="mt-2 list-disc pl-5 text-sm text-silver">@foreach ($s->payload['recommendations'] as $r)<li>{{ $r }}</li>@endforeach</ul>@endif
                @elseif ($s->kind === 'alt')
                    <div class="flex flex-wrap gap-4">
                        <img src="{{ $s->subject->url('small') }}" alt="" class="h-32 w-48 rounded object-cover" loading="lazy">
                        <div class="min-w-64 flex-1">
                            @if ($s->payload['unsure'] ?? false)<p class="mb-2"><span class="badge badge-orange">{{ __('AI nije siguran – proverite') }}</span></p>@endif
                            @foreach (locales() as $loc)
                                <label class="a-label" for="a{{ $s->id }}{{ $loc }}">{{ __('ALT (:loc)', ['loc' => strtoupper($loc)]) }}</label>
                                <input id="a{{ $s->id }}{{ $loc }}" name="alt[{{ $loc }}]" value="{{ $s->payload['alt'][$loc] ?? '' }}" maxlength="250" class="a-input mb-2" @disabled($s->status !== 'pending')>
                            @endforeach
                        </div>
                    </div>
                @else
                    @php
                        $b = \App\Models\Article::find($s->payload['b'] ?? 0);
                    @endphp
                    <p class="text-sm"><a class="text-cream hover:text-accent" href="{{ route('admin.articles.edit', $s->subject) }}">{{ $s->subject->t('title') }}</a> ↔ @if ($b)<a class="text-cream hover:text-accent" href="{{ route('admin.articles.edit', $b) }}">{{ $b->t('title') }}</a>@else<span class="text-muted">{{ __('(obrisan članak)') }}</span>@endif</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Sličnost naslova :title_similarity% · preklapanje teksta :text_similarity%', ['title_similarity' => $s->payload['title_similarity'], 'text_similarity' => $s->payload['text_similarity']]) }}</p>
                    <p class="mt-2 text-sm"><span class="badge {{ $s->payload['same_topic'] ? 'badge-orange' : 'badge-green' }}">{{ $recs[$s->payload['recommendation']] ?? '' }}</span> {{ $s->payload['explanation'] }}</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Spajanje ili preusmerenje radite ručno (članci, Preusmerenja). „Označi kao rešeno“ samo zatvara predlog.') }}</p>
                @endif

                @if ($s->status === 'pending' && $canDecide)
                    <div class="mt-4 flex gap-2">
                        <button name="action" value="apply" class="a-btn a-btn-primary a-btn-sm">{{ $s->kind === 'duplicate' ? __('Označi kao rešeno') : __('Primeni') }}</button>
                        <button name="action" value="dismiss" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbaci') }}</button>
                    </div>
                @endif
            </form>
        @empty
            <p class="a-card p-6 text-center text-sm text-muted">{{ __('Nema predloga u ovom prikazu.') }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $suggestions->links() }}</div>
</x-admin.layout>

@php
    $u = auth()->user();
    $nc = fn (string $text, ?string $url = null, ?string $cta = null) => '<div class="flex items-center gap-2"><span class="badge badge-gold" data-status="not_connected">'.e(__('Nije povezan')).'</span></div><p class="mt-2 text-xs text-muted">'.e(__($text)).'</p>'.($url ? '<a href="'.e($url).'" class="mt-2 inline-block text-xs font-semibold text-accent">'.e(__($cta ?? 'Podesi')).' →</a>' : '');
    $num = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp
@switch($key)
    @case('integrations')
        <ul class="space-y-1.5 text-xs">
            @foreach ($d['rows'] as $r)
                <li class="flex items-center gap-2"><x-admin.status :state="$r[1]" class="w-24 shrink-0" /><span class="min-w-0 truncate">{{ $r[0] }}</span></li>
            @endforeach
        </ul>
        @if (collect(['settings.manage', 'api.tokens', 'stream.manage'])->contains(fn ($p) => $u->hasPermission($p)))<a href="{{ route('admin.integrations') }}" class="mt-3 inline-block text-xs text-accent hover:underline">{{ __('Sve integracije →') }}</a>@endif
        @break
    @case('stream')
        @if (! $d['configured'])
            {!! $nc('Stream nije podešen ili je isključen. Radio status, slušaoci i trenutna pesma prikazuju se tek kada se poveže streaming server.', $u->hasPermission('stream.manage') ? route('admin.stream.edit') : null, 'Poveži stream') !!}
        @else
            @php $st = $d['s']->status; @endphp
            <p class="flex items-center gap-2 text-2xl font-bold {{ $st === 'online' ? 'text-success' : ($st === 'offline' ? 'text-danger' : 'text-muted') }}"><span class="dot"></span>{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => __('NEPROVERENO')][$st] ?? strtoupper($st) }}</p>
            <p class="mt-1 text-xs text-muted">{{ strtoupper($d['s']->stream_type) }}{{ $d['s']->bitrate ? ' · '.$d['s']->bitrate.' kbps' : '' }}{{ $d['s']->last_checked_at ? ' · '.__('provereno :ago', ['ago' => $d['s']->last_checked_at->diffForHumans()]) : __(' · još nije provereno') }}</p>
            <p class="mt-1 text-xs text-muted">{{ __('Provajder za muzičke želje:') }} {{ __($d['driver']) }}</p>
            @if ($d['s']->last_error)<p class="mt-2 text-xs text-danger">{{ $d['s']->last_error }}</p>@endif
            @if ($u->hasPermission('stream.manage'))<form method="POST" action="{{ route('admin.stream.test') }}" class="mt-3">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri sada') }}</button></form>@endif
        @endif
        @break

    @case('listeners')
        @if (! $d['configured'])
            {!! $nc('Broj slušalaca dolazi isključivo sa streaming servera. Bez povezanog streama ne prikazujemo procene.') !!}
        @elseif ($d['s']->status !== 'online' || $d['s']->current_listeners === null)
            <p class="stat-value text-muted">—</p>
            <p class="mt-1 text-xs text-muted">{{ $d['s']->status !== 'online' ? __('Stream trenutno nije online.') : __('Streaming server ne šalje broj slušalaca (proverite URL metapodataka).') }}</p>
        @else
            <p class="stat-value">{{ $num($d['s']->current_listeners) }}</p>
            <p class="mt-1 text-xs text-muted">{{ __('Rekord: :num · izvor: :d metapodaci', ['num' => $num($d['s']->peak_listeners), 'd' => strtoupper($d['s']->stream_type)]) }}</p>
        @endif
        @break

    @case('now_playing')
        @if (! $d['configured'])
            {!! $nc('Trenutna pesma se prikazuje kada streaming server ili automation softver šalje metapodatke.') !!}
        @elseif ($d['current'])
            <p class="truncate text-lg font-semibold text-cream">{{ $d['current']['title'] ?? '' }}</p>
            <p class="truncate text-sm text-muted">{{ $d['current']['artist'] ?? '' }}</p>
            <p class="mt-2 text-[11px] text-muted">{{ __('Iz metapodataka streama') }}{{ ($d['current']['track_id'] ?? null) ? __(' · pesma je u bazi') : __(' · pesma nije prepoznata u bazi') }}</p>
        @elseif ($d['fallback_title'])
            <p class="truncate text-base font-semibold text-cream">{{ $d['fallback_title'] }}</p>
            <p class="mt-1 text-[11px] text-muted">{{ __('Poslednji primljeni naslov:d. Ne znači da se trenutno emituje.', ['d' => $d['checked'] ? ' ('.$d['checked']->diffForHumans().')' : '']) }}</p>
        @else
            <p class="text-sm text-muted">{{ __('Streaming server još nije poslao naziv pesme.') }}</p>
        @endif
        @break

    @case('license')
        @php
            $lb = ['active' => ['badge-green', __('Aktivna')], 'issuer' => ['badge-green', __('Izdavač licenci')], 'offline' => ['badge-orange', __('Offline period')]][$d['status']] ?? ['badge-red', __('Nije važeća')];
        @endphp
        <p><span class="badge {{ $lb[0] }}">{{ $lb[1] }}</span></p>
        <p class="mt-2 text-sm">{{ stored_text($d['message']) }}</p>
        @if (! empty($d['payload']['customer']))<p class="mt-1 text-xs text-muted">{{ $d['payload']['customer'] }} · …{{ $d['payload']['hint'] }}</p>@endif
        <a href="{{ route('admin.license') }}" class="mt-3 inline-block text-xs text-accent hover:underline">{{ __('Detalji licence →') }}</a>
        @break
    @case('library')
        <p class="stat-value">{{ $num($d['tracks']) }}</p>
        <p class="text-xs text-muted">{{ __('pesama · :num izvođača · :num2 albuma', ['num' => $num($d['artists']), 'num2' => $num($d['albums'])]) }}</p>
        <div class="mt-3 space-y-1 text-xs">
            <a href="{{ route('admin.tracks.index', ['rights' => 'unknown']) }}" class="flex justify-between hover:text-accent"><span>{{ __('Bez potvrđenih prava emitovanja') }}</span><span class="{{ $d['no_rights'] ? 'text-gold' : 'text-muted' }}">{{ $num($d['no_rights']) }}</span></a>
            <div class="flex justify-between"><span>{{ __('Prava ističu za 30 dana') }}</span><span class="{{ $d['expiring'] ? 'text-danger' : 'text-muted' }}">{{ $num($d['expiring']) }}</span></div>
        </div>
        @break

    @case('requests')
        <a href="{{ route('admin.moderation.index', 'requests') }}" class="stat-value block {{ $d['pending'] ? 'text-accent' : '' }}">{{ $num($d['pending']) }}</a>
        <p class="text-xs text-muted">{{ __('čeka obradu') }}{{ $d['flagged'] ? ' · '.$d['flagged'].__(' označeno') : '' }}{{ $d['oldest'] ? ' · najstarija '.\Illuminate\Support\Carbon::parse($d['oldest'])->diffForHumans() : '' }}</p>
        @break

    @case('messages')
        <a href="{{ route('admin.moderation.index', 'messages') }}" class="stat-value block {{ $d['pending'] ? 'text-accent' : '' }}">{{ $num($d['pending']) }}</a>
        <p class="text-xs text-muted">{{ __('čeka moderaciju') }}{{ $d['flagged'] ? ' · '.$d['flagged'].__(' označeno') : '' }}@if ($d['contact'] !== null) {{ __('· nove kontakt poruke:') }} {{ $d['contact'] }}@endif</p>
        @break

    @case('articles')
        <a href="{{ route('admin.magazine') }}" class="stat-value block {{ $d['review'] ? 'text-accent' : '' }}">{{ $num($d['review']) }}</a>
        <p class="text-xs text-muted">{{ __('na proveri / odobravanju') }}</p>
        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $d['approved'] }}</p><p class="text-muted">{{ __('odobreno') }}</p></div>
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $d['drafts'] }}</p><p class="text-muted">{{ __('nacrti') }}</p></div>
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $d['scheduled'] }}</p><p class="text-muted">{{ __('zakazano') }}</p></div>
        </div>
        @break

    @case('ai')
        @if (! $d['enabled'])<p class="mb-2 text-xs"><span class="badge badge-gold">{{ __('AI isključen') }}</span> <span class="text-muted">{{ __('Globalni prekidač je isključen u AI podešavanjima.') }}</span></p>@endif
        <ul class="divide-y divide-[var(--a-line)]">
            @forelse ($d['agents'] as $row)
                @php $a = $row['agent']; @endphp
                <li class="flex items-center gap-3 py-2 text-sm">
                    <span class="dot {{ $a->killed_at ? 'text-danger' : ($row['blocked'] ? 'text-gold' : 'text-success') }}"></span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-cream">{{ stored_text($a->name) }}</span><span class="block truncate text-[11px] text-muted">{{ $row['blocked'] ?? __('Aktivan · režim: ').__(\App\Models\AiAgent::MODES[$a->mode] ?? $a->mode) }}</span></span>
                    <span class="text-right text-[11px] text-muted">{{ $row['today'] }} {{ __('danas') }}<br>${{ number_format($row['spend'], 2) }} {{ __('/ mes.') }}</span>
                </li>
            @empty
                <li class="py-2 text-sm text-muted">{{ __('Agenti još nisu inicijalizovani.') }} <a class="text-accent" href="{{ route('admin.ai.index') }}">{{ __('Otvori AI kontrolnu tablu') }}</a></li>
            @endforelse
        </ul>
        @break

    @case('alerts')
        @forelse ($d['alerts'] as $al)
            @php $tone = ['critical' => 'danger', 'high' => 'accent', 'normal' => 'gold'][$al['level']] ?? 'muted'; @endphp
            <div class="mb-2 flex items-start gap-2 rounded-lg border border-line p-2 text-sm">
                <span class="mt-1.5 dot shrink-0" style="color: var(--a-{{ $tone }})"></span>
                <span class="flex-1">{{ $al['text'] }}</span>
                @if ($al['url'])<a href="{{ $al['url'] }}" class="shrink-0 text-xs font-semibold text-accent">{{ __('Otvori') }}</a>@endif
            </div>
        @empty
            <p class="flex items-center gap-2 text-sm text-success"><span class="dot"></span>{{ __('Nema aktivnih sistemskih upozorenja.') }}</p>
        @endforelse
        @break

    @case('visits')
        <div class="flex flex-wrap gap-6">
            <div><p class="stat-value">{{ $num($d['views']) }}</p><p class="text-xs text-muted">{{ __('poseta (30 dana)') }}</p></div>
            <div><p class="stat-value">{{ $num($d['visitors']) }}</p><p class="text-xs text-muted">{{ __('jedinstvenih') }}</p></div>
            <div><p class="stat-value">{{ $num($d['today']) }}</p><p class="text-xs text-muted">{{ __('danas') }}</p></div>
        </div>
        @php $max = max(1, max($d['daily'] ?: [0])); @endphp
        <div class="mt-4 flex h-28 items-end gap-[3px]" role="img" aria-label="{{ __('Posete po danima, poslednjih 30 dana') }}">
            @foreach ($d['daily'] as $day => $c)
                <div class="group relative flex-1 rounded-t bg-accent/60 hover:bg-accent" style="height: {{ max(2, round($c / $max * 100)) }}%" title="{{ \Carbon\Carbon::parse($day)->format('d.m.') }}: {{ $c }}"></div>
            @endforeach
        </div>
        <p class="mt-2 text-[11px] text-muted">{{ __('Sopstvena statistika bez kolačića i botova.') }}</p>
        @break

    @case('listening')
        <p class="stat-value">{{ $num($d['plays']) }}</p>
        <p class="text-xs text-muted">{{ __('emitovanja zabeleženo u istoriji') }}</p>
        @if ($d['with_listeners'])
            <p class="mt-2 text-xs">{{ __('Prosečno slušalaca po pesmi:') }} <strong class="text-cream">{{ $num($d['avg_listeners']) }}</strong> {{ __('· maksimum:') }} <strong class="text-cream">{{ $num($d['max_listeners']) }}</strong></p>
        @else
            <p class="mt-2 text-xs text-muted">{{ __('Broj slušalaca po pesmi nije dostupan (streaming server ga ne šalje).') }}</p>
        @endif
        @if ($d['top']->isNotEmpty())
            <ol class="mt-3 space-y-1 text-xs">
                @foreach ($d['top'] as $i => $t)<li class="flex gap-2"><span class="w-4 text-muted">{{ $i + 1 }}.</span><span class="flex-1 truncate">{{ $t->artist_name }} – {{ $t->track_title }}</span><span class="text-muted">{{ $t->c }}×</span></li>@endforeach
            </ol>
        @endif
        @break

    @case('ads')
        <p class="stat-value">{{ $num($d['running']) }}</p>
        <p class="text-xs text-muted">{{ __('aktivnih kampanja') }}{{ $d['ending'] ? ' · '.$d['ending'].__(' ističe za 7 dana') : '' }}</p>
        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $num($d['impressions']) }}</p><p class="text-muted">{{ __('prikaza') }}</p></div>
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $num($d['clicks']) }}</p><p class="text-muted">{{ __('klikova') }}</p></div>
            <div class="a-sunken p-2"><p class="font-bold text-cream">{{ $d['ctr'] !== null ? number_format($d['ctr'], 2, ',', '.').'%' : '—' }}</p><p class="text-muted">{{ __('CTR') }}</p></div>
        </div>
        @break

    @case('quick')
        <div class="grid gap-1">
            @forelse ($d['actions'] as $a)
                @include('admin.partials.quick-action', ['a' => $a, 'class' => 'flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-left text-sm hover:bg-panel-2'])
            @empty
                <p class="text-sm text-muted">{{ __('Nema dostupnih brzih akcija za vašu ulogu.') }}</p>
            @endforelse
        </div>
        @break

    @case('activity')
        <ul class="divide-y divide-[var(--a-line)] text-sm">
            @forelse ($d['logs'] as $log)
                <li class="flex gap-3 py-2"><span class="w-20 shrink-0 text-xs text-muted">{{ $log->created_at?->format('d.m. H:i') }}</span><span class="flex-1"><span class="text-cream">{{ $log->user?->name ?? __('Sistem') }}</span> <span class="text-muted">{{ stored_text($log->description ?: $log->event) }}</span></span></li>
            @empty
                <li class="py-3 text-muted">{{ __('Još nema zabeleženih aktivnosti.') }}</li>
            @endforelse
        </ul>
        <a href="{{ route('admin.activity') }}" class="mt-2 inline-block text-xs font-semibold text-accent">{{ __('Sve aktivnosti →') }}</a>
        @break

    @case('top_content')
        <ol class="space-y-1.5 text-sm">
            @forelse ($d['pages'] as $p)
                <li class="flex gap-2"><span class="flex-1 truncate" title="{{ $p->path }}">{{ $p->title ?: $p->path }}</span><span class="text-muted">{{ $p->c }}</span></li>
            @empty
                <li class="text-muted">{{ __('Još nema podataka o posetama.') }}</li>
            @endforelse
        </ol>
        @break
@endswitch

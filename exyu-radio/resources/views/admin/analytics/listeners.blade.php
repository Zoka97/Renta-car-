@php
    $periods = [1 => '24 h', 7 => '7 dana', 30 => '30 dana', 90 => '90 dana', 365 => 'godina'];
    $fmtH = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.');
    $dur = function ($s) { $h = intdiv((int) $s, 3600); return $h >= 1 ? number_format($h, 0, ',', '.').' h' : intdiv((int) $s, 60).' min'; };
    $days = $days; $dayNames = [1 => __('Pon'), 2 => __('Uto'), 3 => __('Sre'), 4 => __('Čet'), 5 => __('Pet'), 6 => __('Sub'), 7 => __('Ned')];
    $streamOk = $stream->isConfigured();
@endphp
<x-admin.layout :title="__('Analitika slušanosti')" :subtitle="__('Broj slušalaca se uzorkuje sa streaming servera svakog minuta. Prikazuju se samo stvarno izmereni podaci; periodi bez uzoraka ostaju prazni.')">
    <x-slot:actions>@foreach ($periods as $d => $l)<a href="{{ route('admin.analytics.listeners', ['days' => $d]) }}" class="a-btn {{ $days === $d ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($l)) }}</a>@endforeach</x-slot:actions>

    {{-- Data source status --}}
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="stat"><p class="stat-label">{{ __('Streaming server') }}</p>
            <p class="mt-1 text-sm">@if ($streamOk)<span class="badge badge-green">{{ __('Povezan') }}</span>@else<span class="badge badge-gray">{{ __('Not Connected') }}</span>@endif</p>
            <p class="mt-1 text-xs text-muted">{{ $lastSample ? __('Poslednji uzorak: ').$lastSample->sampled_at->format('d.m.Y H:i').' ('.$lastSample->listeners.')' : __('Još nema nijednog uzorka.') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Zakazani zadaci (cron)') }}</p>
            <p class="mt-1 text-sm">@if ($cronOk)<span class="badge badge-green">{{ __('Rade') }}</span>@else<span class="badge badge-red">{{ __('Ne rade') }}</span>@endif</p>
            <p class="mt-1 text-xs text-muted">{{ __('Uzorkovanje pokreće') }} <code>php artisan schedule:run</code> {{ __('svakog minuta.') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Države i gradovi (GeoIP)') }}</p>
            <p class="mt-1 text-sm">@if ($stream->hasIcecastAdmin() && $geoDb)<span class="badge badge-green">{{ __('Povezano') }}</span>@else<span class="badge badge-gray">{{ __('Not Connected') }}</span>@endif</p>
            <p class="mt-1 text-xs text-muted">@if (! $stream->hasIcecastAdmin()) {{ __('Potreban je Icecast admin pristup.') }} @endif @if (! $geoDb) {{ __('Nedostaje GeoLite2-City baza.') }} @endif @if ($geoStatus) {{ $geoStatus }} @endif</p></div>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-4">
        <div class="stat"><p class="stat-label">{{ __('Prosečno slušalaca') }}</p><p class="stat-value mt-1">{{ $fmtH($summary['avg']) }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Najviše istovremeno') }}</p><p class="stat-value mt-1">{{ $summary['peak'] ?? '—' }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Sati slušanja') }}</p><p class="stat-value mt-1">{{ $fmtH($summary['listener_hours']) }}</p><p class="text-xs text-muted">{{ __('zbir slušalaca × vreme') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Pokrivenost merenjem') }}</p><p class="stat-value mt-1 {{ $summary['coverage'] < 90 ? 'text-gold' : '' }}">{{ $summary['coverage'] }}%</p><p class="text-xs text-muted">{{ number_format($summary['samples'], 0, ',', '.') }} {{ __('uzoraka u periodu') }}</p></div>
    </div>

    <section class="a-card a-card-pad mt-4 min-w-0">
        <h3 class="stat-label">{{ __('Broj slušalaca') }} {{ $days <= 2 ? '(po minutu)' : '(prosek po satu)' }}</h3>
        @if (count($series) < 2)
            <p class="mt-3 text-sm text-muted">{{ __('Nema dovoljno uzoraka za grafikon.') }} @unless ($streamOk) {{ __('Povežite streaming server u') }} <a class="text-accent" href="{{ route('admin.stream.edit') }}">{{ __('Streaming podešavanjima') }}</a>. @endunless</p>
        @else
            @php
                $max = max(1, max(array_column($series, 'v'))); $n = count($series); $w = 1000; $h = 200;
                $pts = collect($series)->values()->map(fn ($p, $i) => round($i / ($n - 1) * $w, 1).','.round($h - $p['v'] / $max * ($h - 10), 1))->implode(' ');
            @endphp
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="mt-3 h-48 w-full" preserveAspectRatio="none" role="img" aria-label="{{ __('Grafikon broja slušalaca') }}">
                <polyline points="0,{{ $h }} {{ $pts }} {{ $w }},{{ $h }}" fill="var(--a-accent)" fill-opacity="0.12" stroke="none"/>
                <polyline points="{{ $pts }}" fill="none" stroke="var(--a-accent)" stroke-width="2" vector-effect="non-scaling-stroke"/>
            </svg>
            <div class="mt-1 flex justify-between text-xs text-muted"><span>{{ $series[0]['t'] }}</span><span>{{ __('max') }} {{ $max }}</span><span>{{ end($series)['t'] }}</span></div>
            <p class="mt-1 text-xs text-muted">{{ __('Kad server nije bio dostupan, uzorci ne postoje – grafikon spaja susedne izmerene tačke i ne izmišlja vrednosti.') }}</p>
        @endif
    </section>

    <section class="a-card a-card-pad mt-4 min-w-0">
        <h3 class="stat-label">{{ __('Prosek po danu u nedelji i satu') }}</h3>
        @if (! $heatmap)
            <p class="mt-3 text-sm text-muted">{{ __('Nema satnih podataka za period (satni zbirovi se prave posle svakog punog sata).') }}</p>
        @else
            @php $hmax = max(1, collect($heatmap)->flatten()->max()); @endphp
            <div class="mt-3 overflow-x-auto"><table class="min-w-[720px] text-[10px]">
                <tr><td></td>@for ($hh = 0; $hh < 24; $hh++)<td class="px-0.5 text-center text-muted">{{ $hh }}</td>@endfor</tr>
                @foreach ($dayNames as $d => $l)
                    <tr><td class="pr-2 text-muted">{{ __((string) ($l)) }}</td>
                        @for ($hh = 0; $hh < 24; $hh++)
                            @php $val = $heatmap[$d][$hh] ?? null; @endphp
                            <td class="p-0.5"><div class="h-6 w-full min-w-6 rounded-sm text-center leading-6" style="{{ $val === null ? 'background: transparent; border: 1px dashed var(--a-line)' : 'background: color-mix(in srgb, var(--a-accent) '.round(10 + $val / $hmax * 85).'%, transparent)' }}" title="{{ __((string) ($l)) }} {{ $hh }}:00 – {{ $val === null ? __('nema podataka') : $val }}">{{ $val === null ? '' : round($val) }}</div></td>
                        @endfor
                    </tr>
                @endforeach
            </table></div>
        @endif
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        @foreach (['topTracks' => __('Najemitovanije pesme'), 'topArtists' => __('Najemitovaniji izvođači')] as $k => $l)
            <section class="a-card a-card-pad min-w-0">
                <h3 class="stat-label">{{ __((string) ($l)) }}</h3>
                @if (! $$k)<p class="mt-3 text-sm text-muted">{{ __('Nema emitovanja u periodu.') }}</p>@else
                    <ol class="mt-3 space-y-1 text-sm">@foreach ($$k as $r)<li class="flex gap-2"><span class="min-w-0 flex-1 truncate">{{ $k === 'topTracks' ? $r->artist_name.' – '.$r->track_title : $r->artist_name }}</span><span class="text-muted">{{ $r->plays }}×</span><span class="w-14 text-right" title="{{ __('Prosečan broj slušalaca u trenutku emitovanja') }}">{{ $r->avg_listeners !== null ? '⌀ '.round($r->avg_listeners) : '—' }}</span></li>@endforeach</ol>
                @endif
            </section>
        @endforeach
        <section class="a-card a-card-pad min-w-0">
            <h3 class="stat-label">{{ __('Najveća publika') }}</h3>
            @if (! $bestAudience)<p class="mt-3 text-sm text-muted">{{ __('Nema emitovanja sa zabeleženim brojem slušalaca.') }}</p>@else
                <ol class="mt-3 space-y-1 text-sm">@foreach ($bestAudience as $r)<li class="flex gap-2"><span class="min-w-0 flex-1 truncate">{{ $r->artist_name }} – {{ $r->track_title }}</span><span class="text-muted">{{ $r->played_at->format('d.m. H:i') }}</span><span class="w-10 text-right">{{ $r->listeners }}</span></li>@endforeach</ol>
            @endif
        </section>
    </div>
    <p class="mt-2 text-xs text-muted">{{ __('„Najemitovanije“ se računa iz istorije emitovanja; prosečan broj slušalaca je onaj zabeležen u trenutku kada je pesma krenula (ako je bio poznat).') }}</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @foreach (['countries' => __('Države'), 'cities' => __('Gradovi')] as $k => $l)
            <section class="a-card a-card-pad min-w-0">
                <h3 class="stat-label">{{ __((string) ($l)) }} {{ __('(ukupno vreme slušanja)') }}</h3>
                @if (! $$k)
                    <p class="mt-3 text-sm text-muted">@if ($stream->hasIcecastAdmin() && $geoDb) {{ __('Još nema podataka za period.') }} @else {{ __('Nije povezan – potrebni su Icecast admin pristup i lokalna GeoLite2-City baza (vidi ispod).') }} @endif</p>
                @else
                    <ol class="mt-3 space-y-1 text-sm">@foreach ($$k as $r)<li class="flex gap-2"><span class="w-8 text-muted">{{ $r->country_code ?: '??' }}</span><span class="min-w-0 flex-1 truncate">{{ $k === 'cities' ? $r->city : ($r->country_code && class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$r->country_code, 'sr_Latn') : ($r->country_code ?: __('Nepoznato'))) }}</span><span class="text-muted">{{ $r->sessions }} {{ __('konekcija') }}</span><span class="w-16 text-right">{{ $dur($r->secs) }}</span></li>@endforeach</ol>
                @endif
            </section>
        @endforeach
    </div>

    @if ($canSettings)
        <section class="a-card a-card-pad mt-4">
            <h3 class="stat-label">{{ __('Icecast admin API (za države i gradove)') }}</h3>
            <p class="mt-2 text-xs text-muted">{{ __('Svakih 5 minuta čita se lista povezanih slušalaca (') }}<code>/admin/listclients</code>{{ __('). IP adrese se nikada ne čuvaju – koriste se samo u memoriji za određivanje države/grada preko lokalne GeoLite2-City baze (:geodbpath). Bazu preuzimate sa maxmind.com (besplatan nalog) i kopirate na tu putanju.', ['geodbpath' => \App\Services\ListenerAnalytics\ListenerSampler::geoDbPath()]) }}</p>
            <form method="POST" action="{{ route('admin.analytics.icecast') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf @method('PUT')
                <div><label class="a-label" for="ic_url">{{ __('Adresa Icecast servera') }}</label><input id="ic_url" name="icecast_admin_url" value="{{ old('icecast_admin_url', $stream->icecast_admin_url) }}" class="a-input" placeholder="{{ __('https://stream.example.com:8000') }}">@error('icecast_admin_url')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="ic_mount">{{ __('Mount') }}</label><input id="ic_mount" name="icecast_mount" value="{{ old('icecast_mount', $stream->icecast_mount) }}" class="a-input" placeholder="{{ __('/live') }}">@error('icecast_mount')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="ic_user">{{ __('Admin korisnik') }}</label><input id="ic_user" name="icecast_admin_user" value="{{ old('icecast_admin_user', $stream->icecast_admin_user) }}" class="a-input" autocomplete="off"></div>
                <div><label class="a-label" for="ic_pass">{{ __('Admin lozinka') }}</label><input id="ic_pass" type="password" name="icecast_admin_password" class="a-input" autocomplete="new-password" placeholder="{{ $stream->icecast_admin_password ? __('•••••••• (sačuvana – ostavite prazno da zadržite)') : '' }}">
                    @if ($stream->icecast_admin_password)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_password" value="1"> {{ __('Obriši sačuvanu lozinku') }}</label>@endif</div>
                <div class="flex gap-2 sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button><button form="ic-test" class="a-btn a-btn-ghost">{{ __('Testiraj vezu') }}</button></div>
            </form>
            <form id="ic-test" method="POST" action="{{ route('admin.analytics.icecast.test') }}">@csrf</form>
            <p class="mt-2 text-xs text-muted">{{ __('Lozinka se čuva šifrovano i nikada se ne prikazuje.') }}</p>
        </section>
    @endif
</x-admin.layout>

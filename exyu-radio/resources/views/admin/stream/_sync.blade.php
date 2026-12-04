@php
    $prov = $s->provider ?: 'none';
    $info = (array) $s->provider_info;
    $rep = (array) $s->provider_sync_report;
@endphp
<section id="sync" class="a-card mt-6 max-w-6xl p-5">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="font-display text-xl text-cream">{{ __('Sinhronizacija biblioteke i AutoDJ') }}</h2>
        @if ($prov === 'azuracast')
            <form method="POST" action="{{ route('admin.stream.sync') }}">@csrf<button class="a-btn a-btn-primary a-btn-sm">{{ __('Sinhronizuj medije i plejliste') }}</button></form>
            <form method="POST" action="{{ route('admin.stream.sync') }}">@csrf<input type="hidden" name="what" value="info"><button class="a-btn a-btn-ghost a-btn-sm">{{ __('Osveži podatke o stanici') }}</button></form>
        @else
            <x-admin.status state="not_connected" />
        @endif
    </div>
    @if ($prov !== 'azuracast')
        <p class="mt-2 text-xs text-muted">{{ __('Automatska sinhronizacija medija i plejlista i AutoDJ podaci dostupni su kada je aktivan provajder AzuraCast.') }}</p>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div>
            <p class="stat-label">{{ __('Biblioteka (:n pesama)', ['n' => $library['total']]) }}</p>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach (\App\Models\Track::AUDIO as $k => $l)<li class="flex justify-between"><a class="hover:text-accent" href="{{ route('admin.tracks.index', ['audio' => $k]) }}">{{ __($l) }}</a><span>{{ $library['audio'][$k] ?? 0 }}</span></li>@endforeach
            </ul>
            <ul class="mt-2 space-y-1 border-t border-line pt-2 text-sm">
                @foreach (\App\Models\Track::SYNC as $k => $l)<li class="flex justify-between"><a class="hover:text-accent" href="{{ route('admin.tracks.index', ['sync' => $k]) }}">{{ __($l) }}</a><span>{{ $library['sync'][$k] ?? 0 }}</span></li>@endforeach
            </ul>
        </div>
        <div>
            <p class="stat-label">{{ __('Poslednja sinhronizacija') }}</p>
            @if ($rep)
                <p class="mt-2 text-sm">{{ $s->provider_synced_at?->format('d.m.Y H:i') }}</p>
                <ul class="mt-1 text-sm">
                    <li>{{ __('Fajlova na serveru: :n', ['n' => $rep['files'] ?? 0]) }}</li>
                    <li>{{ __('Povezano pesama: :n', ['n' => $rep['matched'] ?? 0]) }}</li>
                    <li class="{{ ($rep['missing'] ?? 0) ? 'text-gold' : '' }}">{{ __('Nedostaje na serveru: :n', ['n' => $rep['missing'] ?? 0]) }}</li>
                    <li>{{ __('Fajlova kojih nema u biblioteci: :n', ['n' => $rep['unmatched'] ?? 0]) }}</li>
                </ul>
                @if (! empty($rep['unmatched_sample']))<details class="mt-1 text-xs text-muted"><summary class="cursor-pointer">{{ __('Primeri fajlova van biblioteke') }}</summary><ul>@foreach ($rep['unmatched_sample'] as $u)<li>{{ $u }}</li>@endforeach</ul></details>@endif
            @else
                <p class="mt-2 text-sm text-muted">{{ __('Još nije sinhronizovano.') }}</p>
            @endif
        </div>
        <div>
            <p class="stat-label">{{ __('AutoDJ i stanica') }}</p>
            @if (! empty($info['name']))
                <ul class="mt-2 space-y-1 text-sm">
                    <li>{{ __('Stanica:') }} <strong class="text-cream">{{ $info['name'] }}</strong></li>
                    <li>{{ __('AutoDJ:') }} {{ ($info['backend'] ?? 'none') === 'none' ? __('isključen') : $info['backend'] }} · {{ __('server:') }} {{ $info['frontend'] ?? '—' }}</li>
                    @isset($info['is_online'])<li>{{ __('Stanje:') }} <span class="badge {{ $info['is_online'] ? 'badge-green' : 'badge-red' }}">{{ $info['is_online'] ? __('emituje') : __('ne emituje') }}</span> @if (! empty($info['live']))<span class="badge badge-orange">{{ __('uživo: :n', ['n' => $info['streamer'] ?: '—']) }}</span>@endif</li>@endisset
                    @if (! empty($info['now_playing']))<li>{{ __('Sada:') }} {{ $info['now_playing'] }} @if (! empty($info['playlist']))<span class="text-muted">({{ $info['playlist'] }})</span>@endif</li>@endif
                    @if (! empty($info['playing_next']))<li>{{ __('Sledeće:') }} {{ $info['playing_next'] }}</li>@endif
                    @foreach ($info['mounts'] ?? [] as $m)<li class="text-xs text-muted">{{ $m['name'] }} · {{ $m['format'] }} {{ $m['bitrate'] }} kbps</li>@endforeach
                    <li class="text-xs text-muted">{{ __('Podaci od :t (iz AzuraCast API-ja)', ['t' => \Illuminate\Support\Carbon::parse($info['checked_at'])->format('d.m.Y H:i')]) }}</li>
                </ul>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('Nema podataka – osvežite podatke o stanici.') }}</p>
            @endif
        </div>
    </div>
    @if (! empty($info['playlists']))
        <table class="a-table mt-4 w-full text-sm">
            <thead><tr><th>{{ __('AzuraCast plejlista') }}</th><th>{{ __('Vrsta') }}</th><th>{{ __('Pesama') }}</th><th>{{ __('Težina') }}</th><th>{{ __('Aktivna') }}</th></tr></thead>
            <tbody>@foreach ($info['playlists'] as $pl)<tr><td>{{ $pl['name'] }}</td><td>{{ $pl['type'] }}</td><td>{{ $pl['songs'] ?? '—' }}</td><td>{{ $pl['weight'] ?? '—' }}</td><td>{{ $pl['is_enabled'] ? __('da') : __('ne') }}</td></tr>@endforeach</tbody>
        </table>
    @endif
</section>

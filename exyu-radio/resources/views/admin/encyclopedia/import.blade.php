<x-admin.layout :title="__('Uvoz enciklopedije iz MusicBrainz-a')" :subtitle="__('Izvođači, članovi, albumi, izdavači i pesme iz otvorene muzičke baze MusicBrainz, sa linkom ka izvoru uz svaki unos. Popunjavaju se samo prazna polja.')">
    @php
        $sBadge = ['pending' => 'badge-orange', 'done' => 'badge-green', 'error' => 'badge-red', 'skipped' => 'badge-gray'];
        $sLabel = ['pending' => __('Na čekanju'), 'done' => __('Urađeno'), 'error' => __('Greška'), 'skipped' => __('Preskočeno')];
        $imp = $st['imported'];
    @endphp

    <div class="mb-6 grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2" data-import-state="{{ $cfg['enabled'] ? 'on' : 'off' }}">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-display text-2xl text-cream">{{ __('Status') }}</h2>
                <x-admin.status :state="$st['running'] ? 'active' : ($cfg['enabled'] ? 'active' : 'disabled')" />
                @if ($st['running'])<span class="text-sm text-green-300">{{ __('Uvoz upravo radi…') }}</span>@endif
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div><p class="stat-label">{{ __('Izvođači sa MusicBrainz vezom') }}</p><p class="text-2xl text-cream" data-imported-artists>{{ number_format($imp['artists'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Albumi') }}</p><p class="text-2xl text-cream">{{ number_format($imp['albums'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Pesme (katalog)') }}</p><p class="text-2xl text-cream" data-imported-tracks>{{ number_format($imp['tracks'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Pesme iz biblioteke povezane') }}</p><p class="text-2xl text-cream">{{ number_format($imp['tracks_linked'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Izdavačke kuće') }}</p><p class="text-2xl text-cream">{{ number_format($imp['labels'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Članstva u bendovima') }}</p><p class="text-2xl text-cream">{{ number_format($imp['members'], 0, ',', '.') }}</p></div>
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('Koraka na čekanju: :n', ['n' => number_format($st['pending'], 0, ',', '.')]) }}
                @if ($st['last'])· {{ __('Poslednji rad: :t – :i koraka, :a izvođača, :b albuma, :s pesama, :f dopunjenih polja, :e grešaka', ['t' => \Illuminate\Support\Carbon::parse($st['last']['at'])->format('d.m.Y H:i'), 'i' => $st['last']['items'] ?? 0, 'a' => $st['last']['artists'] ?? 0, 'b' => $st['last']['albums'] ?? 0, 's' => $st['last']['tracks'] ?? 0, 'f' => $st['last']['filled'] ?? 0, 'e' => $st['last']['errors'] ?? 0]) }}@endif
            </p>
            <div class="mt-3 overflow-x-auto">
                <table class="a-table">
                    <thead><tr><th>{{ __('Korak') }}</th><th class="text-right">{{ __('Na čekanju') }}</th><th class="text-right">{{ __('Urađeno') }}</th><th class="text-right">{{ __('Preskočeno') }}</th><th class="text-right">{{ __('Greška') }}</th></tr></thead>
                    <tbody>
                    @foreach (\App\Models\EncyclopediaImportItem::TYPES as $type => $label)
                        <tr><td class="text-sm">{{ __($label) }}</td>
                            @foreach (['pending', 'done', 'skipped', 'error'] as $s)<td class="text-right text-sm">{{ number_format($st['queue'][$type][$s] ?? 0, 0, ',', '.') }}</td>@endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.encyclopedia-import.run') }}">@csrf<button class="a-btn a-btn-primary a-btn-sm" @disabled($st['running'])>{{ __('Pokreni sada (2 minuta)') }}</button></form>
                @if ($st['errors']->isNotEmpty())
                    <form method="POST" action="{{ route('admin.encyclopedia-import.retry') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Ponovi neuspele korake') }}</button></form>
                @endif
                <a href="{{ route('admin.encyclopedia-ai.index') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Kompletnost enciklopedije →') }}</a>
            </div>
        </div>

        <div class="space-y-5">
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Kako radi') }}</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted">
                    <li>{{ __('Podaci su iz MusicBrainz-a, otvorene baze koju održavaju urednici iz celog sveta (slobodni za korišćenje). Ništa ne piše AI i ništa se ne izmišlja.') }}</li>
                    <li>{{ __('Svaki izvođač, album i izdavač dobija link ka svom MusicBrainz zapisu kao izvor.') }}</li>
                    <li>{{ __('Popunjavaju se samo prazna polja. Postojeći podaci i polja koja je urednik potvrdio se ne menjaju.') }}</li>
                    <li>{{ __('Pesme iz uvoza su katalog (bez audio fajla): ne ulaze u program radija ni u muzičke želje.') }}</li>
                    <li>{{ __('MusicBrainz dozvoljava jedan zahtev u sekundi, pa uvoz radi postepeno: svakih 10 minuta po 9 minuta, dok se red ne isprazni.') }}</li>
                </ul>
            </div>
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Uvezi jednog izvođača') }}</h2>
                <form method="POST" action="{{ route('admin.encyclopedia-import.artist') }}" class="mt-3 space-y-2">@csrf
                    <input name="mbid" class="a-input" placeholder="https://musicbrainz.org/artist/…" required>
                    <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Stavi na početak reda') }}</button>
                </form>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.encyclopedia-import.settings') }}" class="a-card mb-6 p-5">@csrf @method('PUT')
        <h2 class="font-display text-2xl text-cream">{{ __('Podešavanja uvoza') }}</h2>
        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="enabled" value="1" @checked($cfg['enabled'])> {{ __('Automatski uvoz po rasporedu (svakih 10 minuta)') }}</label>
        <p class="a-label mt-4">{{ __('Države') }}</p>
        <div class="mt-1 grid gap-1 sm:grid-cols-3">
            @foreach (\App\Services\Encyclopedia\MusicBrainzImporter::COUNTRIES as $code => $name)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="countries[]" value="{{ $code }}" @checked(in_array($code, (array) $cfg['countries'], true))> {{ __($name) }}</label>
            @endforeach
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><label class="a-label">{{ __('Početak rada od godine') }}</label><input type="number" name="year_from" class="a-input" value="{{ $cfg['year_from'] }}" min="1900" max="2100"></div>
            <div><label class="a-label">{{ __('do godine') }}</label><input type="number" name="year_to" class="a-input" value="{{ $cfg['year_to'] }}" min="1900" max="2100"></div>
        </div>
        <p class="mt-1 text-xs text-muted">{{ __('Pretraga po državi uzima izvođače koji su počeli sa radom (ili rođeni) u ovom periodu. Prazno = svi. Postojeći izvođači se povezuju bez obzira na godine.') }}</p>
        <div class="mt-4 grid gap-2 sm:grid-cols-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="members" value="1" @checked($cfg['members'])> {{ __('Članovi bendova (i bivši)') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="tracks" value="1" @checked($cfg['tracks'])> {{ __('Spisak pesama, izdavač, format i autori pesama') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="live" value="1" @checked($cfg['live'])> {{ __('Albumi uživo') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="compilations" value="1" @checked($cfg['compilations'])> {{ __('Kompilacije') }}</label>
        </div>
        <button class="a-btn a-btn-primary mt-4">{{ __('Sačuvaj') }}</button>
    </form>

    <div class="a-card p-5">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-2xl text-cream">{{ __('Poslednji koraci') }}</h2>
            <div class="ml-auto flex flex-wrap gap-1 text-sm">
                <a href="{{ route('admin.encyclopedia-import.index') }}" class="a-btn a-btn-ghost a-btn-sm @if (! $status) ring-1 ring-orange-400 @endif">{{ __('Svi') }}</a>
                @foreach ($sLabel as $k => $l)<a href="{{ route('admin.encyclopedia-import.index', ['status' => $k]) }}" class="a-btn a-btn-ghost a-btn-sm @if ($status === $k) ring-1 ring-orange-400 @endif">{{ $l }}</a>@endforeach
            </div>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="a-table">
                <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Korak') }}</th><th>{{ __('Naziv') }}</th><th>{{ __('Status') }}</th><th>{{ __('Rezultat / greška') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $it)
                    <tr>
                        <td class="whitespace-nowrap text-xs">{{ $it->updated_at?->format('d.m. H:i') }}</td>
                        <td class="whitespace-nowrap text-xs">{{ __(\App\Models\EncyclopediaImportItem::TYPES[$it->type] ?? $it->type) }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $it->label ?: $it->external_id }}</td>
                        <td><span class="badge {{ $sBadge[$it->status] ?? 'badge-gray' }}">{{ $sLabel[$it->status] ?? $it->status }}</span></td>
                        <td class="text-xs text-muted">{{ $it->error ?: ($it->result['note'] ?? collect((array) $it->result)->except('note')->map(fn ($v, $k) => $k.': '.(is_array($v) ? implode(', ', $v) : $v))->implode(' · ')) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">{{ __('Red je prazan. Uključite uvoz ili kliknite „Pokreni sada“.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>
</x-admin.layout>

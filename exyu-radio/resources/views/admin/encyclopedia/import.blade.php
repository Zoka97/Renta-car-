<x-admin.layout :title="__('Uvoz enciklopedije iz MusicBrainz-a')" :subtitle="__('Izvođači, članovi, albumi, izdavači i pesme iz otvorene muzičke baze MusicBrainz, sa linkom ka izvoru uz svaki unos. Popunjavaju se samo prazna polja.')">
    @php
        $sBadge = ['pending' => 'badge-orange', 'done' => 'badge-green', 'error' => 'badge-red', 'skipped' => 'badge-gray'];
        $sLabel = ['pending' => __('Na čekanju'), 'done' => __('Urađeno'), 'error' => __('Greška'), 'skipped' => __('Preskočeno')];
        $imp = $st['imported'];
    @endphp

    {{-- Progress (2.7.3): polled every 5 s; the job keeps running when this page is closed. --}}
    <div class="a-card mb-6 p-5" data-import-progress
         x-data="{ p: @js($progress), timer: null,
             eta(m) { if (! m) return ''; if (m < 60) return m + ' min'; const h = Math.floor(m / 60); return h < 48 ? h + ' h ' + (m % 60) + ' min' : Math.round(h / 24) + ' {{ __('dana') }}' },
             fmt(n) { return new Intl.NumberFormat('sr-RS').format(n) },
             poll() { fetch('{{ route('admin.encyclopedia-import.progress') }}', { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : null).then(d => { if (d) this.p = d }) } }"
         x-init="timer = setInterval(() => { if (p.active || p.running) poll() }, 5000)" x-on:livewire:navigating.window="clearInterval(timer)">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-2xl text-cream">{{ __('Napredak uvoza') }}</h2>
            <span class="badge badge-green" x-show="p.running" x-cloak>{{ __('Radi upravo sada') }}</span>
            <span class="badge badge-orange" x-show="p.active && ! p.running" x-cloak>{{ __('U toku – nastavlja se za najviše minut') }}</span>
            <span class="badge badge-gray" x-show="! p.active && ! p.running" x-cloak>{{ __('Ne radi') }}</span>
            <div class="ml-auto flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.encyclopedia-import.run') }}" x-show="! p.active">@csrf<button class="a-btn a-btn-primary a-btn-sm" data-import-start>{{ __('Pokreni sada') }}</button></form>
                <form method="POST" action="{{ route('admin.encyclopedia-import.stop') }}" x-show="p.active || p.running" x-cloak onsubmit="return window.confirm(@js(__('Zaustaviti uvoz? Već uvezeni podaci ostaju, a uvoz kasnije nastavlja od mesta gde je stao.')))">@csrf<button class="a-btn a-btn-danger a-btn-sm" data-import-stop>{{ __('Zaustavi uvoz') }}</button></form>
            </div>
        </div>
        <div class="mt-4 h-4 w-full overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="p.percent" aria-label="{{ __('Napredak uvoza') }}">
            <div class="h-4 rounded-full bg-gradient-to-r from-orange-500 to-amber-300 transition-all duration-700" :style="'width: ' + p.percent + '%'" style="width: {{ $progress['percent'] }}%"></div>
        </div>
        <div class="mt-2 flex flex-wrap items-baseline gap-x-6 gap-y-1 text-sm">
            <p class="text-cream"><span class="text-2xl font-bold" x-text="p.percent + '%'">{{ $progress['percent'] }}%</span> {{ __('urađeno') }}</p>
            <p class="text-orange-300" data-import-remaining><span class="font-semibold" x-text="p.remaining_percent + '%'">{{ $progress['remaining_percent'] }}%</span> {{ __('preostalo') }} · <span x-text="fmt(p.pending)">{{ $progress['pending'] }}</span> {{ __('koraka') }}</p>
            <p class="text-muted" x-show="p.pending > 0">{{ __('Procena do kraja: oko') }} <span x-text="eta(p.eta_minutes)"></span></p>
            <p class="text-muted">{{ __('Urađeno koraka:') }} <span x-text="fmt(p.processed)"></span> / <span x-text="fmt(p.total)"></span></p>
        </div>
        <p class="mt-2 text-xs text-muted">{{ __('Uvoz radi u pozadini i kada napustite ovu stranicu ili se odjavite. Ukupan broj koraka raste dok uvoz pronalazi nove izvođače i albume, pa procenat ponekad kratko padne. Kada se završi, dobijate obaveštenje u odeljku Obaveštenja.') }}</p>
        <p class="mt-2 text-sm text-green-300" x-show="! p.active && p.summary" x-cloak data-import-summary>{{ __('Poslednji završeni uvoz:') }} <span x-text="p.summary"></span></p>
    </div>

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
                <div><p class="stat-label">{{ __('Omoti albuma') }}</p><p class="text-2xl text-cream" data-imported-covers>{{ number_format($imp['covers'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Fotografije izvođača') }}</p><p class="text-2xl text-cream" data-imported-photos>{{ number_format($imp['photos'], 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Pesme na izdanjima (i kompilacijama)') }}</p><p class="text-2xl text-cream">{{ number_format($imp['links'] ?? 0, 0, ',', '.') }}</p></div>
                <div><p class="stat-label">{{ __('Zanimljivosti') }}</p><p class="text-2xl text-cream"><a href="{{ route('admin.encyclopedia-facts.index') }}" class="hover:text-accent">{{ number_format($imp['facts'] ?? 0, 0, ',', '.') }}</a></p></div>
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
                    <li>{{ __('MusicBrainz dozvoljava jedan zahtev u sekundi, pa uvoz radi postepeno, u pozadini, dok se red ne isprazni.') }}</li>
                </ul>
            </div>
            <div class="a-card p-5" data-images-card>
                <h2 class="font-display text-xl text-cream">{{ __('Slike izvođača i albuma') }}</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted">
                    <li>{{ __('Omoti albuma: Cover Art Archive (arhiva omota povezana sa MusicBrainz-om), tačno za taj album. Prava na omot zadržava izdavač – omot se prikazuje samo uz album, sa izvorom.') }}</li>
                    <li>{{ __('Fotografije izvođača: fotografija koju Wikidata navodi za tog izvođača, sa Wikimedia Commons-a, samo pod slobodnom licencom (CC0, javno dobro, CC BY, CC BY-SA). Autor i licenca se ispisuju ispod fotografije.') }}</li>
                    <li>{{ __('Nikada AI-generisane slike. Gde slike nema, ostaje neutralni znak.') }}</li>
                </ul>
                <form method="POST" action="{{ route('admin.encyclopedia-import.images') }}" class="mt-3">@csrf<button class="a-btn a-btn-primary a-btn-sm" data-images-start>{{ __('Preuzmi slike za uvezene izvođače i albume') }}</button></form>
            </div>
            <div class="a-card p-5" data-upgrade-card>
                <h2 class="font-display text-xl text-cream">{{ __('Ažuriraj uvezenu arhivu') }}</h2>
                <p class="mt-2 text-sm text-muted">{{ __('Za sve što je već uvezeno: redosled pesama na albumima, vrsta izdanja, kompilacije i singlovi na kojima se pesme nalaze, i zanimljivosti. Posle ažuriranja na 2.7.5 ovo se pokreće samo, jednom.') }}</p>
                <form method="POST" action="{{ route('admin.encyclopedia-import.upgrade') }}" class="mt-3">@csrf<button class="a-btn a-btn-ghost a-btn-sm" data-upgrade-start>{{ __('Ažuriraj uvezenu arhivu') }}</button></form>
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


    @if ($review->isNotEmpty())
        <div class="a-card mb-6 p-5" data-images-review>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-2xl text-cream">{{ __('Slike koje čekaju odobrenje') }} <span class="text-base text-muted">({{ number_format($reviewCount, 0, ',', '.') }})</span></h2>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.encyclopedia-import.images.approve-all') }}">@csrf<button class="a-btn a-btn-primary a-btn-sm" data-images-approve-all>{{ __('Odobri sve na ovoj strani') }}</button>
                        @foreach ($review as $it)<input type="hidden" name="ids[]" value="{{ $it->id }}">@endforeach</form>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($review as $it)
                    @php $m = $reviewMedia[$it->result['media_id'] ?? 0] ?? null; @endphp
                    <div class="rounded-xl border border-line p-2" data-review-item="{{ $it->id }}">
                        <div class="aspect-square overflow-hidden rounded-lg bg-surface-2">@if ($m)<img src="{{ $m->url(isset($m->variants['small']) ? 'small' : null) }}" alt="" class="h-full w-full object-cover" loading="lazy">@endif</div>
                        <p class="mt-2 truncate text-sm font-semibold text-cream" title="{{ $it->label }}">{{ $it->label }}</p>
                        <p class="text-xs text-muted">{{ __(\App\Models\EncyclopediaImportItem::TYPES[$it->type]) }}</p>
                        @if ($m)<p class="truncate text-xs text-muted" title="{{ $m->credit }}">{{ $m->credit }}@if ($m->source_url) · <a href="{{ $m->source_url }}" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('izvor') }}</a>@endif</p>@endif
                        <div class="mt-2 flex gap-1">
                            <form method="POST" action="{{ route('admin.encyclopedia-import.images.approve', $it) }}">@csrf<button class="a-btn a-btn-primary a-btn-sm" data-review-approve>{{ __('Odobri') }}</button></form>
                            <form method="POST" action="{{ route('admin.encyclopedia-import.images.reject', $it) }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm" data-review-reject>{{ __('Odbij') }}</button></form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.encyclopedia-import.settings') }}" class="a-card mb-6 p-5">@csrf @method('PUT')
        <h2 class="font-display text-2xl text-cream">{{ __('Podešavanja uvoza') }}</h2>
        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="enabled" value="1" @checked($cfg['enabled'])> {{ __('Automatski uvoz po rasporedu (i novi izvođači koje dodate kasnije)') }}</label>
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
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="appearances" value="1" @checked($cfg['appearances'])> {{ __('Kompilacije, singlovi i druga izdanja na kojima se pesme nalaze') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="facts" value="1" @checked($cfg['facts'])> {{ __('Zanimljivosti o pesmama i albumima (MusicBrainz, Wikidata)') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="images_covers" value="1" @checked($cfg['images_covers'])> {{ __('Omoti albuma (Cover Art Archive)') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="images_artists" value="1" @checked($cfg['images_artists'])> {{ __('Fotografije izvođača (Wikidata / Wikimedia Commons)') }}</label>
        </div>
        <p class="a-label mt-4">{{ __('Preuzete slike') }}</p>
        <div class="mt-1 flex flex-wrap gap-4" data-images-mode>
            @foreach (\App\Services\Encyclopedia\MusicBrainzImporter::IMAGE_MODES as $k => $l)
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="images_mode" value="{{ $k }}" @checked($cfg['images_mode'] === $k)> {{ __($l) }}</label>
            @endforeach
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
                    <tr><td colspan="5" class="text-center text-muted">{{ __('Red je prazan. Kliknite „Pokreni sada“.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>
</x-admin.layout>

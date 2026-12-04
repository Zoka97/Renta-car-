<x-admin.layout :title="__('Automatizacija 24/7')" :subtitle="__('Rotacija po kategorijama, satni šabloni, nedeljni raspored i generisanje plejlista iz vaše muzičke arhive.')">
    @php $stepsDone = [$categories->isNotEmpty(), $clocks > 0, $scheduledHours > 0, $generated->isNotEmpty()]; @endphp
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['1. Kategorije rotacije', $categories->count().' kategorija', 'admin.rotation-categories.index'], [__('2. Satni šabloni'), $clocks.__(' šablona'), 'admin.rotation-clocks.index'], ['3. Nedeljni raspored', $scheduledHours.' / 168 sati', 'admin.automation.schedule'], ['4. Generisani rasporedi', $generated->count().' aktuelnih', 'admin.automation.playlists']] as $i => [$l, $v, $r])
            <a href="{{ route($r) }}" class="stat hover:border-accent"><p class="stat-label">{{ __((string) ($l)) }}</p><p class="stat-value mt-1 text-xl">{{ $v }}</p><p class="mt-1 text-xs {{ $stepsDone[$i] ? 'text-green-400' : 'text-muted' }}">{{ $stepsDone[$i] ? __('✓ podešeno') : __('nije podešeno') }}</p></a>
        @endforeach
    </div>

    <div class="mt-4 grid min-w-0 gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad min-w-0 lg:col-span-2">
            <h3 class="stat-label">{{ __('Generiši raspored') }}</h3>
            @if ($scheduledHours === 0)
                <p class="mt-3 text-sm text-muted">{{ __('Generisanje je moguće kada nedeljni raspored ima bar jedan sat sa šablonom.') }}</p>
            @else
                <form method="POST" action="{{ route('admin.automation.generate') }}" class="mt-3 grid gap-3 sm:grid-cols-4 sm:items-end" x-data="{ replace: false }" @submit="if (replace && !confirm('Postojeći generisani raspored u ovom periodu biće obrisan i zamenjen. Nastaviti?')) $event.preventDefault()">
                    @csrf
                    <div><label class="a-label" for="g_date">{{ __('Datum') }}</label><input id="g_date" type="date" name="date" value="{{ old('date', now()->addDay()->toDateString()) }}" class="a-input" required></div>
                    <div><label class="a-label" for="g_hour">{{ __('Od sata') }}</label><select id="g_hour" name="hour" class="a-input">@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}" @selected((int) old('hour', 0) === $h)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select></div>
                    <div><label class="a-label" for="g_hours">{{ __('Broj sati') }}</label><select id="g_hours" name="hours" class="a-input">@foreach ([1, 3, 6, 12, 24, 48, 72, 168] as $n)<option value="{{ $n }}" @selected((int) old('hours', 24) === $n)>{{ $n }}</option>@endforeach</select></div>
                    <button class="a-btn a-btn-primary">{{ __('Generiši') }}</button>
                    <label class="flex items-center gap-2 text-sm sm:col-span-4"><input type="checkbox" name="replace" value="1" x-model="replace" class="h-4 w-4 accent-[var(--a-accent)]"> {{ __('Zameni postojeći generisani raspored u tom periodu') }}</label>
                </form>
                <p class="mt-2 text-xs text-muted">{{ __('Automatsko generisanje za sledeći dan (22:40):') }} <strong>{{ $auto ? __('uključeno') : __('isključeno') }}</strong> {{ __('– Podešavanja › Radio automation i analitika.') }}</p>
            @endif
            <h3 class="stat-label mt-6">{{ __('Pravila ponavljanja') }}</h3>
            <p class="mt-2 text-sm">{{ __('Ista pesma najranije posle') }} <strong>{{ $separation['track'] }} {{ __('min') }}</strong>{{ __(', isti izvođač posle') }} <strong>{{ $separation['artist'] }} {{ __('min') }}</strong>{{ __(', isti album posle') }} <strong>{{ $separation['album'] }} {{ __('min') }}</strong>.
                <a class="text-accent" href="{{ route('admin.automation.report') }}">{{ __('Izveštaj o poštovanju pravila →') }}</a></p>
            <p class="mt-1 text-xs text-muted">{{ __('Ako u kategoriji nema pesme koja ispunjava pravila, pozicija ostaje prazna i prijavljuje se u izveštaju – pravila se ne ublažavaju automatski.') }}</p>
        </section>

        <section class="a-card a-card-pad min-w-0">
            <h3 class="stat-label">{{ __('Šta sledi (za automation softver)') }}</h3>
            @if ($upcoming['source'] === 'schedule')
                <ul class="mt-3 space-y-1.5 text-sm">@foreach ($upcoming['items'] as $u)<li class="flex gap-2"><span class="w-12 shrink-0 text-muted">{{ \Illuminate\Support\Carbon::parse($u['scheduled_at'])->format('H:i') }}</span><span class="min-w-0 truncate">{{ $u['artist'] ?? '' }} – {{ $u['title'] ?? '' }}</span></li>@endforeach</ul>
            @elseif ($upcoming['source'] === 'fallback')
                <p class="mt-3 text-sm text-gold">{{ __('Nema generisanog rasporeda – koristi se rezervna plejlista „:playlist“.', ['playlist' => $upcoming['playlist']]) }}</p>
            @else
                <p class="mt-3 text-sm text-muted">{{ __('Nema generisanog rasporeda ni rezervne plejliste.') }}</p>
            @endif
            <p class="mt-3 text-xs text-muted">{{ __('Izvor „sledeće pesme“ u Streaming podešavanjima:') }} <strong>{{ __(\App\Models\StreamSetting::NEXT_SOURCES[$stream->next_track_source] ?? $stream->next_track_source) }}</strong>.
                @if ($stream->next_track_source !== 'schedule') {{ __('Da bi sajt prikazivao sledeću pesmu iz generisanog rasporeda, izaberite „Generisani raspored“ u') }} <a class="text-accent" href="{{ route('admin.stream.edit') }}">{{ __('Streaming podešavanjima') }}</a>. @endif
                {{ __('Softver za emitovanje može čitati raspored preko') }} <code>GET /api/v1/automation/schedule</code>.</p>
            <h3 class="stat-label mt-5">{{ __('Rezervne plejliste') }}</h3>
            @forelse ($fallback as $f)
                <p class="mt-2 text-sm"><a class="text-accent" href="{{ route('admin.playlists.edit', $f) }}">{{ $f->name }}</a> <span class="text-muted">({{ $f->items_count }} {{ __('pesama)') }}</span></p>
            @empty
                <p class="mt-2 text-sm text-muted">{{ __('Nijedna. Označite plejlistu kao rezervnu u') }} <a class="text-accent" href="{{ route('admin.playlists.index') }}">{{ __('Plejlistama') }}</a>.</p>
            @endforelse
        </section>
    </div>

    <section class="a-card a-card-pad mt-4">
        <h3 class="stat-label">{{ __('Kategorije rotacije') }}</h3>
        @if ($categories->isEmpty())
            <p class="mt-3 text-sm text-muted">{{ __('Nema kategorija.') }} <a class="text-accent" href="{{ route('admin.rotation-categories.create') }}">{{ __('Napravite prvu') }}</a> {{ __('(npr. „Rok 80-ih“: godine 1980–1989, žanr Rok).') }}</p>
        @else
            <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($categories as $row)
                    <a href="{{ route('admin.rotation-categories.edit', $row['c']) }}" class="flex items-center gap-3 rounded-lg border border-line px-3 py-2 text-sm hover:border-accent">
                        <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $row['c']->color }}"></span>
                        <span class="min-w-0 flex-1 truncate">{{ $row['c']->name }} <span class="text-xs text-muted">{{ $row['c']->describe() }}</span></span>
                        <span class="{{ $row['eligible'] ? '' : 'text-gold' }}">{{ $row['eligible'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-admin.layout>

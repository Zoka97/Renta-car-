<x-admin.layout title="Muzička enciklopedija" subtitle="ExYu muzička enciklopedija i retro funkcije – sve iz podataka koje unose urednici.">
    @if (! $enc && ! $retro)
        <div class="a-card a-card-pad text-sm text-muted">Moduli „ExYu Music Encyclopedia“ i „Retro Music Features“ su isključeni ili nemate dozvolu za njih. @if (auth()->user()->hasPermission('modules.manage'))<a href="{{ route('admin.modules.index') }}" class="text-accent">Moduli →</a>@endif</div>
    @endif

    @if ($enc)
        <h2 class="stat-label mb-3">Enciklopedija</h2>
        <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-7">
            @foreach ([['labels', 'Izdavačke kuće', 'admin.labels.index'], ['festivals', 'Festivali', 'admin.festivals.index'], ['editions', 'Izdanja festivala', 'admin.festival-editions.index'], ['performances', 'Nastupi', 'admin.festival-performances.index'], ['members', 'Članstva u bendovima', 'admin.artist-members.index'], ['events', 'Istorijski događaji', 'admin.historical-events.index'], ['places', 'Mesta', 'admin.places.index']] as [$k, $l, $r])
                <a href="{{ route($r) }}" class="stat hover:border-accent"><p class="stat-label">{{ $l }}</p><p class="stat-value mt-1">{{ number_format($counts[$k], 0, ',', '.') }}</p></a>
            @endforeach
        </div>
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="a-card a-card-pad">
                <h3 class="stat-label">Šta nedostaje</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($gaps as $g)
                        <li><a href="{{ $g[2] }}" class="flex justify-between gap-3 hover:text-accent"><span>{{ $g[0] }}</span><span class="{{ ($g[1] && empty($g[3])) ? 'text-gold' : 'text-muted' }}">{{ $g[1] }}</span></a></li>
                    @endforeach
                </ul>
            </section>
            <section class="a-card a-card-pad text-sm">
                <h3 class="stat-label">Javne stranice</h3>
                <ul class="mt-3 space-y-2">
                    <li><a class="text-accent" target="_blank" href="{{ lroute('encyclopedia') }}">Enciklopedija ↗</a> – izdavačke kuće, festivali, događaji</li>
                    <li><a class="text-accent" target="_blank" href="{{ lroute('timeline') }}">Vremenska linija ↗</a> – događaji, albumi i festivali po godinama</li>
                    <li><a class="text-accent" target="_blank" href="{{ lroute('map') }}">Muzička mapa ↗</a> – mesta sa koordinatama</li>
                </ul>
                <p class="mt-3 text-xs text-muted">Svaki istorijski događaj mora imati izvor. Enciklopedija ne generiše niti procenjuje podatke; prazne sekcije se na sajtu ne prikazuju.</p>
            </section>
        </div>
    @endif

    @if ($retro)
        <h2 class="stat-label mb-3 mt-8">Retro funkcije</h2>
        <div class="grid gap-4 lg:grid-cols-3">
            <section class="a-card a-card-pad lg:col-span-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="stat-label flex-1">Pesma dana – {{ today()->format('d.m.Y') }}</h3>
                    <a href="{{ route('admin.songs-of-day.create') }}" class="a-btn a-btn-ghost a-btn-sm">+ Izaberi pesmu</a>
                    @unless ($today)
                        <form method="POST" action="{{ route('admin.songs-of-day.auto') }}" data-confirm="Izabrati nasumičnu pesmu sa potvrđenim pravom emitovanja za danas?">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Automatski iz biblioteke</button></form>
                    @endunless
                </div>
                @if ($today)
                    <p class="mt-3 text-lg font-semibold">{{ $today->track?->title }} <span class="text-muted">– {{ $today->track?->artist?->name }}</span></p>
                    <p class="text-xs text-muted">{{ $today->is_auto ? 'Automatski izbor iz biblioteke' : 'Izabrao urednik' }} · <a href="{{ route('admin.songs-of-day.edit', $today) }}" class="text-accent">izmeni</a></p>
                @else
                    <p class="mt-3 text-sm text-muted">Za danas nije izabrana pesma – sekcija „Pesma dana“ se na sajtu ne prikazuje dok se ne izabere. Automatski izbor: <strong>{{ $auto ? 'uključen (00:05)' : 'isključen' }}</strong> (Podešavanja › Enciklopedija i retro).</p>
                @endif
                @if ($upcoming->isNotEmpty())
                    <h4 class="stat-label mt-4">Zakazano</h4>
                    <ul class="mt-2 space-y-1 text-sm">@foreach ($upcoming as $s)<li><span class="text-muted">{{ $s->day->format('d.m.') }}</span> {{ $s->track?->title }} – {{ $s->track?->artist?->name }}</li>@endforeach</ul>
                @endif
            </section>
            <section class="a-card a-card-pad text-sm">
                <h3 class="stat-label">Sadržaj</h3>
                <ul class="mt-3 space-y-2">
                    <li><a href="{{ route('admin.songs-of-day.index') }}" class="flex justify-between hover:text-accent"><span>Pesme dana (ukupno)</span><span>{{ $retroCounts['songs'] }}</span></a></li>
                    <li><a href="{{ route('admin.archive-items.index') }}" class="flex justify-between hover:text-accent"><span>Retro arhiva (omoti, plakati…)</span><span>{{ $retroCounts['archive'] }}</span></a></li>
                    <li><a href="{{ route('admin.quizzes.index') }}" class="flex justify-between hover:text-accent"><span>Kvizovi (objavljeni sa pitanjima)</span><span>{{ $retroCounts['quizzes'] }} ({{ $retroCounts['published_quizzes'] }})</span></a></li>
                    <li class="flex justify-between"><span>Odigranih kvizova</span><span>{{ $retroCounts['attempts'] }}</span></li>
                </ul>
                <p class="mt-3 text-xs text-muted">„Na današnji dan“, vremenska linija i stranice decenija sastavljaju se automatski iz enciklopedije, muzičke arhive i istorije emitovanja.</p>
            </section>
        </div>
    @endif
</x-admin.layout>

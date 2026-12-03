<x-admin.layout title="Nadzor sistema" subtitle="Stvarne provere rada sistema – svakih 5 minuta preko crona. Provera koja nije podešena prikazuje se kao „Not Connected“, nikad kao „U redu“.">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.monitoring.run') }}">@csrf<button class="a-btn a-btn-primary">Proveri sada</button></form>
    </x-slot:actions>
    @if (is_staging())
        <div class="a-card mb-4 border-yellow-500/50 p-4 text-sm">Ovo je <strong>staging</strong> okruženje: AI, offsite backup, zahtevi slušalaca i indeksiranje su isključeni, a emailovi se samo upisuju u log.</div>
    @endif
    @php
        $cron = $live['cron'];
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><p class="a-label">Poslednja provera</p><p class="stat-value text-lg">{{ $lastRun ? \Illuminate\Support\Carbon::parse($lastRun)->format('d.m.Y H:i') : '—' }}</p><p class="text-xs text-muted">{{ $lastRun ? \Illuminate\Support\Carbon::parse($lastRun)->diffForHumans() : 'Još nije rađena – kliknite „Proveri sada“.' }}</p></div>
        <div class="stat"><p class="a-label">Cron (uživo)</p><p class="mt-1"><span class="badge {{ ['ok' => 'badge-green', 'warning' => 'badge-orange', 'fail' => 'badge-red'][$cron['status']] ?? 'badge-gray' }}">{{ \App\Models\MonitorCheck::STATUSES[$cron['status']] }}</span></p><p class="mt-1 text-xs text-muted">{{ $cron['message'] }}</p></div>
        <div class="stat"><p class="a-label">Problemi</p><p class="stat-value {{ collect($latest)->where('status', 'fail')->count() ? 'text-red-400' : 'text-emerald-400' }}">{{ collect($latest)->where('status', 'fail')->count() }}</p><p class="text-xs text-muted">upozorenja: {{ collect($latest)->where('status', 'warning')->count() }}</p></div>
        <div class="stat"><p class="a-label">Spoljni uptime monitor</p><p class="text-sm">Adresa za UptimeRobot i slične servise:</p><code class="mt-1 block break-all text-xs">{{ url('/up') }}</code></div>
    </div>
    <div class="a-card mt-5 overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>Provera</th><th>Status</th><th>Poruka</th><th>Poslednjih 24 h</th><th>Vreme</th></tr></thead>
            <tbody>
            @foreach ($checks as $key => $label)
                @php
                    $c = $latest[$key] ?? null;
                    $h = ($history[$key] ?? collect())->take(-48);
                @endphp
                <tr>
                    <td class="font-medium">{{ $label }}</td>
                    <td>@if ($c)<span class="badge {{ $c->badgeClass() }}">{{ \App\Models\MonitorCheck::STATUSES[$c->status] ?? $c->status }}</span>@else<span class="badge badge-gray">Nije provereno</span>@endif</td>
                    <td class="max-w-lg text-sm">{{ $c?->message ?? '—' }}</td>
                    <td><div class="flex h-5 items-end gap-px" title="Svaka crtica je jedna provera">@forelse ($h as $p)<span class="inline-block h-full w-1 rounded-sm {{ ['ok' => 'bg-emerald-500', 'warning' => 'bg-orange-400', 'fail' => 'bg-red-500'][$p->status] ?? 'bg-gray-500' }}" title="{{ $p->checked_at->format('d.m. H:i') }}"></span>@empty<span class="text-xs text-muted">nema podataka</span>@endforelse</div></td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $c?->checked_at?->format('d.m. H:i') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <h2 class="mt-6 mb-2 font-semibold">Problemi u poslednjih 7 dana</h2>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>Vreme</th><th>Provera</th><th>Status</th><th>Poruka</th></tr></thead>
            <tbody>
            @forelse ($incidents as $i)
                <tr><td class="whitespace-nowrap text-xs">{{ $i->checked_at->format('d.m.Y H:i') }}</td><td>{{ $checks[$i->check] ?? $i->check }}</td><td><span class="badge {{ $i->badgeClass() }}">{{ \App\Models\MonitorCheck::STATUSES[$i->status] }}</span></td><td class="text-sm">{{ $i->message }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-muted">Nema zabeleženih problema.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-4 text-xs text-muted">Kada provera pređe u „Greška“ (i kada se oporavi) šalje se obaveštenje „Monitoring“ – podešava se u Obaveštenjima. Istorija se čuva 30 dana.</p>
</x-admin.layout>

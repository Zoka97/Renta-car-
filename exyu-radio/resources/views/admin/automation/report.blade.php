<x-admin.layout title="Izveštaj ponavljanja" subtitle="Provera pravila ponavljanja na stvarnoj istoriji emitovanja (šta je zaista emitovano).">
    <x-slot:actions>@foreach ([1, 7, 30] as $d)<a href="{{ route('admin.automation.report', ['days' => $d]) }}" class="a-btn {{ $days === $d ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ $d }} {{ $d === 1 ? 'dan' : 'dana' }}</a>@endforeach</x-slot:actions>
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="stat"><p class="stat-label">Emitovanja u periodu</p><p class="stat-value mt-1">{{ $v['plays'] }}</p></div>
        <div class="stat"><p class="stat-label">Ista pesma pre {{ $separation['track'] }} min</p><p class="stat-value mt-1 {{ $v['track'] ? 'text-gold' : '' }}">{{ count($v['track']) }}</p></div>
        <div class="stat"><p class="stat-label">Isti izvođač pre {{ $separation['artist'] }} min</p><p class="stat-value mt-1 {{ $v['artist'] ? 'text-gold' : '' }}">{{ count($v['artist']) }}</p></div>
    </div>
    @if (! $v['plays'])
        <div class="a-card a-card-pad mt-4 text-sm text-muted">U ovom periodu nema zabeleženih emitovanja. Istorija se puni iz metapodataka streaminga ili automation API-ja.</div>
    @else
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            @foreach (['track' => 'Pesme ponovljene prerano', 'artist' => 'Izvođači ponovljeni prerano'] as $k => $l)
                <section class="a-card a-card-pad min-w-0">
                    <h3 class="stat-label">{{ $l }}</h3>
                    @if (! $v[$k])<p class="mt-3 text-sm text-green-400">Bez prekršaja.</p>@else
                        <ul class="mt-3 max-h-96 space-y-1 overflow-y-auto text-sm">@foreach (array_slice($v[$k], 0, 200) as $x)<li class="flex gap-2"><span class="w-24 shrink-0 text-muted">{{ $x['at']->format('d.m. H:i') }}</span><span class="min-w-0 flex-1 truncate">{{ $x['label'] }}</span><span class="text-gold">posle {{ $x['gap'] }} min</span></li>@endforeach</ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
    <p class="mt-4 text-xs text-muted">Razmaci se podešavaju u Podešavanjima › Radio automation i analitika. Izveštaj ne razlikuje muzičke želje i ručno puštene pesme od generisanog rasporeda.</p>
</x-admin.layout>

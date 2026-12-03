<x-admin.layout :title="__('Muzička biblioteka')">
    <x-slot:actions>
        <a href="{{ route('admin.tracks.index', ['import' => 1]) }}" class="a-btn a-btn-ghost">{{ __('Uvoz CSV') }}</a>
        <a href="{{ route('admin.tracks.create') }}" class="a-btn a-btn-primary">{{ __('+ Nova pesma') }}</a>
    </x-slot:actions>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['tracks', __('Pesme'), 'admin.tracks.index'], ['artists', __('Izvođači i bendovi'), 'admin.artists.index'], ['albums', __('Albumi'), 'admin.albums.index'], ['genres', __('Žanrovi'), 'admin.genres.index']] as [$k, $l, $r])
            <a href="{{ route($r) }}" class="stat hover:border-accent"><p class="stat-label">{{ __((string) ($l)) }}</p><p class="stat-value mt-1">{{ number_format($counts[$k], 0, ',', '.') }}</p></a>
        @endforeach
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Prava za emitovanje') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach (\App\Models\Track::RIGHTS as $k => $l)
                    <li><a href="{{ route('admin.tracks.index', ['rights' => $k]) }}" class="flex justify-between hover:text-accent"><span>{{ __((string) ($l)) }}</span><span class="badge {{ $k === 'cleared' ? 'badge-green' : ($k === 'restricted' ? 'badge-red' : 'badge-gold') }}">{{ $rights[$k] ?? 0 }}</span></a></li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-muted">{{ __('Pesme bez potvrđenih prava se ne šalju u red muzičkih želja.') }}</p>
        </section>
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Kvalitet podataka') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">@foreach ($quality as [$l, $c])<li class="flex justify-between"><span>{{ __((string) ($l)) }}</span><span class="{{ $c ? 'text-gold' : 'text-muted' }}">{{ $c }}</span></li>@endforeach</ul>
        </section>
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Po decenijama (godina izdanja)') }}</h2>
            @php $max = max(1, $decades->max() ?? 1); @endphp
            <div class="mt-3 space-y-2">
                @forelse ($decades as $dec => $c)
                    <div class="flex items-center gap-2 text-xs"><span class="w-12 text-muted">{{ $dec }}{{ __('-e') }}</span><span class="h-2 flex-1 overflow-hidden rounded bg-sunken"><span class="block h-full rounded bg-accent" style="width: {{ round($c / $max * 100) }}%"></span></span><span class="w-10 text-right">{{ $c }}</span></div>
                @empty
                    <p class="text-sm text-muted">{{ __('Nijedna pesma nema unetu godinu izdanja.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Najviše emitovano') }}</h2>
            <ol class="mt-3 space-y-1.5 text-sm">
                @forelse ($mostPlayed as $i => $t)<li class="flex gap-2"><span class="w-5 text-muted">{{ $i + 1 }}.</span><a href="{{ route('admin.tracks.edit', $t) }}" class="flex-1 truncate hover:text-accent">{{ __((string) ($t->label())) }}</a><span class="text-muted">{{ $t->play_count }}×</span></li>
                @empty<li class="text-muted">{{ __('Još nema emitovanja povezanih sa pesmama iz biblioteke.') }}</li>@endforelse
            </ol>
        </section>
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Poslednje dodate pesme') }}</h2>
            <ul class="mt-3 space-y-1.5 text-sm">
                @forelse ($recent as $t)<li><a href="{{ route('admin.tracks.edit', $t) }}" class="block truncate hover:text-accent">{{ __((string) ($t->label())) }}</a></li>
                @empty<li class="text-muted">{{ __('Biblioteka je prazna. Dodajte pesme ručno ili uvezite CSV.') }}</li>@endforelse
            </ul>
        </section>
    </div>
</x-admin.layout>

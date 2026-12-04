@php $r = $playlist->report ?? []; @endphp
<x-admin.layout :title="$playlist->name" :subtitle="__('Generisani raspored – pesme sa planiranim vremenom emitovanja.')">
    <x-slot:actions>
        <a href="{{ route('admin.automation.playlists') }}" class="a-btn a-btn-ghost">{{ __('← Svi rasporedi') }}</a>
        <a href="{{ route('admin.automation.playlists.export', $playlist) }}" class="a-btn a-btn-ghost">{{ __('Preuzmi CSV') }}</a>
        <form method="POST" action="{{ route('admin.automation.playlists.destroy', $playlist) }}" data-confirm="{{ __('Obrisati ovaj generisani raspored? Ova radnja se ne može poništiti.') }}">@csrf @method('DELETE')<button class="a-btn a-btn-danger">{{ __('Obriši') }}</button></form>
    </x-slot:actions>
    <div class="grid gap-3 sm:grid-cols-5">
        <div class="stat"><p class="stat-label">{{ __('Sati') }}</p><p class="stat-value mt-1">{{ $r['hours'] ?? 0 }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Pesama') }}</p><p class="stat-value mt-1">{{ $r['tracks'] ?? 0 }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Procenjeno trajanje') }}</p><p class="stat-value mt-1">{{ $r['estimated'] ?? 0 }}</p><p class="text-xs text-muted">{{ __('pesme bez upisanog trajanja (:defaultduration s)', ['defaultduration' => \App\Services\Automation\PlaylistGenerator::defaultDuration()]) }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Džinglovi / ID') }}</p><p class="stat-value mt-1">{{ $r['jingles'] ?? 0 }}</p>@if (! empty($r['missing_jingles']))<p class="text-xs text-gold">{{ __('Nema aktivnog džingla za :n pozicija – dodajte ih u Džinglovi i ID.', ['n' => array_sum($r['missing_jingles'])]) }}</p>@endif</div>
        <div class="stat"><p class="stat-label">{{ __('Prazne pozicije') }}</p><p class="stat-value mt-1 {{ ! empty($r['empty_slots']) ? 'text-gold' : '' }}">{{ count($r['empty_slots'] ?? []) }}</p></div>
    </div>
    @if (! empty($r['no_clock']) || ! empty($r['empty_slots']))
        <section class="a-card a-card-pad mt-4 text-sm">
            <h3 class="stat-label">{{ __('Izveštaj – raspored nije potpun') }}</h3>
            @if (! empty($r['no_clock']))<p class="mt-2"><strong>{{ __('Sati bez šablona (:r):', ['r' => count($r['no_clock'])]) }}</strong> {{ implode(', ', array_slice($r['no_clock'], 0, 30)) }}{{ count($r['no_clock']) > 30 ? ' …' : '' }} – <a class="text-accent" href="{{ route('admin.automation.schedule') }}">{{ __('dopunite nedeljni raspored') }}</a>.</p>@endif
            @if (! empty($r['empty_slots']))
                <p class="mt-2"><strong>{{ __('Pozicije bez pesme koja ispunjava pravila:') }}</strong></p>
                <ul class="mt-1 max-h-48 overflow-y-auto text-xs text-muted">@foreach ($r['empty_slots'] as $e)<li>{{ $e['at'] }} – {{ $e['category'] }}</li>@endforeach</ul>
                <p class="mt-2 text-xs text-muted">{{ __('Rešenje: dodajte pesme u kategoriju (pravo emitovanja, godina, žanr), proširite kategoriju ili smanjite razmak ponavljanja u Podešavanjima.') }}</p>
            @endif
        </section>
    @endif
    <div class="mt-4 space-y-4">
        @forelse ($items as $hour => $rows)
            @php $hc = \Illuminate\Support\Carbon::parse($hour); @endphp
            <section class="a-card">
                <h3 class="border-b border-line px-4 py-2 text-sm font-semibold">{{ ['', __('Pon'), __('Uto'), __('Sre'), __('Čet'), __('Pet'), __('Sub'), __('Ned')][$hc->isoWeekday()] }} {{ $hc->format('d.m. H:00') }}</h3>
                <table class="a-table w-full text-sm"><tbody>
                    @foreach ($rows as $i)
                        <tr><td class="w-16 text-muted">{{ $i->scheduled_at?->format('H:i') }}</td><td>@if ($i->jingle)<span class="badge badge-brown mr-1">{{ __(\App\Models\Jingle::TYPES[$i->jingle->type] ?? $i->jingle->type) }}</span>{{ $i->jingle->name }}@else{{ $i->track?->artist?->name }} – {{ $i->track?->title }}@endif</td>
                            <td class="hidden sm:table-cell">@if ($i->category)<span class="badge" style="border-color: {{ $i->category->color }}">{{ $i->category->name }}</span>@endif</td>
                            <td class="w-20 text-right text-muted">@if ($i->jingle){{ $i->jingle->duration_seconds ? gmdate('i:s', $i->jingle->duration_seconds) : '~0:10' }}@else{{ $i->track?->duration_seconds ? gmdate('i:s', $i->track->duration_seconds) : '~'.gmdate('i:s', \App\Services\Automation\PlaylistGenerator::defaultDuration()) }}@endif</td></tr>
                    @endforeach
                </tbody></table>
            </section>
        @empty
            <div class="a-card a-card-pad text-sm text-muted">{{ __('Raspored nema nijednu pesmu.') }}</div>
        @endforelse
    </div>
</x-admin.layout>

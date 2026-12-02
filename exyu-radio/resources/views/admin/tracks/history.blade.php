<x-admin.layout title="Istorija emitovanja">
    <p class="mb-4 text-sm text-muted">Beleži se automatski iz metapodataka streama (ili automation API-ja). Pesme koje nisu prepoznate u arhivi možete dodati – sledeći put će biti povezane (omot, godina, album).</p>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Izvođač ili pesma…" class="a-input max-w-xs">
            <input type="date" name="date" value="{{ request('date') }}" class="a-input max-w-44">
            <label class="flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="unmatched" value="1" @checked(request('unmatched'))> Samo neprepoznate</label>
            <button class="a-btn a-btn-ghost a-btn-sm">Prikaži</button>
        </form>
        <table class="a-table">
            <thead><tr><th>Vreme</th><th>Naslov iz streama</th><th>U arhivi</th><th>Izvor</th><th>Slušalaca</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $r->played_at->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $r->raw_title }}</td>
                    <td>@if ($r->track)<a class="text-accent" href="{{ route('admin.tracks.edit', $r->track) }}">{{ $r->track->label() }}</a>@else<span class="badge badge-gray">nije prepoznata</span>@endif</td>
                    <td class="text-xs text-muted">{{ $r->source }}</td>
                    <td class="text-xs">{{ $r->listeners ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">Još nema zabeleženog emitovanja. Istorija se puni kada je stream povezan (Radio → Streaming).</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $rows->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

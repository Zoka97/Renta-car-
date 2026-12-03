<x-admin.layout :title="__('Istorija emitovanja')">
    <p class="mb-4 text-sm text-muted">{{ __('Beleži se automatski iz metapodataka streama (ili automation API-ja). Pesme koje nisu prepoznate u arhivi možete dodati – sledeći put će biti povezane (omot, godina, album).') }}</p>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Izvođač ili pesma…') }}" class="a-input max-w-xs">
            <input type="date" name="date" value="{{ request('date') }}" class="a-input max-w-44">
            <label class="flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="unmatched" value="1" @checked(request('unmatched'))> {{ __('Samo neprepoznate') }}</label>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Prikaži') }}</button>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Naslov iz streama') }}</th><th>{{ __('U arhivi') }}</th><th>{{ __('Izvor') }}</th><th>{{ __('Slušalaca') }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $r->played_at->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $r->raw_title }}</td>
                    <td>@if ($r->track)<a class="text-accent" href="{{ route('admin.tracks.edit', $r->track) }}">{{ $r->track->label() }}</a>@else<span class="badge badge-gray">{{ __('nije prepoznata') }}</span>@endif</td>
                    <td class="text-xs text-muted">{{ $r->source }}</td>
                    <td class="text-xs">{{ $r->listeners ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Još nema zabeleženog emitovanja. Istorija se puni kada je stream povezan (Radio → Streaming).') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $rows->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

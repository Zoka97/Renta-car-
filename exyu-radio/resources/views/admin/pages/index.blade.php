<x-admin.layout title="Stranice">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="a-btn a-btn-primary">+ Nova stranica</a></x-slot:actions>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Pretraga po naslovu…" class="a-input max-w-xs">
            <select name="status" class="a-input max-w-44" onchange="this.form.submit()"><option value="">Svi statusi</option>@foreach (config('exyu.content_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
            <button class="a-btn a-btn-ghost a-btn-sm">Traži</button>
            <a href="{{ request('trashed') ? route('admin.pages.index') : route('admin.pages.index', ['trashed' => 1]) }}" class="ml-auto text-xs {{ request('trashed') ? 'text-accent' : 'text-muted' }}">{{ request('trashed') ? '← Sve stranice' : 'Korpa ('.$trashedCount.')' }}</a>
        </form>
        <div class="overflow-x-auto"><table class="a-table">
            <thead><tr><th>Naslov</th><th>Putanja</th><th>Status</th><th>Prevod</th><th>Izmenjeno</th><th class="text-right">Akcije</th></tr></thead>
            <tbody>
            @forelse ($pages as $p)
                <tr>
                    <td><a href="{{ $p->trashed() ? '#' : route('admin.pages.edit', $p) }}" class="font-semibold hover:text-accent">{{ $p->t('title') }}</a> @if ($p->is_system)<span class="badge badge-blue">sistemska</span>@endif</td>
                    <td class="text-xs text-muted">/{{ locales()[0] }}/{{ $p->path(locales()[0]) }}</td>
                    <td>@include('admin.content.status-badge', ['item' => $p])</td>
                    <td><x-admin.tstatus-badges :model="$p" /></td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $p->updated_at->format('d.m.Y H:i') }}<br>{{ $p->author?->name }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if ($p->trashed())
                            <form method="POST" action="{{ route('admin.pages.untrash', $p->id) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Vrati</button></form>
                            <form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" onsubmit="return confirm('Trajno obrisati? Ovo se ne može poništiti.')">@csrf @method('DELETE')<input type="hidden" name="force" value="1"><button class="a-btn a-btn-danger a-btn-sm">Obriši trajno</button></form>
                        @else
                            <a href="{{ route('admin.pages.edit', $p) }}" class="a-btn a-btn-ghost a-btn-sm">Uredi</a>
                            <form method="POST" action="{{ route('admin.pages.duplicate', $p) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Kopiraj</button></form>
                            @unless ($p->is_system)<form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" onsubmit="return confirm('Premestiti stranicu u korpu?')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">U korpu</button></form>@endunless
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-muted">Nema stranica.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $pages->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

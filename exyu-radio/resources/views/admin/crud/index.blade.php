<x-admin.layout :title="$title">
    <x-slot:actions>
        @if (Route::has("admin.$route.create"))<a href="{{ route("admin.$route.create") }}" class="a-btn a-btn-primary">+ Novi unos</a>@endif
        @isset($extraActions){!! $extraActions !!}@endisset
    </x-slot:actions>
    <x-admin.saved-filters :page="request()->route()->getName()" />
    <div class="a-card">
        @if ($searchable || $filters)
            <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
                @if ($searchable)<input type="search" name="q" value="{{ request('q') }}" placeholder="Pretraga…" class="a-input max-w-xs">@endif
                @foreach ($filters as $fname => $f)
                    <select name="{{ $fname }}" class="a-input max-w-48" onchange="this.form.submit()">
                        <option value="">{{ $f['label'] }}: sve</option>
                        @foreach ($f['options'] as $k => $l)<option value="{{ $k }}" @selected((string) request($fname) === (string) $k)>{{ $l }}</option>@endforeach
                    </select>
                @endforeach
                <button class="a-btn a-btn-ghost a-btn-sm">Filtriraj</button>
                @if (request()->query())<a href="{{ url()->current() }}" class="text-xs text-muted hover:text-white">Poništi</a>@endif
                <span class="ml-auto text-xs text-muted">Ukupno: {{ $items->total() }}</span>
            </form>
        @endif
        <div class="overflow-x-auto">
            <table class="a-table">
                <thead><tr>@foreach ($columns as $k => $label)<th>{{ $label }}</th>@endforeach<th class="text-right">Akcije</th></tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            @foreach ($columns as $k => $label)<td>{!! $ctrl->renderColumn($item, $k) !!}</td>@endforeach
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route("admin.$route.edit", $item) }}" class="a-btn a-btn-ghost a-btn-sm">Uredi</a>
                                <form method="POST" action="{{ route("admin.$route.destroy", $item) }}" class="inline" onsubmit="return confirm('Da li ste sigurni da želite da obrišete ovaj unos?')">
                                    @csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">Obriši</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="py-10 text-center text-muted">Nema unosa. @if (Route::has("admin.$route.create"))<a class="text-accent" href="{{ route("admin.$route.create") }}">Dodajte prvi.</a>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $items->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

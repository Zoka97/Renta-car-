<x-admin.layout title="AI nacrti sadržaja">
    @include('admin.ai._tabs')
    <p class="mb-4 max-w-3xl text-sm text-muted">Sav sadržaj koji napiše AI istoričar ovde čeka pregled. Svaki nacrt ima listu izvora koje je agent stvarno pronašao web pretragom, proveru tvrdnji i nivo pouzdanosti. Ništa od ovoga nije objavljeno dok ga urednik ne odobri (osim kratkih zanimljivosti, ako ste to izričito dozvolili).</p>
    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <select name="status" class="a-input !w-auto">
            <option value="open" @selected($status === 'open')>Čeka pregled</option>
            @foreach (\App\Models\AiDraft::STATUSES as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
            <option value="all" @selected($status === 'all')>Svi</option>
        </select>
        <select name="type" class="a-input !w-auto"><option value="">Svi tipovi</option>@foreach (\App\Models\AiDraft::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
        <button class="a-btn a-btn-ghost">Filtriraj</button>
    </form>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>#</th><th>Naslov</th><th>Tip</th><th>Status</th><th>Pouzdanost</th><th>Izvori</th><th>Napravljeno</th></tr></thead>
            <tbody>
            @forelse ($drafts as $d)
                <tr>
                    <td class="text-xs">{{ $d->id }}</td>
                    <td><a href="{{ route('admin.ai.drafts.show', $d) }}" class="text-accent">{{ $d->title() }}</a>@if($d->topic)<br><span class="text-xs text-muted">Tema: {{ $d->topic->title }}</span>@endif</td>
                    <td class="text-xs">{{ \App\Models\AiDraft::TYPES[$d->type] ?? $d->type }}</td>
                    <td><span class="badge {{ ['published' => 'badge-green', 'approved' => 'badge-blue', 'rejected' => 'badge-gray', 'needs_sources' => 'badge-red'][$d->status] ?? 'badge-orange' }}">{{ \App\Models\AiDraft::STATUSES[$d->status] ?? $d->status }}</span></td>
                    <td class="text-xs">{{ $d->confidence }}% ({{ $d->confidenceLabel() }})</td>
                    <td class="text-xs">{{ collect($d->sources ?? [])->where('used', true)->count() }} / {{ count($d->sources ?? []) }}</td>
                    <td class="whitespace-nowrap text-xs">{{ $d->created_at->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-6 text-center text-sm text-muted">Nema nacrta.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $drafts->links() }}</div>
</x-admin.layout>

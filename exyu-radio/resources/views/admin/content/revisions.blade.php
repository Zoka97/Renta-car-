<x-admin.layout :title="'Istorija izmena: '.$label">
    <x-slot:actions><a href="{{ route("admin.$route.edit", $item) }}" class="a-btn a-btn-ghost">← Nazad na uređivanje</a></x-slot:actions>
    <div class="a-card">
        <p class="border-b border-line p-4 text-sm text-muted">Svako čuvanje pravi novu verziju. Vraćanjem stare verzije trenutna se ne gubi – i ona ostaje u istoriji. Čuva se poslednjih {{ setting('cms.revisions_keep', 50) }} verzija.</p>
        <table class="a-table">
            <thead><tr><th>Verzija</th><th>Vreme</th><th>Autor</th><th>Napomena</th><th class="text-right">Akcije</th></tr></thead>
            <tbody>
            @forelse ($revisions as $r)
                <tr>
                    <td>v{{ $r->version }} @if ($r->is_autosave)<span class="badge badge-orange">autosave</span>@endif @if ($loop->first && ! $r->is_autosave)<span class="badge badge-green">trenutna</span>@endif</td>
                    <td class="whitespace-nowrap">{{ $r->created_at->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $r->user?->name ?? '—' }}</td>
                    <td class="text-muted">{{ $r->note }}</td>
                    <td class="whitespace-nowrap text-right">
                        @foreach (locales() as $loc)<a target="_blank" href="{{ route("admin.$route.preview", [$item, $loc, 'revision' => $r->id]) }}" class="a-btn a-btn-ghost a-btn-sm">Pregled {{ strtoupper($loc) }}</a>@endforeach
                        <form method="POST" action="{{ route("admin.$route.restore", [$item, $r]) }}" class="inline" onsubmit="return confirm('Vratiti sadržaj na ovu verziju?')">@csrf<button class="a-btn a-btn-primary a-btn-sm">Vrati</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">Nema sačuvanih verzija.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin.layout>

<x-admin.layout title="API tokeni">
    <div class="max-w-4xl space-y-5">
        <div class="a-card p-5 text-sm text-muted">
            <p>Javni API (bez tokena): <code>{{ url('/api/v1/now-playing') }}</code>, <code>/api/v1/history</code>, <code>/api/v1/articles</code>, <code>/api/v1/chart</code>, <code>/api/v1/messages</code>, <code>/api/v1/tracks</code>. Za buduću mobilnu aplikaciju ili alate za moderaciju koristite lični token (zaglavlje <code>Authorization: Bearer …</code>), npr. <code>GET /api/v1/moderation/pending</code>.</p>
        </div>
        @if ($new)<div class="a-card border-accent p-5"><p class="a-label">Novi token (prikazuje se samo sada)</p><code class="break-all">{{ $new }}</code></div>@endif
        <form method="POST" action="{{ route('admin.api-tokens.store') }}" class="a-card grid gap-4 p-5 sm:grid-cols-2">
            @csrf
            <div><label class="a-label">Naziv (npr. „Telefon – moderacija“)</label><input name="name" required class="a-input"></div>
            <div><label class="a-label">Važi dana (prazno = dok se ne opozove)</label><input type="number" name="days" min="1" max="730" class="a-input"></div>
            <div class="sm:col-span-2"><p class="a-label">Ovlašćenja</p>
                @forelse ($abilities as $k => $l)<label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="abilities[]" value="{{ $k }}"> {{ $l }}</label>
                @empty<p class="text-xs text-muted">Vaša uloga nema dozvole za API moderaciju – token će služiti samo za čitanje profila.</p>@endforelse
            </div>
            <div><button class="a-btn a-btn-primary">Kreiraj token</button></div>
        </form>
        <div class="a-card">
            <table class="a-table">
                <thead><tr><th>Naziv</th><th>Ovlašćenja</th><th>Poslednja upotreba</th><th>Ističe</th><th></th></tr></thead>
                <tbody>
                @forelse ($tokens as $t)
                    <tr><td>{{ $t->name }}</td><td class="text-xs">{{ implode(', ', $t->abilities) }}</td><td class="text-xs">{{ $t->last_used_at?->format('d.m.Y H:i') ?? 'nikad' }}</td><td class="text-xs">{{ $t->expires_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="text-right"><form method="POST" action="{{ route('admin.api-tokens.destroy', $t->id) }}" onsubmit="return confirm('Opozvati token?')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">Opozovi</button></form></td></tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">Nemate API tokene.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin.layout>

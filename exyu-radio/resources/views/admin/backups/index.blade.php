<x-admin.layout title="Backup i restore">
    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="a-card space-y-3 p-5">
            @csrf
            <h2 class="font-display text-xl text-cream">Novi backup</h2>
            <select name="type" class="a-input"><option value="full">Baza + medijski fajlovi</option><option value="database">Samo baza</option></select>
            <input name="notes" placeholder="Napomena (opciono)" class="a-input" maxlength="255">
            <button class="a-btn a-btn-primary">Kreiraj backup sada</button>
            <p class="text-xs text-muted">Automatski: <strong>{{ ['off' => 'isključen', 'daily' => 'svaki dan u 03:30', 'weekly' => 'ponedeljkom u 03:30'][$schedule] ?? $schedule }}</strong> (zahteva cron – vidi Sistem). Van hostinga: <strong>{{ $offsite === 'none' ? 'isključeno' : strtoupper($offsite) }}</strong>. <a href="{{ route('admin.settings.edit', 'backup') }}" class="text-accent">Podešavanja</a></p>
            @if ($offsite !== 'none')
                <button form="offsite-test" class="a-btn a-btn-ghost a-btn-sm">Testiraj vezu sa udaljenim serverom</button>
            @endif
        </form>
        <form method="POST" action="{{ route('admin.backups.upload') }}" enctype="multipart/form-data" class="a-card space-y-3 p-5 xl:col-span-2" onsubmit="return confirm('Svi trenutni podaci biće zamenjeni sadržajem arhive. Nastaviti?')">
            @csrf
            <h2 class="font-display text-xl text-cream">Vrati iz fajla</h2>
            <p class="text-xs text-muted">Otpremite ZIP koji je kreirao ExYu Radio backup (maks. {{ $maxUpload }} prema PHP podešavanjima). Pre vraćanja automatski se pravi sigurnosna kopija trenutne baze. Nakon vraćanja bićete odjavljeni.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <input type="file" name="file" accept=".zip" required class="a-input">
                <input type="password" name="password" required placeholder="Vaša lozinka (potvrda)" class="a-input" autocomplete="current-password">
            </div>
            <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="files" value="1" checked> Vrati i medijske fajlove</label>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> Razumem da se trenutni sadržaj zamenjuje</label>
            <div><button class="a-btn a-btn-danger">Vrati backup iz fajla</button></div>
        </form>
    </div>
    <form id="offsite-test" method="POST" action="{{ route('admin.backups.offsite-test') }}" class="hidden">@csrf</form>

    <div class="a-card mt-6" x-data="{ restore: null }">
        <table class="a-table">
            <thead><tr><th>Fajl</th><th>Tip</th><th>Veličina</th><th>Van hostinga</th><th>Kreirao</th><th>Napomena</th><th></th></tr></thead>
            <tbody>
            @forelse ($backups as $b)
                <tr>
                    <td class="font-mono text-xs">{{ $b->filename }}<br><span class="text-muted">{{ $b->created_at?->format('d.m.Y H:i') }}</span></td>
                    <td>{{ $b->type === 'full' ? 'Puni' : 'Baza' }}</td>
                    <td class="text-xs">{{ number_format($b->size / 1048576, 2, ',', '.') }} MB</td>
                    <td>@if ($b->offsite_status === 'uploaded')<span class="badge badge-green">poslato</span>@elseif ($b->offsite_status === 'failed')<span class="badge badge-red" title="{{ $b->offsite_error }}">greška</span>@else<span class="text-xs text-muted">—</span>@endif</td>
                    <td class="text-xs">{{ $b->creator?->name ?? 'Automatski' }}</td>
                    <td class="max-w-56 text-xs text-muted">{{ $b->notes }}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('admin.backups.download', $b) }}" class="a-btn a-btn-ghost a-btn-sm">Preuzmi</a>
                        @if ($offsite !== 'none')<form method="POST" action="{{ route('admin.backups.offsite', $b) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Pošalji</button></form>@endif
                        <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="restore = {{ $b->id }}">Vrati</button>
                        <form method="POST" action="{{ route('admin.backups.destroy', $b) }}" class="inline" onsubmit="return confirm('Obrisati backup?')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">Obriši</button></form>
                    </td>
                </tr>
                <tr x-show="restore === {{ $b->id }}" x-cloak>
                    <td colspan="7">
                        <form method="POST" action="{{ route('admin.backups.restore', $b) }}" class="flex flex-wrap items-center gap-3 rounded-lg bg-red-950/40 p-3">
                            @csrf
                            <span class="text-sm">Vraćanje <strong>{{ $b->filename }}</strong> zamenjuje sve trenutne podatke.</span>
                            <input type="password" name="password" required placeholder="Vaša lozinka" class="a-input max-w-52" autocomplete="current-password">
                            <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="files" value="1" checked> mediji</label>
                            <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="confirm" value="1" required> potvrđujem</label>
                            <button class="a-btn a-btn-danger a-btn-sm">Vrati</button>
                            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="restore = null">Otkaži</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">Još nema backupa.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $backups->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

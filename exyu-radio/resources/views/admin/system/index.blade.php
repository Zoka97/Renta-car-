<x-admin.layout title="Sistem i ažuriranja">
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">Okruženje</h2>
            <table class="a-table"><tbody>
                @foreach ($env as $k => $v)<tr><td class="text-muted">{{ $k }}</td><td class="font-mono text-xs">{{ $v }}</td></tr>@endforeach
                <tr><td class="text-muted">Cron (scheduler)</td><td class="text-xs">@if ($cron)<span class="text-emerald-400">●</span> poslednje pokretanje {{ \Illuminate\Support\Carbon::parse($cron)->diffForHumans() }}@else<span class="text-amber-400">○</span> nije detektovan – dodajte cron: <code>* * * * * php {{ base_path('artisan') }} schedule:run</code>@endif</td></tr>
            </tbody></table>
        </div>
        <div class="space-y-6">
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">Ažuriranje CMS-a</h2>
                <p class="mt-1 text-sm text-muted">Otpremite paket za ažuriranje (<code>exyu-radio-update-X.Y.Z.zip</code>, napravljen skriptom <code>build/release.sh</code>). Sistem automatski pravi backup baze, zamenjuje fajlove (nikad ne dira: {{ implode(', ', $protected) }}), izvršava migracije i briše keš. Preporuka: prethodno napravite i pun backup.</p>
                <form method="POST" action="{{ route('admin.system.update') }}" enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-2" onsubmit="return confirm('Pokrenuti ažuriranje?')">
                    @csrf
                    <input type="file" name="package" accept=".zip" required class="a-input">
                    <input type="password" name="password" required placeholder="Vaša lozinka" class="a-input" autocomplete="current-password">
                    <div><button class="a-btn a-btn-primary">Ažuriraj</button></div>
                </form>
            </div>
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">Baza i keš</h2>
                @if (count($pending))
                    <p class="mt-2 text-sm text-amber-300">Neizvršene migracije ({{ count($pending) }}):</p>
                    <ul class="mt-1 list-inside list-disc font-mono text-xs text-muted">@foreach ($pending as $m)<li>{{ $m }}</li>@endforeach</ul>
                @else
                    <p class="mt-2 text-sm text-emerald-300">Baza je ažurna – nema neizvršenih migracija.</p>
                @endif
                <div class="mt-3 flex gap-2">
                    <form method="POST" action="{{ route('admin.system.migrate') }}">@csrf<button class="a-btn a-btn-ghost" @disabled(! count($pending))>Izvrši migracije</button></form>
                    <form method="POST" action="{{ route('admin.system.cache') }}">@csrf<button class="a-btn a-btn-ghost">Obriši keš</button></form>
                </div>
            </div>
        </div>
    </div>
    <div class="a-card mt-6">
        <h2 class="border-b border-line p-4 font-display text-xl text-cream">Provera servera</h2>
        <div class="grid gap-2 p-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($checks as $c)<p class="text-sm"><span class="{{ $c['ok'] ? 'text-emerald-400' : (($c['optional'] ?? false) ? 'text-amber-400' : 'text-red-400') }}">{{ $c['ok'] ? '✓' : '✗' }}</span> {{ $c['label'] }}</p>@endforeach
        </div>
    </div>
    <div class="a-card mt-6">
        <h2 class="border-b border-line p-4 font-display text-xl text-cream">Poslednje linije log fajla</h2>
        <pre class="max-h-96 overflow-auto p-4 text-xs text-muted">{{ $log ?: 'Log je prazan.' }}</pre>
    </div>
</x-admin.layout>

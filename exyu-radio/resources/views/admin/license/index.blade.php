<x-admin.layout title="Licenca" subtitle="Licenca ove instalacije ExYu Radio CMS-a. Provera ide preko licencnog servera (HTTPS), jednom dnevno.">
    @php
        $st = $state['status'];
        $badge = ['active' => ['badge-green', 'Aktivna'], 'issuer' => ['badge-green', 'Izdavač licenci'], 'offline' => ['badge-orange', 'Offline period'], 'missing' => ['badge-gray', 'Nije aktivirana'], 'unconfigured' => ['badge-gray', 'Not Connected']][$st] ?? ['badge-red', 'Nije važeća'];
        $p = $state['payload'];
    @endphp
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center gap-3"><span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span><p class="text-sm">{{ $state['message'] }}</p></div>
            @if (! $state['ok'] && $st !== 'unconfigured')
                <p class="mt-3 rounded-lg border border-red-500/40 p-3 text-sm">Dok licenca nije važeća, administracija je ograničena na ovu stranicu, profil, backup i pomoć. <strong>Javni sajt i emitovanje rade normalno.</strong></p>
            @endif
            <table class="a-table mt-4">
                @if ($p)
                    <tr><td>Vlasnik licence</td><td>{{ $p['customer'] }}</td></tr>
                    <tr><td>Ključ</td><td><code>EXYU-…-{{ $p['hint'] }}</code></td></tr>
                    <tr><td>Važi</td><td>od {{ \Illuminate\Support\Carbon::parse($p['starts'])->format('d.m.Y') }} {{ $p['expires'] ? 'do '.\Illuminate\Support\Carbon::parse($p['expires'])->format('d.m.Y') : '(neograničeno)' }}</td></tr>
                    <tr><td>Domen</td><td>{{ $p['domain'] }}{{ $p['bound'] ? ' (i poddomeni)' : ' (domen prve aktivacije)' }}</td></tr>
                    <tr><td>Bez veze sa serverom radi do</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($p['valid_until'])->format('d.m.Y H:i') }}</td></tr>
                @endif
                <tr><td>Domen ove instalacije</td><td>{{ $domain ?: '— (APP_URL nije podešen)' }}</td></tr>
                <tr><td>ID instalacije</td><td><code class="text-xs">{{ $installation }}</code></td></tr>
                <tr><td>Licencni server</td><td>{{ $client->isIssuer() ? 'ova instalacija' : ($client->server() ?: 'Not Connected') }}</td></tr>
                <tr><td>Poslednja veza sa serverom</td><td>{{ $contacted ? $contacted->format('d.m.Y H:i') : '—' }}</td></tr>
                @if ($lastError)<tr><td>Poslednja greška</td><td class="text-red-400">{{ $lastError }}</td></tr>@endif
            </table>
        </div>
        <div class="space-y-4">
            @if ($canManage && ! $client->isIssuer() && $client->publicKey())
                <form method="POST" action="{{ route('admin.license.activate') }}" class="a-card space-y-3 p-5">
                    @csrf
                    <p class="font-semibold">{{ $client->key() ? 'Promena licence' : 'Aktivacija licence' }}</p>
                    <label class="block"><span class="a-label">Licencni ključ</span><input name="key" required maxlength="40" class="a-input font-mono uppercase" placeholder="EXYU-2027-XXXX-XXXX-XXXX" autocomplete="off"></label>
                    @error('key')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                    <button class="a-btn a-btn-primary w-full">Aktiviraj</button>
                    <p class="text-xs text-muted">Ključ dobijate od izdavača licence. Šalje se samo licencnom serveru preko HTTPS-a i čuva šifrovano.</p>
                </form>
                @if ($client->key())
                    <form method="POST" action="{{ route('admin.license.refresh') }}" class="a-card p-5">@csrf<button class="a-btn a-btn-ghost w-full">Proveri sada</button></form>
                    <form method="POST" action="{{ route('admin.license.deactivate') }}" class="a-card space-y-2 p-5" onsubmit="return confirm('Ukloniti licencu sa ove instalacije? Administracija će biti ograničena dok se ne unese ključ.')">
                        @csrf @method('DELETE')
                        <p class="text-sm font-semibold">Seljenje na drugi server</p>
                        <p class="text-xs text-muted">Oslobađa licencu da bi se aktivirala na novoj instalaciji.</p>
                        <input type="password" name="password" required placeholder="Vaša lozinka" class="a-input" autocomplete="current-password">
                        @error('password')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                        <button class="a-btn a-btn-ghost w-full">Ukloni licencu sa ove instalacije</button>
                    </form>
                @endif
            @elseif ($st === 'unconfigured')
                <div class="a-card space-y-2 p-5 text-sm">
                    <p class="font-semibold">Licencni server nije podešen</p>
                    @if ($client->canBecomeIssuer() && auth()->user()->isOwner())
                        <p class="text-muted">Ovo je paket bez ugrađenog licencnog servera (vlasnička verzija). Pokrenite Licensing Manager – ova instalacija postaje izdavač licenci.</p>
                        <a href="{{ route('admin.licensing.index') }}" class="a-btn a-btn-primary w-full">Otvori Upravljanje licencama</a>
                    @else
                        <p class="text-muted">Obratite se izdavaocu CMS-a za ispravan instalacioni paket.</p>
                    @endif
                </div>
            @elseif (! $canManage)
                <div class="a-card p-5 text-sm text-muted">Licencom upravlja Super Admin.</div>
            @endif
        </div>
    </div>
</x-admin.layout>

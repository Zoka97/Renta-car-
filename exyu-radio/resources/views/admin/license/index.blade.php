<x-admin.layout :title="__('Licenca')" :subtitle="__('Licenca ove instalacije ExYu Radio CMS-a. Provera ide preko licencnog servera (HTTPS), jednom dnevno.')">
    @php
        $st = $state['status'];
        $badge = ['active' => ['badge-green', __('Aktivna')], 'issuer' => ['badge-green', __('Izdavač licenci')], 'offline' => ['badge-orange', __('Offline period')], 'missing' => ['badge-gray', __('Nije aktivirana')], 'unconfigured' => ['badge-gray', __('Not Connected')]][$st] ?? ['badge-red', __('Nije važeća')];
        $p = $state['payload'];
    @endphp
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center gap-3"><span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span><p class="text-sm">{{ $state['message'] }}</p></div>
            @if (! $state['ok'] && $st !== 'unconfigured')
                <p class="mt-3 rounded-lg border border-red-500/40 p-3 text-sm">{{ __('Dok licenca nije važeća, administracija je ograničena na ovu stranicu, profil, backup i pomoć.') }} <strong>{{ __('Javni sajt i emitovanje rade normalno.') }}</strong></p>
            @endif
            <table class="a-table mt-4">
                @if ($p)
                    <tr><td>{{ __('Vlasnik licence') }}</td><td>{{ $p['customer'] }}</td></tr>
                    <tr><td>{{ __('Ključ') }}</td><td><code>EXYU-…-{{ __((string) ($p['hint'])) }}</code></td></tr>
                    <tr><td>{{ __('Važi') }}</td><td>{{ __('od :p', ['p' => \Illuminate\Support\Carbon::parse($p['starts'])->format('d.m.Y')]) }} {{ $p['expires'] ? __('do ').\Illuminate\Support\Carbon::parse($p['expires'])->format('d.m.Y') : __('(neograničeno)') }}</td></tr>
                    <tr><td>{{ __('Domen') }}</td><td>{{ $p['domain'] }}{{ $p['bound'] ? __(' (i poddomeni)') : ' (domen prve aktivacije)' }}</td></tr>
                    <tr><td>{{ __('Bez veze sa serverom radi do') }}</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($p['valid_until'])->format('d.m.Y H:i') }}</td></tr>
                @endif
                <tr><td>{{ __('Domen ove instalacije') }}</td><td>{{ $domain ?: __('— (APP_URL nije podešen)') }}</td></tr>
                <tr><td>{{ __('ID instalacije') }}</td><td><code class="text-xs">{{ $installation }}</code></td></tr>
                <tr><td>{{ __('Licencni server') }}</td><td>{{ $client->isIssuer() ? __('ova instalacija') : ($client->server() ?: __('Not Connected')) }}</td></tr>
                <tr><td>{{ __('Poslednja veza sa serverom') }}</td><td>{{ $contacted ? $contacted->format('d.m.Y H:i') : '—' }}</td></tr>
                @if ($lastError)<tr><td>{{ __('Poslednja greška') }}</td><td class="text-red-400">{{ $lastError }}</td></tr>@endif
            </table>
        </div>
        <div class="space-y-4">
            @if ($canManage && ! $client->isIssuer() && $client->publicKey())
                <form method="POST" action="{{ route('admin.license.activate') }}" class="a-card space-y-3 p-5">
                    @csrf
                    <p class="font-semibold">{{ $client->key() ? __('Promena licence') : __('Aktivacija licence') }}</p>
                    <label class="block"><span class="a-label">{{ __('Licencni ključ') }}</span><input name="key" required maxlength="40" class="a-input font-mono uppercase" placeholder="{{ __('EXYU-2027-XXXX-XXXX-XXXX') }}" autocomplete="off"></label>
                    @error('key')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                    <button class="a-btn a-btn-primary w-full">{{ __('Aktiviraj') }}</button>
                    <p class="text-xs text-muted">{{ __('Ključ dobijate od izdavača licence. Šalje se samo licencnom serveru preko HTTPS-a i čuva šifrovano.') }}</p>
                </form>
                @if ($client->key())
                    <form method="POST" action="{{ route('admin.license.refresh') }}" class="a-card p-5">@csrf<button class="a-btn a-btn-ghost w-full">{{ __('Proveri sada') }}</button></form>
                    <form method="POST" action="{{ route('admin.license.deactivate') }}" class="a-card space-y-2 p-5" onsubmit="return window.confirm(@js(__('Ukloniti licencu sa ove instalacije? Administracija će biti ograničena dok se ne unese ključ.')))">
                        @csrf @method('DELETE')
                        <p class="text-sm font-semibold">{{ __('Seljenje na drugi server') }}</p>
                        <p class="text-xs text-muted">{{ __('Oslobađa licencu da bi se aktivirala na novoj instalaciji.') }}</p>
                        <input type="password" name="password" required placeholder="{{ __('Vaša lozinka') }}" class="a-input" autocomplete="current-password">
                        @error('password')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                        <button class="a-btn a-btn-ghost w-full">{{ __('Ukloni licencu sa ove instalacije') }}</button>
                    </form>
                @endif
            @elseif ($st === 'unconfigured')
                <div class="a-card space-y-2 p-5 text-sm">
                    <p class="font-semibold">{{ __('Licencni server nije podešen') }}</p>
                    @if ($client->canBecomeIssuer() && auth()->user()->isOwner())
                        <p class="text-muted">{{ __('Ovo je paket bez ugrađenog licencnog servera (vlasnička verzija). Pokrenite Licensing Manager – ova instalacija postaje izdavač licenci.') }}</p>
                        <a href="{{ route('admin.licensing.index') }}" class="a-btn a-btn-primary w-full">{{ __('Otvori Upravljanje licencama') }}</a>
                    @else
                        <p class="text-muted">{{ __('Obratite se izdavaocu CMS-a za ispravan instalacioni paket.') }}</p>
                    @endif
                </div>
            @elseif (! $canManage)
                <div class="a-card p-5 text-sm text-muted">{{ __('Licencom upravlja Super Admin.') }}</div>
            @endif
        </div>
    </div>
</x-admin.layout>

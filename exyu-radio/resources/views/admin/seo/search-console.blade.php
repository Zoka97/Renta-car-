<x-admin.layout title="Google Search Console" subtitle="Stvarni podaci iz Google pretrage: upiti, klikovi, prikazi i pozicije. Samo za čitanje (OAuth, opseg webmasters.readonly).">
    @php
        $fmt = fn ($n, $dec = 0) => $n === null ? '—' : number_format((float) $n, $dec, ',', '.');
        $badge = ['not_configured' => ['badge-gray', 'Not Connected'], 'not_connected' => ['badge-gray', 'Not Connected'], 'no_property' => ['badge-orange', 'Izaberite svojstvo'], 'error' => ['badge-red', 'Greška pri uvozu'], 'connected' => ['badge-green', 'Povezano']][$status];
    @endphp
    <div class="a-card mb-5 p-5">
        <div class="flex flex-wrap items-center gap-3">
            <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
            @if ($gsc->property())<span class="text-sm">Svojstvo: <strong class="text-cream">{{ $gsc->property() }}</strong></span>@endif
            @if (setting('seo.gsc_last_date'))<span class="text-xs text-muted">Podaci do: {{ \Illuminate\Support\Carbon::parse(setting('seo.gsc_last_date'))->format('d.m.Y') }}</span>@endif
            @if (setting('seo.gsc_synced_at'))<span class="text-xs text-muted">Poslednji uvoz: {{ \Illuminate\Support\Carbon::parse(setting('seo.gsc_synced_at'))->format('d.m.Y H:i') }}</span>@endif
            @if ($gsc->connected())
                <div class="ml-auto flex flex-wrap gap-2">
                    @if ($gsc->property())<form method="POST" action="{{ route('admin.seo.gsc.sync') }}">@csrf<button class="a-btn a-btn-primary a-btn-sm">Uvezi podatke sada</button></form>@endif
                    <form method="POST" action="{{ route('admin.seo.gsc.disconnect') }}" onsubmit="return confirm('Odvezati Google nalog? Uvezeni podaci ostaju.')">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Odveži nalog</button></form>
                </div>
            @endif
        </div>
        @if (setting('seo.gsc_error'))<p class="mt-2 text-sm text-red-300">{{ setting('seo.gsc_error') }}</p>@endif
    </div>

    @unless ($gsc->connected())
        <div class="grid gap-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.seo.gsc.client') }}" class="a-card space-y-3 p-5">@csrf @method('PUT')
                <h2 class="font-display text-xl text-cream">1. OAuth klijent</h2>
                <div><label class="a-label" for="cid">Client ID</label><input id="cid" name="client_id" value="{{ old('client_id', setting('seo.gsc_client_id')) }}" class="a-input" required placeholder="…apps.googleusercontent.com"></div>
                <div><label class="a-label" for="cs">Client secret</label><input id="cs" type="password" name="client_secret" class="a-input" autocomplete="off" placeholder="{{ $gsc->configured() ? '•••••••• (sačuvan, šifrovan – unesite novi da zamenite)' : '' }}"></div>
                <button class="a-btn a-btn-ghost">Sačuvaj</button>
            </form>
            <div class="a-card p-5 text-sm leading-relaxed">
                <h2 class="mb-2 font-display text-xl text-cream">Kako se povezuje</h2>
                <ol class="list-decimal space-y-1 pl-5">
                    <li>Sajt mora biti potvrđen u Search Console-u (verifikacioni kod: Podešavanja › SEO).</li>
                    <li>U Google Cloud Console napravite projekat, uključite „Google Search Console API“ i napravite OAuth klijent tipa <em>Web application</em>.</li>
                    <li>Kao „Authorized redirect URI“ unesite tačno:<br><code class="break-all text-accent">{{ $gsc->redirectUri() }}</code></li>
                    <li>Client ID i secret unesite levo, zatim kliknite „Poveži Google nalog“ i prijavite se nalogom koji ima pristup svojstvu.</li>
                </ol>
                <p class="mt-2 text-xs text-muted">Token se čuva šifrovan. Integracija je pokrivena automatskim testovima sa simuliranim Google serverom; proverite je sa svojim nalogom.</p>
            </div>
        </div>
        @if ($gsc->configured())
            <form method="POST" action="{{ route('admin.seo.gsc.connect') }}" class="mt-4">@csrf<button class="a-btn a-btn-primary">2. Poveži Google nalog →</button></form>
        @endif
    @endunless

    @if ($gsc->connected() && ! $gsc->property())
        <form method="POST" action="{{ route('admin.seo.gsc.property') }}" class="a-card max-w-xl space-y-3 p-5">@csrf
            <h2 class="font-display text-xl text-cream">Izaberite svojstvo</h2>
            @if ($sitesError)<p class="text-sm text-red-300">{{ $sitesError }}</p>@endif
            @forelse ($sites as $s)
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="property" value="{{ $s['siteUrl'] }}" required> {{ $s['siteUrl'] }} <span class="text-xs text-muted">({{ $s['permissionLevel'] }})</span></label>
            @empty
                @unless ($sitesError)<p class="text-sm text-muted">Ovaj Google nalog nema potvrđenih svojstava u Search Console-u.</p>@endunless
            @endforelse
            @if ($sites)<button class="a-btn a-btn-primary">Izaberi</button>@endif
        </form>
    @endif

    @if ($summary)
        <div class="mb-4 mt-2 flex flex-wrap items-center gap-2">
            @foreach ([7 => '7 dana', 28 => '28 dana', 90 => '90 dana'] as $k => $l)<a href="{{ route('admin.seo.gsc', ['days' => $k]) }}" class="a-btn {{ $days === $k ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ $l }}</a>@endforeach
            <span class="text-xs text-muted">do {{ now()->subDays(3)->format('d.m.Y') }} · dana sa podacima: {{ $summary['days'] }}</span>
        </div>
        @if ($summary['days'] === 0)
            <p class="a-card p-6 text-sm text-muted">Još nema uvezenih podataka za ovaj period. Uvoz radi svake noći u 05:15 (ili „Uvezi podatke sada“).</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="stat"><p class="a-label">Klikovi</p><p class="stat-value">{{ $fmt($summary['clicks']) }}</p></div>
                <div class="stat"><p class="a-label">Prikazi</p><p class="stat-value">{{ $fmt($summary['impressions']) }}</p></div>
                <div class="stat"><p class="a-label">CTR</p><p class="stat-value">{{ $summary['ctr'] === null ? '—' : $fmt($summary['ctr'], 2).'%' }}</p></div>
                <div class="stat"><p class="a-label">Prosečna pozicija</p><p class="stat-value">{{ $fmt($summary['position'], 1) }}</p></div>
            </div>
            <div class="mt-5 grid gap-5 xl:grid-cols-2">
                <div class="a-card overflow-x-auto"><h2 class="p-4 font-display text-xl text-cream">Upiti</h2>
                    <table class="a-table"><thead><tr><th>Upit</th><th class="text-right">Klikovi</th><th class="text-right">Prikazi</th><th class="text-right">Pozicija</th></tr></thead><tbody>
                    @forelse ($summary['queries'] as $q)<tr><td>{{ $q['query'] }}</td><td class="text-right">{{ $fmt($q['c']) }}</td><td class="text-right">{{ $fmt($q['i']) }}</td><td class="text-right">{{ $fmt($q['p'], 1) }}</td></tr>@empty<tr><td colspan="4" class="text-muted">Nema upita.</td></tr>@endforelse
                    </tbody></table></div>
                <div class="a-card overflow-x-auto"><h2 class="p-4 font-display text-xl text-cream">Strane</h2>
                    <table class="a-table"><thead><tr><th>Strana</th><th class="text-right">Klikovi</th><th class="text-right">Prikazi</th></tr></thead><tbody>
                    @forelse ($summary['pages'] as $p)<tr><td class="max-w-sm break-all"><a class="hover:text-accent" href="{{ $p['page'] }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::after($p['page'], '://') }}</a></td><td class="text-right">{{ $fmt($p['c']) }}</td><td class="text-right">{{ $fmt($p['i']) }}</td></tr>@empty<tr><td colspan="3" class="text-muted">Nema strana.</td></tr>@endforelse
                    </tbody></table></div>
                <div class="a-card overflow-x-auto xl:col-span-2"><h2 class="p-4 pb-1 font-display text-xl text-cream">Prilike</h2><p class="px-4 pb-3 text-xs text-muted">Najmanje 50 prikaza, CTR ispod 2%, prosečna pozicija 4–20: bolji SEO naslov i opis ovde najviše donose.</p>
                    <table class="a-table"><thead><tr><th>Upit</th><th>Strana</th><th class="text-right">Prikazi</th><th class="text-right">Klikovi</th><th class="text-right">Pozicija</th></tr></thead><tbody>
                    @forelse ($summary['opportunities'] as $q)<tr><td>{{ $q['query'] }}</td><td class="max-w-xs break-all text-xs">{{ \Illuminate\Support\Str::after($q['page'], '://') }}</td><td class="text-right">{{ $fmt($q['i']) }}</td><td class="text-right">{{ $fmt($q['c']) }}</td><td class="text-right">{{ $fmt($q['p'], 1) }}</td></tr>@empty<tr><td colspan="5" class="text-muted">Nema izraženih prilika u ovom periodu.</td></tr>@endforelse
                    </tbody></table></div>
            </div>
        @endif
    @endif

    @if (\App\Models\SearchConsoleStat::exists())
        <form method="POST" action="{{ route('admin.seo.gsc.purge') }}" class="mt-6" onsubmit="return confirm('Obrisati sve uvezene Search Console podatke? Ovo se ne može poništiti.')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">Obriši uvezene podatke</button></form>
    @endif
</x-admin.layout>

<x-admin.layout :title="__('Upravljanje licencama')" :subtitle="__('Licensing Manager – izdavanje i kontrola licenci za instalacije ExYu Radio CMS-a. Dostupno samo vlasniku sistema.')">
    @if (! $issuer->exists())
        <div class="a-card max-w-2xl space-y-3 p-6">
            <h2 class="text-lg font-semibold">{{ __('Licensing Manager nije pokrenut') }}</h2>
            @if ($client->canBecomeIssuer())
                <p class="text-sm text-muted">{{ __('Pokretanjem se pravi par ključeva za digitalno potpisivanje (Ed25519). Ova instalacija postaje licencni server: druge instalacije šalju ključ na') }} <code>{{ url('/api/license/…') }}</code>{{ __(', a odgovori su potpisani pa ih niko ne može falsifikovati. Ova instalacija ne treba licencu.') }}</p>
                <form method="POST" action="{{ route('admin.licensing.issuer.init') }}" onsubmit="return window.confirm(@js(__('Pokrenuti Licensing Manager na ovoj instalaciji?')))">@csrf<button class="a-btn a-btn-primary">{{ __('Pokreni Licensing Manager') }}</button></form>
            @else
                <p class="text-sm text-muted">{{ __('Ovaj instalacioni paket ima ugrađen licencni server drugog izdavača, pa se ovde ne može pokrenuti Licensing Manager.') }}</p>
            @endif
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-3 xl:grid-cols-6">
            @foreach (['all' => __('Sve'), 'active' => __('Aktivne'), 'expired' => __('Istekle'), 'suspended' => __('Deaktivirane'), 'revoked' => __('Opozvane')] as $k => $l)
                <a href="{{ route('admin.licensing.index', $k === 'all' ? [] : ['state' => $k]) }}" class="stat hover:border-accent {{ request('state', 'all') === $k ? 'border-accent' : '' }}"><p class="a-label">{{ __((string) ($l)) }}</p><p class="stat-value">{{ $counts[$k] ?? 0 }}</p></a>
            @endforeach
            <a href="{{ route('admin.licensing.events') }}" class="stat hover:border-accent"><p class="a-label">{{ __('Istorija') }}</p><p class="text-sm">{{ __('Aktivacije i pokušaji →') }}</p></a>
        </div>
        <div class="mt-5 grid gap-5 xl:grid-cols-3">
            <div class="a-card overflow-x-auto xl:col-span-2">
                <form method="GET" class="flex gap-2 border-b border-line p-3">
                    @if (request('state'))<input type="hidden" name="state" value="{{ request('state') }}">@endif
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Kupac, domen ili poslednja 4 znaka ključa…') }}" class="a-input">
                    <button class="a-btn a-btn-ghost">{{ __('Traži') }}</button>
                </form>
                <table class="a-table">
                    <thead><tr><th>{{ __('Ključ') }}</th><th>{{ __('Kupac') }}</th><th>{{ __('Domen') }}</th><th>{{ __('Važi do') }}</th><th>{{ __('Status') }}</th><th>{{ __('Instalacija') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($licenses as $l)
                        <tr>
                            <td class="whitespace-nowrap"><code>…-{{ $l->key_hint }}</code></td>
                            <td>{{ $l->customer }}@if ($l->customer_email)<br><span class="text-xs text-muted">{{ $l->customer_email }}</span>@endif</td>
                            <td class="text-sm">{{ $l->domain ?: __('bilo koji') }}</td>
                            <td class="text-sm">{{ $l->expires_at?->format('d.m.Y') ?? __('neograničeno') }}</td>
                            <td><span class="badge {{ \App\Models\License::stateBadge($l->state()) }}">{{ __(\App\Models\License::stateLabel($l->state())) }}</span>@if ($l->transfer_allowed)<br><span class="text-xs text-gold">{{ __('prenos odobren') }}</span>@endif</td>
                            <td class="text-sm">{{ $l->active_installs ? __('aktivirana') : __('nije aktivirana') }}</td>
                            <td class="text-right"><a href="{{ route('admin.licensing.show', $l) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Detalji') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-muted">{{ __('Nema licenci.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <div class="p-3">{{ $licenses->links('admin.partials.pagination') }}</div>
            </div>
            <div class="space-y-4">
                <form method="POST" action="{{ route('admin.licensing.store') }}" class="a-card space-y-3 p-5" x-data="{ d: '{{ old('duration', '12') }}' }">
                    @csrf
                    <h2 class="font-semibold">{{ __('Nova licenca') }}</h2>
                    <label class="block"><span class="a-label">{{ __('Kupac / vlasnik licence *') }}</span><input name="customer" required maxlength="150" class="a-input" value="{{ old('customer') }}"></label>
                    <label class="block"><span class="a-label">{{ __('Email kupca') }}</span><input name="customer_email" type="email" class="a-input" value="{{ old('customer_email') }}"></label>
                    <label class="block"><span class="a-label">{{ __('Domen (opciono)') }}</span><input name="domain" class="a-input" placeholder="{{ __('exyuradio.com') }}" value="{{ old('domain') }}"><span class="text-xs text-muted">{{ __('Prazno = veže se za instalaciju pri prvoj aktivaciji. Domen važi i za poddomene (www, staging).') }}</span></label>
                    <label class="block"><span class="a-label">{{ __('Važi od *') }}</span><input name="starts_at" type="date" required class="a-input" value="{{ old('starts_at', now()->toDateString()) }}"></label>
                    <label class="block"><span class="a-label">{{ __('Trajanje *') }}</span>
                        <select name="duration" x-model="d" class="a-input">@foreach (['1' => '1 mesec', '3' => '3 meseca', '6' => '6 meseci', '12' => '1 godina', '24' => '2 godine', '36' => '3 godine', 'perpetual' => __('Neograničeno'), 'custom' => __('Do datuma…')] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="block" x-show="d === 'custom'"><span class="a-label">{{ __('Važi do') }}</span><input name="expires_at" type="date" class="a-input" value="{{ old('expires_at') }}"></label>
                    <label class="block"><span class="a-label">{{ __('Napomena') }}</span><textarea name="notes" rows="2" class="a-input">{{ old('notes') }}</textarea></label>
                    @if ($errors->any())<ul class="text-xs text-red-400">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                    <button class="a-btn a-btn-primary w-full">{{ __('Generiši licencu') }}</button>
                </form>
                <div class="a-card space-y-2 p-5 text-sm">
                    <h2 class="font-semibold">{{ __('Licencni server') }}</h2>
                    <p class="text-muted">{{ __('Adresa:') }} <code>{{ url('/') }}</code></p>
                    <p class="text-muted">{{ __('Javni ključ (ugrađuje se u pakete za kupce):') }}</p>
                    <code class="block break-all text-xs">{{ $publicKey }}</code>
                    <p class="text-xs text-muted">{{ __('Paket za kupce:') }} <code>EXYU_LICENSE_SERVER={{ url('/') }} EXYU_LICENSE_PUBLIC_KEY=… build/release.sh</code> {{ __('– vidi LICENSING.md.') }}</p>
                    <form method="POST" action="{{ route('admin.licensing.issuer.export') }}" class="space-y-2 pt-2">
                        @csrf
                        <p class="font-semibold">{{ __('Rezervna kopija ključa izdavača') }}</p>
                        <p class="text-xs text-muted">{{ __('Bez ovog fajla se posle kvara servera ne mogu proveravati postojeće licence. Čuvajte ga van servera (ko ga ima, može izdavati licence).') }}</p>
                        <input type="password" name="password" required placeholder="{{ __('Vaša lozinka') }}" class="a-input" autocomplete="current-password">
                        <button class="a-btn a-btn-ghost w-full">{{ __('Preuzmi ključ izdavača') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-admin.layout>

<x-admin.layout :title="__('Performanse, keš i CDN')" :subtitle="__('Stanje optimizacije aplikacije i statičkih fajlova. Stranice se ne keširaju u celosti jer sadrže forme (CSRF) i podatke uživo.')">
    @php
        $yes = fn ($v) => $v ? '<span class="badge badge-green">'.e(__('Uključeno')).'</span>' : '<span class="badge badge-gray">'.e(__('Isključeno')).'</span>';
        $canManage = auth()->user()->can('system.update');
    @endphp
    @if ($status['debug'])
        <div class="a-card mb-4 border-red-500/50 p-4 text-sm"><strong>{{ __('APP_DEBUG je uključen.') }}</strong> {{ __('Na produkciji to otkriva detalje grešaka posetiocima i usporava sajt. U') }} <code>.env</code> {{ __('postavite') }} <code>APP_DEBUG=false</code>.</div>
    @endif
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="a-card p-5">
            <h2 class="mb-3 font-semibold">{{ __('Optimizacija aplikacije') }}</h2>
            <table class="a-table">
                <tr><td>{{ __('Keš konfiguracije') }}</td><td>{!! $yes($status['config']) !!}</td></tr>
                <tr><td>{{ __('Keš ruta') }}</td><td>{!! $yes($status['routes']) !!}</td></tr>
                <tr><td>{{ __('Keš događaja') }}</td><td>{!! $yes($status['events']) !!}</td></tr>
                <tr><td>{{ __('Kompajlirani šabloni') }}</td><td>{{ $status['views'] }}</td></tr>
                <tr><td>{{ __('OPcache (PHP)') }}</td><td>{!! $status['opcache'] ? '<span class="badge badge-green">'.e(__('Uključen')).'</span>' : '<span class="badge badge-orange">'.e(__('Isključen ili nedostupan')).'</span>' !!}</td></tr>
                <tr><td>{{ __('Drajver keša / sesija / reda') }}</td><td><code>{{ $status['cache'] }}</code> / <code>{{ $status['session'] }}</code> / <code>{{ $status['queue'] }}</code></td></tr>
                <tr><td>{{ __('PHP / okruženje') }}</td><td>{{ $status['php'] }} / {{ $status['env'] }}{{ $status['staging'] ? ' (staging)' : '' }}</td></tr>
            </table>
            @if ($canManage)
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.performance.optimize') }}">@csrf<button class="a-btn a-btn-primary">{{ __('Optimizuj (keširaj konfiguraciju, rute, šablone)') }}</button></form>
                    <form method="POST" action="{{ route('admin.performance.clear') }}" onsubmit="return window.confirm(@js(__('Obrisati keš i optimizaciju? Sajt će raditi, ali sporije dok se ponovo ne optimizuje.')))">@csrf<button class="a-btn a-btn-ghost">{{ __('Obriši keš') }}</button></form>
                </div>
                <p class="mt-2 text-xs text-muted">{{ __('Posle izmene') }} <code>.env</code> {{ __('fajla ponovo kliknite „Optimizuj“ – keširana konfiguracija ne vidi izmene dok se ne obnovi. Ažuriranje sistema ovo radi samo.') }}</p>
            @endif
        </div>
        <div class="a-card p-5">
            <h2 class="mb-3 font-semibold">{{ __('Statički fajlovi i keš pregledača') }}</h2>
            <ul class="list-disc space-y-1 pl-5 text-sm">
                <li>{{ __('CSS/JS iz') }} <code>/build/assets/</code> {{ __('imaju heš u imenu i keširaju se 1 godinu (') }}<code>immutable</code>{{ __(') – nova verzija dobija novo ime.') }}</li>
                <li>{{ __('Slike i fontovi se keširaju 30 dana, uz gzip kompresiju (') }}<code>public/.htaccess</code>{{ __(', Apache/LiteSpeed).') }}</li>
                <li>{{ __('HTML stranice se ne keširaju – svaki posetilac vidi trenutni program i „Sada svira“.') }}</li>
                <li>{{ __('Podaci (podešavanja, navigacija, statistike) keširaju se u aplikaciji i brišu se automatski pri izmeni.') }}</li>
            </ul>
        </div>
    </div>
    <div class="a-card mt-5 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">{{ __('CDN za statičke fajlove') }}</h2>
            @if ($cdn->active())
                <span class="badge badge-green">{{ __('Aktivan') }}</span>
            @elseif ($cdn->enabled())
                <span class="badge badge-red">{{ __('Uključen, ali ne radi – koriste se lokalni fajlovi') }}</span>
            @else
                <span class="badge badge-gray">{{ __('Not Connected') }}</span>
            @endif
        </div>
        <p class="mt-2 text-sm text-muted">{{ __('CDN (npr. Bunny CDN, Cloudflare, KeyCDN) kao „pull zonu“ usmerite na adresu sajta') }} <code>{{ rtrim(config('app.url'), '/') }}</code>{{ __('. Pre uključivanja sistem proverava da CDN zaista vraća aktuelne fajlove ovog sajta (manifest, CORS zaglavlje, kontrolni fajl). Koristi se samo na javnom sajtu, admin uvek radi lokalno. Ako provera (svakih 5 min) ne uspe, sajt se automatski vraća na lokalne fajlove i stiže obaveštenje.') }}</p>
        @if (setting('cdn.last_error'))
            <p class="mt-2 text-sm text-red-400">{{ __('Poslednja greška:') }} {{ setting('cdn.last_error') }}</p>
        @endif
        @if (setting('cdn.verified_at'))
            <p class="mt-1 text-xs text-muted">{{ __('Poslednja uspešna provera:') }} {{ \Illuminate\Support\Carbon::parse(setting('cdn.verified_at'))->format('d.m.Y H:i') }}</p>
        @endif
        @if ($canManage)
            <form method="POST" action="{{ route('admin.performance.cdn') }}" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf @method('PUT')
                <label class="grow"><span class="a-label">{{ __('CDN adresa (https)') }}</span><input name="url" type="url" class="a-input" placeholder="{{ __('https://exyu.b-cdn.net') }}" value="{{ old('url', $cdn->url()) }}"></label>
                <button name="action" value="enable" class="a-btn a-btn-primary">{{ __('Proveri i uključi') }}</button>
                @if ($cdn->enabled())
                    <button name="action" value="disable" class="a-btn a-btn-ghost" onclick="return window.confirm(@js(__('Isključiti CDN?')))">{{ __('Isključi') }}</button>
                @endif
            </form>
            @if ($cdn->enabled())
                <form method="POST" action="{{ route('admin.performance.cdn.verify') }}" class="mt-2">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri sada') }}</button></form>
            @endif
            @error('url')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        @endif
    </div>
</x-admin.layout>

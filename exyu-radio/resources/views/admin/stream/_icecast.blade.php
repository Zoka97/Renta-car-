        <section id="icecast" class="a-card a-card-pad mt-6 max-w-6xl">
            <h3 class="stat-label">{{ __('Icecast admin API (za države i gradove)') }}</h3>
            <p class="mt-2 text-xs text-muted">{{ __('Svakih 5 minuta čita se lista povezanih slušalaca (') }}<code>/admin/listclients</code>{{ __('). IP adrese se nikada ne čuvaju – koriste se samo u memoriji za određivanje države/grada preko lokalne GeoLite2-City baze (:geodbpath). Bazu preuzimate sa maxmind.com (besplatan nalog) i kopirate na tu putanju.', ['geodbpath' => \App\Services\ListenerAnalytics\ListenerSampler::geoDbPath()]) }}</p>
            <form method="POST" action="{{ route('admin.analytics.icecast') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf @method('PUT')
                <div><label class="a-label" for="ic_url">{{ __('Adresa Icecast servera') }}</label><input id="ic_url" name="icecast_admin_url" value="{{ old('icecast_admin_url', $s->icecast_admin_url) }}" class="a-input" placeholder="{{ __('https://stream.example.com:8000') }}">@error('icecast_admin_url')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="ic_mount">{{ __('Mount') }}</label><input id="ic_mount" name="icecast_mount" value="{{ old('icecast_mount', $s->icecast_mount) }}" class="a-input" placeholder="{{ __('/live') }}">@error('icecast_mount')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="ic_user">{{ __('Admin korisnik') }}</label><input id="ic_user" name="icecast_admin_user" value="{{ old('icecast_admin_user', $s->icecast_admin_user) }}" class="a-input" autocomplete="off"></div>
                <div><label class="a-label" for="ic_pass">{{ __('Admin lozinka') }}</label><input id="ic_pass" type="password" name="icecast_admin_password" class="a-input" autocomplete="new-password" placeholder="{{ $s->icecast_admin_password ? __('•••••••• (sačuvana – ostavite prazno da zadržite)') : '' }}">
                    @if ($s->icecast_admin_password)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_password" value="1"> {{ __('Obriši sačuvanu lozinku') }}</label>@endif</div>
                <div class="flex gap-2 sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button><button form="ic-test" class="a-btn a-btn-ghost">{{ __('Testiraj vezu') }}</button></div>
            </form>
            <form id="ic-test" method="POST" action="{{ route('admin.analytics.icecast.test') }}">@csrf</form>
            <p class="mt-2 text-xs text-muted">{{ __('Lozinka se čuva šifrovano i nikada se ne prikazuje.') }}</p>
        </section>

@php $prov = $s->provider ?: 'none'; @endphp
<section id="requests" class="a-card mt-6 max-w-6xl p-5">
    <h2 class="font-display text-xl text-cream">{{ __('Veza sa provajderom i muzičke želje') }}</h2>
    <p class="mt-1 text-xs text-muted">{{ __('Odobrene želje (samo pesme iz baze sa odobrenim pravima za emitovanje) šalje isključivo Music Request Scheduler, nikad AI direktno. Dok veza nije podešena, želje čekaju u') }} <a class="text-accent" href="{{ route('admin.ai.queue.index') }}">{{ __('redu') }}</a> {{ __('i pušta ih urednik ručno.') }}
        @if ($s->request_driver_error)<br><span class="text-red-300">{{ stored_text($s->request_driver_error) }}</span>@endif</p>
    @if ($prov === 'none')
        <p class="mt-3 text-sm">{{ __('Provajder nije izabran – izaberite AzuraCast ili SHOUTcast / Icecast + playout iznad.') }}</p>
    @else
        <form method="POST" action="{{ route('admin.stream.requests') }}" class="mt-4 grid gap-4 sm:grid-cols-3">@csrf @method('PUT')
            @if ($prov === 'azuracast')
                <div><label class="a-label" for="request_api_url">{{ __('URL AzuraCast servera (HTTPS)') }}</label><input id="request_api_url" name="request_api_url" value="{{ old('request_api_url', $s->request_api_url) }}" class="a-input" placeholder="{{ __('https://radio.example.com') }}">@error('request_api_url')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="request_station">{{ __('ID ili skraćeni naziv stanice') }}</label><input id="request_station" name="request_station" value="{{ old('request_station', $s->request_station) }}" class="a-input">@error('request_station')<p class="a-error">{{ $message }}</p>@enderror</div>
                <div><label class="a-label" for="request_api_key">{{ __('API ključ') }}</label><input id="request_api_key" type="password" name="request_api_key" class="a-input" autocomplete="off" placeholder="{{ $s->request_api_key ? __('•••••••• (sačuvan, šifrovan)') : '' }}">
                    @if ($s->request_api_key)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="request_api_key_clear" value="1"> {{ __('Obriši ključ') }}</label>@endif</div>
                <p class="sm:col-span-3 text-xs text-muted">{{ __('Ključ pravite u AzuraCast-u (Moj nalog → API ključevi). Sinhronizacija upisuje AzuraCast ID i putanju fajla u pesme iz biblioteke; želje se šalju zvaničnim API-jem.') }}</p>
            @else
                <div class="sm:col-span-2"><label class="a-label" for="media_root">{{ __('Folder sa muzikom na playout serveru (za Liquidsoap)') }}</label><input id="media_root" name="media_root" value="{{ old('media_root', data_get($s->provider_info, 'media_root')) }}" class="a-input" placeholder="/var/music">
                    <p class="a-help">{{ __('Putanje audio fajlova iz biblioteke dodaju se na ovaj folder. Prazno = putanje se šalju kako su upisane.') }}</p></div>
                <div class="text-xs">
                    <p class="a-label">{{ __('Poslednje preuzimanje') }}</p>
                    <p>{{ __('Pull API:') }} {{ ($p = cache('exyu:automation_last_pull')) ? \Illuminate\Support\Carbon::parse($p)->format('d.m.Y H:i') : __('nikad') }}</p>
                    <p>{{ __('Liquidsoap:') }} {{ $liquidsoapLast ? \Illuminate\Support\Carbon::parse($liquidsoapLast)->format('d.m.Y H:i') : __('nikad') }}</p>
                </div>
                <div class="sm:col-span-3 grid gap-3 lg:grid-cols-2 text-xs text-muted">
                    <div>
                        <p class="font-semibold text-cream">{{ __('Liquidsoap (request.dynamic)') }}</p>
                        <pre class="mt-1 overflow-x-auto rounded-lg bg-black/50 p-3 text-[11px] leading-relaxed">def exyu_next() =
  uri = string.trim(http.get(
    headers=[("Authorization", "Bearer TOKEN")],
    "{{ route('api.automation.liquidsoap') }}"))
  if uri == "" then null() else request.create(uri) end
end
exyu = request.dynamic(exyu_next)
radio = fallback([exyu, playlist("{{ data_get($s->provider_info, 'media_root') ?: '/var/music' }}")])</pre>
                        <p class="mt-1">{{ __('Vraća jednu stavku: prvo odobrenu želju iz reda, zatim sledeću pesmu, džingl ili ID iz generisanog rasporeda. Kada nema ničega, odgovor je prazan i Liquidsoap pušta svoju rezervnu plejlistu.') }}</p>
                    </div>
                    <div>
                        <p class="font-semibold text-cream">{{ __('Drugi playout softver (pull API)') }}</p>
                        <pre class="mt-1 overflow-x-auto rounded-lg bg-black/50 p-3 text-[11px] leading-relaxed">GET  {{ url('/api/v1/automation/requests') }}
POST {{ url('/api/v1/automation/requests') }}/&lt;id&gt;/ack   {"status":"inserted"|"played"|"failed","message":"…"}
GET  {{ url('/api/v1/automation/schedule') }}
Authorization: Bearer &lt;token&gt;</pre>
                        <p class="mt-1">{{ __('Koristi isti automation token kao Automation API. SHOUTcast nema API za medije, pa se biblioteka ne sinhronizuje automatski – putanje fajlova upisujete u pesme (ili CSV uvozom).') }}</p>
                    </div>
                </div>
            @endif
            <div class="sm:col-span-3"><button class="a-btn a-btn-primary">{{ __('Sačuvaj i proveri vezu') }}</button></div>
        </form>
    @endif
</section>

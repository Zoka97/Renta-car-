<x-admin.layout :title="__('Streaming (Icecast / SHOUTcast)')">
    <div class="grid max-w-6xl gap-6 xl:grid-cols-[1fr_380px]">
        <form method="POST" action="{{ route('admin.stream.update') }}" class="a-card grid gap-4 p-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <div class="sm:col-span-2 flex items-center gap-3">
                <span class="badge {{ ['online' => 'badge-green', 'offline' => 'badge-red'][$s->status] ?? 'badge-gray' }}">{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => 'NEPROVERENO', 'not_configured' => __('NIJE PODEŠEN')][$s->status] ?? $s->status }}</span>
                <span class="text-xs text-muted">@if ($s->last_checked_at) {{ __('Poslednja provera: :s', ['s' => $s->last_checked_at->format('d.m.Y H:i:s')]) }} @endif @if ($s->last_error) · {{ $s->last_error }} @endif</span>
            </div>
            <x-admin.field :f="['name' => 'is_enabled', 'label' => __('Stream je uključen (player na sajtu pušta ovaj stream)'), 'type' => 'checkbox']" :value="$s->is_enabled" />
            <x-admin.field :f="['name' => 'stream_type', 'label' => __('Tip servera'), 'type' => 'select', 'required' => true, 'options' => \App\Models\StreamSetting::TYPES, 'span' => '']" :value="$s->stream_type" />
            <x-admin.field :f="['name' => 'stream_format', 'label' => __('Format'), 'type' => 'select', 'options' => ['mp3' => 'MP3', 'aac' => 'AAC / AAC+', 'ogg' => 'OGG Vorbis', 'opus' => __('Opus')], 'span' => '']" :value="$s->stream_format" />
            <x-admin.field :f="['name' => 'stream_url', 'label' => 'URL streama (npr. https://stream.vasdomen.rs:8000/live)', 'type' => 'url', 'placeholder' => 'https://']" :value="$s->stream_url" />
            <x-admin.field :f="['name' => 'fallback_stream_url', 'label' => __('Rezervni stream (koristi se ako glavni ne radi)'), 'type' => 'url', 'placeholder' => 'https://']" :value="$s->fallback_stream_url" />
            <x-admin.field :f="['name' => 'metadata_url', 'label' => __('URL metapodataka (prazno = automatski: :guess)', ['guess' => $guess ?: __('nije moguće odrediti')]), 'type' => 'url']" :value="$s->metadata_url" />
            <x-admin.field :f="['name' => 'bitrate', 'label' => __('Bitrate (kbps, prikazuje se kao kvalitet)'), 'type' => 'number', 'span' => '']" :value="$s->bitrate" />
            <div></div>
            <x-admin.field :f="['name' => 'next_track_source', 'label' => __('Izvor za „sledeću pesmu“'), 'type' => 'select', 'required' => true, 'options' => \App\Models\StreamSetting::NEXT_SOURCES, 'span' => '']" :value="$s->next_track_source" />
            <x-admin.field :f="['name' => 'active_playlist_id', 'label' => __('Aktivna plejlista'), 'type' => 'select', 'options' => $playlists, 'span' => '']" :value="$s->active_playlist_id" />
            <p class="sm:col-span-2 text-xs text-muted">{{ __('Sajt nikada ne izmišlja podatke: LIVE se prikazuje samo kada server potvrdi da stream radi, a naziv pesme samo kada ga pošalje server ili automation softver. „Sledeća pesma“ se prikazuje samo iz izabranog izvora.') }}</p>
            <div class="sm:col-span-2 flex flex-wrap gap-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button></div>
        </form>
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.stream.test') }}" class="a-card p-5">
                @csrf
                <h2 class="font-display text-xl text-cream">{{ __('Test veze') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Proverava da li se stream može otvoriti i da li metadata server vraća naziv pesme.') }}</p>
                <button class="a-btn a-btn-ghost mt-3">{{ __('Testiraj sada') }}</button>
                @if ($test)
                    <div class="mt-4 space-y-2 text-sm">
                        <p>{{ __('Stream:') }} @if ($test['stream']['ok'] ?? false)<span class="badge badge-green">{{ __('OK') }}</span> {{ $test['stream']['type'] }} @else<span class="badge badge-red">{{ __('GREŠKA') }}</span> <span class="text-xs text-red-300">{{ $test['stream']['error'] ?? __('nema podataka') }}</span>@endif</p>
                        <p>{{ __('Metapodaci:') }} @if ($test['meta']['ok'] ?? false)<span class="badge {{ $test['meta']['online'] ? 'badge-green' : 'badge-orange' }}">{{ $test['meta']['online'] ? 'ONLINE' : __('server radi, izvor offline') }}</span> <span class="text-xs">{{ $test['meta']['raw'] ?? '' }} @if (isset($test['meta']['listeners'])){{ __('· slušalaca:') }} {{ $test['meta']['listeners'] }}@endif</span>@else<span class="badge badge-red">{{ __('GREŠKA') }}</span> <span class="text-xs text-red-300">{{ $test['meta']['error'] ?? '' }}</span>@endif</p>
                        @isset($test['warning'])<p class="text-xs text-amber-300">{{ $test['warning'] }}</p>@endisset
                        <p class="text-[11px] text-muted">{{ __('Test u') }} {{ $test['time'] }}</p>
                    </div>
                @endif
            </form>
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Automation API') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Softver za emitovanje (RadioBOSS, mAirList, SAM Broadcaster, ZaraRadio, AzuraCast webhook…) može slati trenutnu i sledeću pesmu:') }}</p>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-black/50 p-3 text-[11px] leading-relaxed">POST {{ route('api.automation') }}
Authorization: Bearer &lt;token&gt;
Content-Type: application/json

{"artist":"Bijelo dugme","title":"Lipe cvatu",
 "next_artist":"Parni valjak","next_title":"Jesen u meni"}</pre>
                @if ($newToken)
                    <div class="mt-3 rounded-lg border border-accent p-3"><p class="a-label">{{ __('Novi token (prikazuje se samo sada)') }}</p><code class="break-all text-sm">{{ $newToken }}</code></div>
                @endif
                <p class="mt-3 text-xs">{{ __('Token:') }} {{ $s->automation_token_hash ? __('postoji (sačuvan samo kao heš)') : __('nije generisan') }}</p>
                <form method="POST" action="{{ route('admin.stream.token') }}" class="mt-2" onsubmit="return confirm(@js(__('Generisati novi token? Postojeći prestaje da važi.')))">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Generiši novi token') }}</button></form>
                <p class="mt-2 text-[11px] text-muted">{{ __('Za „sledeću pesmu“ iz ovog API-ja izaberite izvor „Automation API“.') }}</p>
            </div>
        </div>
    </div>
    <div id="requests" class="a-card mt-6 p-5">
        @php $rs = $s->request_driver === 'none' ? 'not_connected' : ($s->request_driver_status ?: 'unknown'); @endphp
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-xl text-cream">{{ __('Slanje muzičkih želja streaming sistemu') }}</h2>
            <span class="badge {{ ['connected' => 'badge-green', 'waiting' => 'badge-orange', 'error' => 'badge-red'][$rs] ?? 'badge-gray' }}">{{ ['not_connected' => __('Not Connected'), 'connected' => __('Povezano'), 'waiting' => __('Čeka automation softver'), 'error' => __('Greška'), 'unknown' => __('Nije provereno')][$rs] ?? $rs }}</span>
        </div>
        <p class="mt-1 text-xs text-muted">{{ __('Odobrene želje (samo pesme iz baze sa odobrenim pravima za emitovanje) šalje isključivo Music Request Scheduler, nikad AI direktno. Dok veza nije podešena, želje čekaju u') }} <a class="text-accent" href="{{ route('admin.ai.queue.index') }}">{{ __('redu') }}</a> {{ __('i pušta ih urednik ručno.') }}
            @if ($s->request_driver_error)<br><span class="text-red-300">{{ $s->request_driver_error }}</span>@endif</p>
        <form method="POST" action="{{ route('admin.stream.requests') }}" class="mt-4 grid gap-4 sm:grid-cols-2" x-data="{ d: '{{ old('request_driver', $s->request_driver ?: 'none') }}' }">@csrf @method('PUT')
            <div class="sm:col-span-2">
                <label class="a-label" for="request_driver">{{ __('Način povezivanja') }}</label>
                <select id="request_driver" name="request_driver" x-model="d" class="a-input">
                    @foreach (\App\Services\Requests\RequestScheduler::DRIVERS as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach
                </select>
            </div>
            <div x-show="d === 'azuracast'" x-cloak class="sm:col-span-2 grid gap-4 sm:grid-cols-3">
                <div><label class="a-label" for="request_api_url">{{ __('URL AzuraCast servera (HTTPS)') }}</label><input id="request_api_url" name="request_api_url" value="{{ old('request_api_url', $s->request_api_url) }}" class="a-input" placeholder="{{ __('https://radio.example.com') }}"></div>
                <div><label class="a-label" for="request_station">{{ __('ID ili skraćeni naziv stanice') }}</label><input id="request_station" name="request_station" value="{{ old('request_station', $s->request_station) }}" class="a-input"></div>
                <div><label class="a-label" for="request_api_key">{{ __('API ključ') }}</label><input id="request_api_key" type="password" name="request_api_key" class="a-input" autocomplete="off" placeholder="{{ $s->request_api_key ? __('•••••••• (sačuvan, šifrovan)') : '' }}">
                    @if ($s->request_api_key)<label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="request_api_key_clear" value="1"> {{ __('Obriši ključ') }}</label>@endif</div>
                <p class="sm:col-span-3 text-xs text-muted">{{ __('Za svaku pesmu u arhivi unesite njen AzuraCast „request ID“ u polje „ID u streaming sistemu“. Integracija koristi zvanični AzuraCast API; testirajte je na svom serveru pre uključivanja AI automatike.') }}</p>
            </div>
            <div x-show="d === 'automation_pull'" x-cloak class="sm:col-span-2 text-xs text-muted">
                <p>{{ __('Kompatibilan sistem za softvere koji ne mogu da primaju zahteve: vaš automation softver (ili mala skripta uz njega) periodično preuzima spremne želje i potvrđuje ubacivanje. Koristi isti Bearer token kao Automation API iznad.') }}</p>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-black/50 p-3 text-[11px] leading-relaxed">GET  {{ url('/api/v1/automation/requests') }}
POST {{ url('/api/v1/automation/requests') }}/&lt;id&gt;/ack   {"status":"inserted"|"played"|"failed","message":"…"}
Authorization: Bearer &lt;token&gt;</pre>
            </div>
            <div class="sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj i proveri vezu') }}</button></div>
        </form>
    </div>
</x-admin.layout>

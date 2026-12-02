<x-admin.layout title="Streaming (Icecast / SHOUTcast)">
    <div class="grid max-w-6xl gap-6 xl:grid-cols-[1fr_380px]">
        <form method="POST" action="{{ route('admin.stream.update') }}" class="a-card grid gap-4 p-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <div class="sm:col-span-2 flex items-center gap-3">
                <span class="badge {{ ['online' => 'badge-green', 'offline' => 'badge-red'][$s->status] ?? 'badge-gray' }}">{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => 'NEPROVERENO', 'not_configured' => 'NIJE PODEŠEN'][$s->status] ?? $s->status }}</span>
                <span class="text-xs text-muted">@if ($s->last_checked_at) Poslednja provera: {{ $s->last_checked_at->format('d.m.Y H:i:s') }} @endif @if ($s->last_error) · {{ $s->last_error }} @endif</span>
            </div>
            <x-admin.field :f="['name' => 'is_enabled', 'label' => 'Stream je uključen (player na sajtu pušta ovaj stream)', 'type' => 'checkbox']" :value="$s->is_enabled" />
            <x-admin.field :f="['name' => 'stream_type', 'label' => 'Tip servera', 'type' => 'select', 'required' => true, 'options' => \App\Models\StreamSetting::TYPES, 'span' => '']" :value="$s->stream_type" />
            <x-admin.field :f="['name' => 'stream_format', 'label' => 'Format', 'type' => 'select', 'options' => ['mp3' => 'MP3', 'aac' => 'AAC / AAC+', 'ogg' => 'OGG Vorbis', 'opus' => 'Opus'], 'span' => '']" :value="$s->stream_format" />
            <x-admin.field :f="['name' => 'stream_url', 'label' => 'URL streama (npr. https://stream.vasdomen.rs:8000/live)', 'type' => 'url', 'placeholder' => 'https://']" :value="$s->stream_url" />
            <x-admin.field :f="['name' => 'fallback_stream_url', 'label' => 'Rezervni stream (koristi se ako glavni ne radi)', 'type' => 'url', 'placeholder' => 'https://']" :value="$s->fallback_stream_url" />
            <x-admin.field :f="['name' => 'metadata_url', 'label' => 'URL metapodataka (prazno = automatski: '.($guess ?: 'nije moguće odrediti').')', 'type' => 'url']" :value="$s->metadata_url" />
            <x-admin.field :f="['name' => 'bitrate', 'label' => 'Bitrate (kbps, prikazuje se kao kvalitet)', 'type' => 'number', 'span' => '']" :value="$s->bitrate" />
            <div></div>
            <x-admin.field :f="['name' => 'next_track_source', 'label' => 'Izvor za „sledeću pesmu“', 'type' => 'select', 'required' => true, 'options' => \App\Models\StreamSetting::NEXT_SOURCES, 'span' => '']" :value="$s->next_track_source" />
            <x-admin.field :f="['name' => 'active_playlist_id', 'label' => 'Aktivna plejlista', 'type' => 'select', 'options' => $playlists, 'span' => '']" :value="$s->active_playlist_id" />
            <p class="sm:col-span-2 text-xs text-muted">Sajt nikada ne izmišlja podatke: LIVE se prikazuje samo kada server potvrdi da stream radi, a naziv pesme samo kada ga pošalje server ili automation softver. „Sledeća pesma“ se prikazuje samo iz izabranog izvora.</p>
            <div class="sm:col-span-2 flex flex-wrap gap-2"><button class="a-btn a-btn-primary">Sačuvaj</button></div>
        </form>
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.stream.test') }}" class="a-card p-5">
                @csrf
                <h2 class="font-display text-xl text-cream">Test veze</h2>
                <p class="mt-1 text-xs text-muted">Proverava da li se stream može otvoriti i da li metadata server vraća naziv pesme.</p>
                <button class="a-btn a-btn-ghost mt-3">Testiraj sada</button>
                @if ($test)
                    <div class="mt-4 space-y-2 text-sm">
                        <p>Stream: @if ($test['stream']['ok'] ?? false)<span class="badge badge-green">OK</span> {{ $test['stream']['type'] }} @else<span class="badge badge-red">GREŠKA</span> <span class="text-xs text-red-300">{{ $test['stream']['error'] ?? 'nema podataka' }}</span>@endif</p>
                        <p>Metapodaci: @if ($test['meta']['ok'] ?? false)<span class="badge {{ $test['meta']['online'] ? 'badge-green' : 'badge-orange' }}">{{ $test['meta']['online'] ? 'ONLINE' : 'server radi, izvor offline' }}</span> <span class="text-xs">{{ $test['meta']['raw'] ?? '' }} @if (isset($test['meta']['listeners']))· slušalaca: {{ $test['meta']['listeners'] }}@endif</span>@else<span class="badge badge-red">GREŠKA</span> <span class="text-xs text-red-300">{{ $test['meta']['error'] ?? '' }}</span>@endif</p>
                        @isset($test['warning'])<p class="text-xs text-amber-300">{{ $test['warning'] }}</p>@endisset
                        <p class="text-[11px] text-muted">Test u {{ $test['time'] }}</p>
                    </div>
                @endif
            </form>
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">Automation API</h2>
                <p class="mt-1 text-xs text-muted">Softver za emitovanje (RadioBOSS, mAirList, SAM Broadcaster, ZaraRadio, AzuraCast webhook…) može slati trenutnu i sledeću pesmu:</p>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-black/50 p-3 text-[11px] leading-relaxed">POST {{ route('api.automation') }}
Authorization: Bearer &lt;token&gt;
Content-Type: application/json

{"artist":"Bijelo dugme","title":"Lipe cvatu",
 "next_artist":"Parni valjak","next_title":"Jesen u meni"}</pre>
                @if ($newToken)
                    <div class="mt-3 rounded-lg border border-accent p-3"><p class="a-label">Novi token (prikazuje se samo sada)</p><code class="break-all text-sm">{{ $newToken }}</code></div>
                @endif
                <p class="mt-3 text-xs">Token: {{ $s->automation_token_hash ? 'postoji (sačuvan samo kao heš)' : 'nije generisan' }}</p>
                <form method="POST" action="{{ route('admin.stream.token') }}" class="mt-2" onsubmit="return confirm('Generisati novi token? Postojeći prestaje da važi.')">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Generiši novi token</button></form>
                <p class="mt-2 text-[11px] text-muted">Za „sledeću pesmu“ iz ovog API-ja izaberite izvor „Automation API“.</p>
            </div>
        </div>
    </div>
</x-admin.layout>

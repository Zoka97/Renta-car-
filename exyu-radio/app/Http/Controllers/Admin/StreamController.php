<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\StreamSetting;
use App\Services\Providers\ProviderManager;
use App\Services\StreamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StreamController extends Controller
{
    public function edit(StreamService $stream)
    {
        $s = StreamSetting::current();

        return view('admin.stream.edit', [
            's' => $s,
            'guess' => $stream->guessMetadataUrl($s),
            'playlists' => Playlist::orderBy('name')->pluck('name', 'id')->all(),
            'newToken' => session('automation_token'),
            'test' => session('stream_test'),
            'library' => app(ProviderManager::class)->libraryStatus(),
            'liquidsoapLast' => Cache::get('exyu:liquidsoap_last_pull'),
        ]);
    }

    public function update(Request $request, StreamService $stream)
    {
        $data = $request->validate([
            'stream_type' => ['required', Rule::in(array_keys(StreamSetting::TYPES))],
            'stream_url' => 'nullable|url:http,https|max:255',
            'fallback_stream_url' => 'nullable|url:http,https|max:255',
            'metadata_url' => 'nullable|url:http,https|max:255',
            'stream_format' => 'nullable|in:mp3,aac,ogg,opus',
            'bitrate' => 'nullable|integer|min:8|max:1024',
            'next_track_source' => ['required', Rule::in(array_keys(StreamSetting::NEXT_SOURCES))],
            'active_playlist_id' => 'nullable|exists:playlists,id',
        ]);
        $s = StreamSetting::current();
        $s->fill($data + ['is_enabled' => $request->boolean('is_enabled')]);
        if (! $s->isConfigured()) {
            $s->status = 'not_configured';
        } elseif ($s->isDirty(['stream_url', 'metadata_url', 'stream_type', 'is_enabled'])) {
            $s->status = 'unknown';
        }
        if ($s->is_enabled && ! $s->stream_url) {
            return back()->withInput()->withErrors(['stream_url' => __('Za uključivanje unesite URL streama.')]);
        }
        $s->save();
        $stream->forgetSettings();
        Cache::forget('exyu.nowplaying');

        return back()->with('success', __('Podešavanja streama su sačuvana.'));
    }

    public function test(StreamService $stream)
    {
        $s = StreamSetting::current();
        if (! $s->stream_url) {
            return back()->with('error', __('Prvo unesite i sačuvajte URL streama.'));
        }
        $result = ['time' => now()->format('H:i:s')];
        // 1) Is the stream itself reachable?
        try {
            StreamService::assertFetchableUrl($s->stream_url);
            $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 6, 'follow_location' => 0, 'header' => "Icy-MetaData: 0\r\nUser-Agent: ExYuRadio-Check/1.0\r\n"], 'ssl' => ['verify_peer' => true]]);
            $fh = @fopen($s->stream_url, 'r', false, $ctx);
            if ($fh) {
                $meta = stream_get_meta_data($fh);
                $headers = implode("\n", $meta['wrapper_data'] ?? []);
                if (preg_match('~^HTTP/\S+\s+3\d\d~', (string) ($meta['wrapper_data'][0] ?? '')) && preg_match('/^location:\s*(\S+)/im', $headers, $loc)) {
                    fclose($fh);
                    throw new \RuntimeException(__('Stream URL preusmerava na :url – unesite konačnu adresu.', ['url' => mb_substr($loc[1], 0, 150)]));
                }
                $bytes = strlen((string) fread($fh, 4096));
                fclose($fh);
                preg_match('/content-type:\s*([^\r\n;]+)/i', $headers, $ct);
                $result['stream'] = ['ok' => $bytes > 0, 'type' => $ct[1] ?? '?', 'bytes' => $bytes];
            } else {
                $result['stream'] = ['ok' => false, 'error' => error_get_last()['message'] ?? 'Nije moguće otvoriti stream.'];
            }
        } catch (\Throwable $e) {
            $result['stream'] = ['ok' => false, 'error' => $e->getMessage()];
        }
        // 2) Metadata
        try {
            $m = $stream->fetchMetadata($s);
            $result['meta'] = ['ok' => true, 'online' => $m['online'] ?? false, 'raw' => $m['raw'] ?? null, 'listeners' => $m['listeners'] ?? null, 'bitrate' => $m['bitrate'] ?? null];
        } catch (\Throwable $e) {
            $result['meta'] = ['ok' => false, 'error' => $e->getMessage()];
        }
        if (! str_starts_with($s->stream_url, 'https://') && request()->isSecure()) {
            $result['warning'] = 'Sajt radi preko HTTPS, a stream preko HTTP – pregledači blokiraju takav zvuk (mixed content). Koristite HTTPS stream URL.';
        }
        Cache::forget('exyu.nowplaying');

        return back()->with('stream_test', $result);
    }

    public function token()
    {
        $token = 'exyu_'.Str::random(40);
        StreamSetting::current()->forceFill(['automation_token_hash' => hash('sha256', $token)])->save();

        return back()->with('automation_token', $token)->with('success', __('Novi automation token je generisan. Stari više ne važi.'));
    }

    /** Provider Manager: exactly one active provider. */
    public function provider(Request $request, ProviderManager $providers, \App\Services\Requests\RequestScheduler $scheduler)
    {
        $data = $request->validate(['provider' => ['required', Rule::in(array_keys(ProviderManager::PROVIDERS))]]);
        $providers->activate($data['provider']);
        $h = $scheduler->checkHealth();

        return redirect()->route('admin.stream.edit')->with('success', __('Aktivni provajder: :p. Stanje veze: :m', ['p' => __(ProviderManager::PROVIDERS[$data['provider']]), 'm' => $h['message']]));
    }

    /** Connection details of the active provider (AzuraCast API, or the Liquidsoap media folder). */
    public function requests(Request $request, \App\Services\Requests\RequestScheduler $scheduler)
    {
        $s = StreamSetting::current();
        $data = $request->validate([
            'request_api_url' => [Rule::requiredIf($s->provider === 'azuracast'), 'nullable', 'url:http,https', 'max:255'],
            'request_station' => [Rule::requiredIf($s->provider === 'azuracast'), 'nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'request_api_key' => 'nullable|string|max:300',
            'request_api_key_clear' => 'nullable|boolean',
            'media_root' => 'nullable|string|max:300',
        ]);
        $s->fill(collect($data)->only(['request_api_url', 'request_station'])->filter(fn ($v) => $v !== null)->all());
        $s->request_driver = ProviderManager::REQUEST_DRIVER[$s->provider ?: 'none'];
        if ($request->boolean('request_api_key_clear')) {
            $s->request_api_key = null;
        } elseif (filled($data['request_api_key'] ?? null)) {
            $s->request_api_key = \Illuminate\Support\Facades\Crypt::encryptString(trim($data['request_api_key']));
        }
        if ($request->has('media_root')) {
            $s->provider_info = array_merge((array) $s->provider_info, ['media_root' => $data['media_root'] ? rtrim($data['media_root'], '/') : null]);
        }
        $s->forceFill(['request_driver_status' => null, 'request_driver_error' => null])->save();
        \App\Support\Audit::log('stream_requests_updated', $s, sr_text('Veza za muzičke želje: :request_driver:data', ['request_driver' => $s->request_driver, 'data' => (filled($data['request_api_key'] ?? null) ? sr_text(' (novi API ključ)') : '')]));
        $h = $scheduler->checkHealth();

        return back()->with($h['state'] === 'connected' || $s->request_driver === 'none' ? 'success' : 'warning', __('Sačuvano. Stanje veze: :m', ['m' => $h['message']]));
    }

    /** AzuraCast: station/AutoDJ info, playlists and media library sync. */
    public function sync(Request $request, ProviderManager $providers)
    {
        if (! $providers->canSync()) {
            return back()->with('error', __('Sinhronizacija biblioteke postoji samo za AzuraCast (SHOUTcast nema API za medije).'));
        }
        $az = $providers->azuracast();
        try {
            $info = $az->refreshInfo();
            $playlists = $az->syncPlaylists();
            $r = $request->input('what') === 'info' ? null : $az->syncMedia();
        } catch (\Throwable $e) {
            return back()->with('error', __('Sinhronizacija nije uspela: :e', ['e' => $e->getMessage()]));
        }
        if (! $r) {
            return back()->with('success', __('Podaci o stanici osveženi: :name, plejlista: :n.', ['name' => $info['name'] ?? '—', 'n' => count($playlists)]));
        }
        \App\Support\Audit::log('provider_synced', StreamSetting::current(), sr_text('AzuraCast sinhronizacija: fajlova :files, povezano :matched, nedostaje :missing, nepoznato :unmatched', $counts = \Illuminate\Support\Arr::only($r, ['files', 'matched', 'missing', 'unmatched'])));

        return back()->with($r['missing'] ? 'warning' : 'success', __('Sinhronizacija završena: fajlova na serveru :files, povezano pesama :matched, nedostaje na serveru :missing, fajlova kojih nema u biblioteci :unmatched.', $counts));
    }
}

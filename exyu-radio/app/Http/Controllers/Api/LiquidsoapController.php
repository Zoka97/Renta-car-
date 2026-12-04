<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Services\Requests\RequestScheduler;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Liquidsoap integration for the "SHOUTcast / Icecast + playout" provider. Liquidsoap asks for the next item
 * (request.dynamic) and gets one "annotate:…:/path/file.mp3" line in plain text:
 *   1) an approved music request that is ready in the queue (marked as inserted),
 *   2) otherwise the next item of the generated schedule (song, jingle or station ID),
 *   3) otherwise HTTP 204 – Liquidsoap keeps playing its own fallback playlist. Nothing is invented.
 * Only items with a known audio file path are returned. Authenticated with the automation token (Bearer).
 */
class LiquidsoapController extends Controller
{
    public function next(Request $request, RequestScheduler $scheduler)
    {
        $s = StreamSetting::current();
        $token = (string) $request->bearerToken();
        if (! $s->automation_token_hash || $token === '' || ! hash_equals($s->automation_token_hash, hash('sha256', $token))) {
            SecurityLogger::log('automation_auth_failed', 'warning', meta: ['path' => $request->path()]);

            return response('Unauthorized', 401)->header('Content-Type', 'text/plain');
        }
        // Valid token, but another provider is active (audit 2.5.0, BUG-18): say so instead of "Unauthorized".
        if ($s->provider !== 'shoutcast') {
            return response('Provider mismatch: Liquidsoap pull API works only when the music request provider is "SHOUTcast / Icecast + Liquidsoap" (Admin > Streaming provajderi).', 409)->header('Content-Type', 'text/plain');
        }
        Cache::put('exyu:liquidsoap_last_pull', now()->toIso8601String(), now()->addDay());
        $root = rtrim((string) data_get($s->provider_info, 'media_root', ''), '/');

        // 1) Music requests first.
        $item = RequestQueueItem::with('track.artist')->where('status', 'ready')->whereHas('track', fn ($q) => $q->whereNotNull('audio_path'))
            ->orderByDesc('priority')->orderBy('id')->first();
        if ($item) {
            $item->update(['status' => 'sent', 'sent_at' => now()]);
            $scheduler->ack($item, 'inserted');

            return $this->line($root, $item->track->audio_path, ['title' => $item->track->title, 'artist' => $item->track->artist?->name, 'exyu_code' => $item->track->code, 'exyu_request' => (string) $item->id]);
        }

        // 2) Generated schedule: the next item after the last one served.
        $last = Cache::get('exyu:liquidsoap_last_at');
        $next = PlaylistTrack::with('track.artist', 'jingle')
            ->whereIn('playlist_id', Playlist::generated()->where('ends_at', '>', now())->select('id'))
            ->where('scheduled_at', '>=', now()->subMinutes(15))
            ->when($last, fn ($q) => $q->where(fn ($w) => $w->where('scheduled_at', '>', $last['at'])->orWhere(fn ($x) => $x->where('scheduled_at', $last['at'])->where('id', '>', $last['id']))))
            ->where(fn ($q) => $q->whereHas('track', fn ($t) => $t->whereNotNull('audio_path'))->orWhereHas('jingle', fn ($j) => $j->whereNotNull('audio_path')))
            ->orderBy('scheduled_at')->orderBy('id')->first();
        if (! $next) {
            return response('', 204);
        }
        Cache::put('exyu:liquidsoap_last_at', ['at' => $next->scheduled_at->toDateTimeString(), 'id' => $next->id], now()->addDay());
        if ($next->jingle) {
            return $this->line($root, $next->jingle->audio_path, ['title' => $next->jingle->name, 'exyu_type' => $next->jingle->type]);
        }

        return $this->line($root, $next->track->audio_path, ['title' => $next->track->title, 'artist' => $next->track->artist?->name, 'exyu_code' => $next->track->code]);
    }

    private function line(string $root, string $path, array $meta)
    {
        $file = str_starts_with($path, '/') || preg_match('#^[a-z]+://#i', $path) || $root === '' ? $path : $root.'/'.ltrim($path, '/');
        $ann = collect($meta)->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v, $k) => $k.'="'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', ' ', ' '], (string) $v).'"')->implode(',');

        return response('annotate:'.$ann.':'.$file, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

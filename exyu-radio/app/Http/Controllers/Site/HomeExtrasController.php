<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MusicRequest;
use App\Models\Track;
use App\Services\ChartService;
use App\Services\StreamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** 2.8.0: small JSON endpoints used by the homepage (♥ for the playing song, status of the listener's own request). */
class HomeExtrasController extends Controller
{
    /** ♥ on the song that is playing now (or just finished) = one Top lista vote, with the chart's weekly limits. */
    public function like(Request $request, StreamService $stream, ChartService $chart): JsonResponse
    {
        abort_unless(module_enabled('chart'), 404);
        $id = (int) $request->input('track_id');
        $np = $stream->nowPlaying();
        $recent = collect([$np['current']['track_id'] ?? null])
            ->concat(collect($np['history'] ?? [])->take(3)->pluck('track_id'))->filter()->map(fn ($v) => (int) $v);
        if (! $id || ! $recent->contains($id) || ! ($track = Track::find($id))) {
            return response()->json(['ok' => false, 'message' => __('Ova pesma trenutno ne svira.')], 422);
        }
        if (! $request->cookie('exyu_voter')) {
            cookie()->queue(cookie('exyu_voter', bin2hex(random_bytes(16)), 60 * 24 * 365));
        }
        $res = $chart->vote($track, $request, auth('listener')->user());

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /** Status of a request the visitor sent (the browser keeps only the public token of its own requests). */
    public function requestStatus(string $token): JsonResponse
    {
        $req = MusicRequest::where('public_token', $token)->firstOrFail();

        return response()->json([
            'stage' => $req->stage(),
            'label' => $req->stageLabel(),
            'track_id' => $req->track_id,
            'song' => trim($req->artist_name.' – '.$req->track_title, ' –'),
        ])->header('Cache-Control', 'no-store');
    }
}

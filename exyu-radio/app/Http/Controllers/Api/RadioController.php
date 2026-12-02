<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StreamSetting;
use App\Services\StreamService;
use Illuminate\Http\Request;

class RadioController extends Controller
{
    /** Real-time now playing / next / history. Never returns invented data. */
    public function nowPlaying(StreamService $stream)
    {
        return response()->json($stream->nowPlaying())->header('Cache-Control', 'no-store');
    }

    public function history(Request $request, StreamService $stream)
    {
        $limit = min(100, max(1, $request->integer('limit', 20)));

        return response()->json(['data' => $stream->history($limit)]);
    }

    /**
     * Push endpoint for radio automation software.
     * POST /api/v1/automation/now-playing  (Authorization: Bearer <automation token>)
     * Body: artist, title (or raw "Artist - Title"), next_artist, next_title
     */
    public function automation(Request $request, StreamService $stream)
    {
        $s = StreamSetting::current();
        $token = (string) $request->bearerToken() ?: (string) $request->input('token');
        if (! $s->automation_token_hash || ! $token || ! hash_equals($s->automation_token_hash, hash('sha256', $token))) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        $data = $request->validate([
            'artist' => 'nullable|string|max:150', 'title' => 'nullable|string|max:200', 'raw' => 'nullable|string|max:300',
            'next_artist' => 'nullable|string|max:150', 'next_title' => 'nullable|string|max:200',
        ]);
        if (empty($data['title']) && empty($data['raw'])) {
            return response()->json(['ok' => false, 'error' => 'title or raw is required'], 422);
        }
        $stream->automationPush($data);

        return response()->json(['ok' => true]);
    }
}

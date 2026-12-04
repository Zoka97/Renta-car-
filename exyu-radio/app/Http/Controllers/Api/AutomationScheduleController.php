<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StreamSetting;
use App\Services\Automation\PlaylistGenerator;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Generated schedule for playout software (Radio Automation module). Bearer automation token from Admin → Streaming. */
class AutomationScheduleController extends Controller
{
    public function __invoke(Request $request, PlaylistGenerator $gen)
    {
        $s = StreamSetting::current();
        $token = (string) $request->bearerToken();
        if (! $s->automation_token_hash || $token === '' || ! hash_equals($s->automation_token_hash, hash('sha256', $token))) {
            SecurityLogger::log('automation_auth_failed', 'warning', meta: ['path' => $request->path()]);

            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        $request->validate(['from' => 'nullable|date', 'limit' => 'nullable|integer|min:1|max:500']);
        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : now();

        return response()->json(['ok' => true, 'from' => $from->toIso8601String()] + $gen->upcoming($from, (int) $request->query('limit', 20)));
    }
}

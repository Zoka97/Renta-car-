<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Services\Requests\RequestScheduler;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;

/**
 * Pull API for radio automation / playout software (driver "automation_pull").
 * Authenticated with the automation token (Bearer) from Admin → Streaming; HTTPS recommended.
 */
class AutomationRequestController extends Controller
{
    private function authorized(Request $request): bool
    {
        $s = StreamSetting::current();
        $token = (string) $request->bearerToken();
        $ok = $s->request_driver === 'automation_pull' && $s->automation_token_hash && $token !== '' && hash_equals($s->automation_token_hash, hash('sha256', $token));
        if (! $ok) {
            SecurityLogger::log('automation_auth_failed', 'warning', meta: ['path' => $request->path()]);
        }

        return $ok;
    }

    public function index(Request $request, RequestScheduler $scheduler)
    {
        if (! $this->authorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        $limit = max(1, min(20, (int) $request->query('limit', 5)));

        return response()->json(['ok' => true, 'items' => $scheduler->pull($limit)]);
    }

    public function ack(Request $request, RequestScheduler $scheduler, int $id)
    {
        if (! $this->authorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        $data = $request->validate(['status' => 'required|in:inserted,failed,played', 'message' => 'nullable|string|max:300']);
        $item = RequestQueueItem::whereIn('status', ['sent', 'confirmed'])->find($id);
        if (! $item) {
            return response()->json(['ok' => false, 'error' => 'Unknown or closed item'], 404);
        }
        $scheduler->ack($item, $data['status'], $data['message'] ?? null);

        return response()->json(['ok' => true, 'status' => $item->fresh()->status]);
    }
}

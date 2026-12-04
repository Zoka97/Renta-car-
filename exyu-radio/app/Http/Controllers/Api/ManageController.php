<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use Illuminate\Http\Request;

/** Token-authenticated management API (e.g. a future moderator mobile app). */
class ManageController extends Controller
{
    public function me(Request $r)
    {
        return ['id' => $r->user()->id, 'name' => $r->user()->name, 'roles' => $r->user()->roles->pluck('name'), 'abilities' => $r->user()->currentAccessToken()?->abilities];
    }

    private function authorizeAbility(Request $r, string $perm): void
    {
        abort_unless($r->user()->hasPermission($perm) && $r->user()->tokenCan($perm), 403);
    }

    public function pending(Request $r)
    {
        $out = [];
        if ($r->user()->hasPermission('messages.moderate') && $r->user()->tokenCan('messages.moderate')) {
            $out['messages'] = ListenerMessage::pending()->latest()->take(50)->get(['id', 'type', 'name', 'city', 'country', 'dedicated_to', 'message', 'is_flagged', 'flag_reason', 'created_at']);
        }
        if ($r->user()->hasPermission('requests.moderate') && $r->user()->tokenCan('requests.moderate')) {
            $out['requests'] = MusicRequest::pending()->latest()->take(50)->get(['id', 'name', 'city', 'artist_name', 'track_title', 'dedicated_to', 'message', 'is_flagged', 'created_at']);
        }

        return $out;
    }

    public function moderate(Request $r, string $type, int $id)
    {
        $data = $r->validate(['status' => 'required|in:approved,rejected,archived,pending', 'note' => 'nullable|string|max:255']);
        $perm = $type === 'requests' ? 'requests.moderate' : 'messages.moderate';
        $this->authorizeAbility($r, $perm);
        $item = $type === 'requests' ? MusicRequest::findOrFail($id) : ListenerMessage::findOrFail($id);
        $item->moderate($data['status'], $r->user(), $data['note'] ?? null, 'api');

        return ['ok' => true, 'status' => $item->status] + ($item instanceof MusicRequest && $item->queueResult ? ['queue' => $item->queueResult] : []);
    }
}

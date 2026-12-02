<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListenerMessage;
use App\Models\ModerationLog;
use App\Models\MusicRequest;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function index(string $type)
    {
        abort_unless(auth()->user()->hasPermission($type === 'messages' ? 'messages.moderate' : 'requests.moderate'), 403);

        return view('admin.moderation.index', ['type' => $type]);
    }

    public function log(Request $request)
    {
        $u = $request->user();
        abort_unless($u->hasPermission('messages.moderate') || $u->hasPermission('requests.moderate'), 403);
        $types = array_filter([
            $u->hasPermission('messages.moderate') ? (new ListenerMessage)->getMorphClass() : null,
            $u->hasPermission('requests.moderate') ? (new MusicRequest)->getMorphClass() : null,
        ]);
        $logs = ModerationLog::with('user')->whereIn('moderatable_type', $types)
            ->when($request->query('user'), fn ($q, $id) => $q->where('user_id', $id))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.moderation.log', ['logs' => $logs]);
    }
}

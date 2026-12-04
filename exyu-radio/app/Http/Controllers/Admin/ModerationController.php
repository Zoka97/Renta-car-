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

    /** Moderation Queue: everything waiting for a human (messages, requests, AI escalations), oldest first – built for phones too. */
    public function queue(Request $request)
    {
        $u = $request->user();
        abort_unless($u->hasPermission('messages.moderate') || $u->hasPermission('requests.moderate'), 403);
        $items = collect();
        if ($u->hasPermission('messages.moderate')) {
            $items = $items->merge(ListenerMessage::pending()->oldest('id')->limit(30)->get()->map(fn ($m) => ['type' => 'messages', 'model' => $m]));
        }
        if ($u->hasPermission('requests.moderate') && module_enabled('requests')) {
            $items = $items->merge(MusicRequest::pending()->oldest('id')->limit(30)->get()->map(fn ($m) => ['type' => 'requests', 'model' => $m]));
        }
        $items = $items->sortBy([fn ($a, $b) => $b['model']->is_flagged <=> $a['model']->is_flagged, fn ($a, $b) => $a['model']->created_at <=> $b['model']->created_at])->values();
        $escalations = module_enabled('ai') && ($u->hasPermission('ai.moderation') || $u->hasPermission('ai.manage'))
            ? \App\Models\AiDecision::where('decision', 'escalate')->whereNull('overridden_at')->where('created_at', '>=', now()->subDays(7))->count() : null;

        return view('admin.moderation.queue', [
            'items' => $items, 'escalations' => $escalations,
            'counts' => ['messages' => $u->hasPermission('messages.moderate') ? ListenerMessage::pending()->count() : null, 'requests' => $u->hasPermission('requests.moderate') ? MusicRequest::pending()->count() : null],
        ]);
    }

    /** One-tap approve / reject from the queue (same rules and log as the full moderation screen). */
    public function quick(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, ['messages', 'requests'], true), 404);
        abort_unless($request->user()->hasPermission($type === 'messages' ? 'messages.moderate' : 'requests.moderate'), 403);
        $data = $request->validate(['status' => 'required|in:approved,rejected,archived']);
        $item = ($type === 'messages' ? ListenerMessage::class : MusicRequest::class)::findOrFail($id);
        $item->moderate($data['status'], $request->user());
        $queued = $item instanceof MusicRequest && $item->queueResult ? ' '.__(MusicRequest::QUEUE_RESULTS[$item->queueResult]) : '';

        return back()->with('success', ($type === 'messages' ? 'Poruka' : 'Želja').': '.(ListenerMessage::STATUSES[$data['status']] ?? $data['status']).'.'.$queued);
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

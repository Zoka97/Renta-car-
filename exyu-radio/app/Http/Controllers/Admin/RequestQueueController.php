<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MusicRequest;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Services\Requests\RequestScheduler;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Admin → AI agenti → Red za emitovanje (Music Request Scheduler). */
class RequestQueueController extends Controller
{
    public function index(Request $request, RequestScheduler $scheduler)
    {
        $status = $request->input('status', 'open');
        $items = RequestQueueItem::with('track.artist', 'request')
            ->when($status === 'open', fn ($q) => $q->open())
            ->when(! in_array($status, ['open', 'all'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('priority')->orderBy('id')->paginate(40)->withQueryString();
        $stream = StreamSetting::current();

        return view('admin.ai.queue', [
            'items' => $items, 'status' => $status, 'driver' => $scheduler->driver($stream), 'stream' => $stream,
            'drivers' => RequestScheduler::DRIVERS, 'withinHours' => $scheduler->withinHours(),
            'lastPull' => cache('exyu:automation_last_pull'),
        ]);
    }

    /** Manual add by a moderator – the same hard rights check applies. */
    public function store(Request $request)
    {
        $data = $request->validate(['track_id' => 'required|integer|exists:tracks,id', 'priority' => 'nullable|integer|min:-10|max:10', 'music_request_id' => 'nullable|integer|exists:music_requests,id']);
        $track = Track::findOrFail($data['track_id']);
        // Optional link to a listener request, so the listener sees "U redu čekanja" and later "Emitovan".
        $musicRequest = ! empty($data['music_request_id']) ? MusicRequest::findOrFail($data['music_request_id']) : null;
        try {
            $item = RequestQueueItem::enqueue($track, $musicRequest, (int) ($data['priority'] ?? 0), $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($musicRequest) {
            $musicRequest->forceFill(['track_id' => $track->id, 'processing_status' => 'queued', 'reply_key' => 'accepted'])->save();
            if ($musicRequest->status !== 'approved') {
                $musicRequest->moderate('approved', $request->user(), 'Ručno: dodato u red', 'queue');
            }
        }
        Audit::log('request_queue_added', $item, sr_text('Ručno dodato u red: :title', ['title' => $track->title]));

        return back()->with('success', __('Pesma je dodata u red.'));
    }

    public function update(Request $request, RequestQueueItem $item, RequestScheduler $scheduler)
    {
        $request->validate(['action' => 'required|in:cancel,retry,priority,played', 'priority' => 'nullable|integer|min:-10|max:10']);
        $action = $request->input('action');
        $old = $item->status;
        switch ($action) {
            case 'cancel':
                abort_unless(in_array($item->status, RequestQueueItem::OPEN, true), 422);
                $item->update(['status' => 'cancelled', 'last_error' => 'Otkazao moderator']);
                $scheduler->updateRequest($item, 'cancelled');
                break;
            case 'retry':
                abort_unless(in_array($item->status, ['failed', 'expired', 'cancelled'], true), 422);
                if (! RequestQueueItem::trackIsBroadcastable($item->track)) {
                    return back()->with('error', __('Pesma više nema odobrena prava za emitovanje.'));
                }
                $item->update(['status' => 'queued', 'attempts' => 0, 'last_error' => null, 'not_before' => null]);
                break;
            case 'priority':
                $item->update(['priority' => (int) $request->input('priority', 0)]);
                break;
            case 'played':
                abort_unless(in_array($item->status, ['sent', 'confirmed', 'ready'], true), 422);
                $item->update(['status' => 'played', 'played_at' => now()]);
                $scheduler->updateRequest($item, 'played');
                break;
        }
        Audit::log('request_queue_'.$action, $item, sr_text('Red za emitovanje #:id: :action (:old → :status)', ['id' => $item->id, 'action' => $action, 'old' => $old, 'status' => $item->status]));

        return back()->with('success', __('Stavka reda je ažurirana.'));
    }

    public function health(RequestScheduler $scheduler)
    {
        $h = $scheduler->checkHealth();

        return back()->with($h['state'] === 'connected' ? 'success' : 'warning', 'Streaming veza: '.$h['message']);
    }
}

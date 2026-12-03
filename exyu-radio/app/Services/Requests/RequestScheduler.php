<?php

namespace App\Services\Requests;

use App\Models\AiAgent;
use App\Models\MusicRequest;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Models\TrackHistory;
use App\Notifications\AiAgentAlert;
use App\Services\Requests\Drivers\AutomationPullDriver;
use App\Services\Requests\Drivers\AzuraCastDriver;
use App\Services\Requests\Drivers\NullDriver;
use App\Services\Requests\Drivers\RequestDriver;

/**
 * Music Request Scheduler – deterministic code (no AI). Checks broadcast rights, schedule,
 * priorities and repeat/artist-separation rules, then hands songs to the streaming system through
 * the configured, authenticated driver, verifies insertion and updates the listener's status.
 */
class RequestScheduler
{
    public const DRIVERS = ['none' => 'Nije povezano (Not Connected)', 'automation_pull' => 'Automation softver preuzima red (pull API)', 'azuracast' => 'AzuraCast API'];

    public function driver(?StreamSetting $s = null): RequestDriver
    {
        $s ??= StreamSetting::current();

        return match ($s->request_driver) {
            'automation_pull' => new AutomationPullDriver,
            'azuracast' => new AzuraCastDriver($s),
            default => new NullDriver,
        };
    }

    public function checkHealth(): array
    {
        $s = StreamSetting::current();
        $h = $this->driver($s)->health();
        $s->forceFill(['request_driver_status' => $h['state'], 'request_driver_error' => $h['state'] === 'error' ? mb_substr($h['message'], 0, 490) : null, 'request_driver_checked_at' => now()])->save();

        return $h;
    }

    private function rules(): AiAgent
    {
        return AiAgent::for(AiAgent::MODERATOR);
    }

    public function withinHours(?AiAgent $a = null): bool
    {
        $a ??= $this->rules();
        $from = (int) $a->cfg('hours_from', 0);
        $to = (int) $a->cfg('hours_to', 24);
        $h = now()->hour;

        return $from <= $to ? ($h >= $from && $h < $to) : ($h >= $from || $h < $to);
    }

    /** Runs every minute from the Laravel scheduler. Returns a short report. */
    public function tick(): array
    {
        $agent = $this->rules();
        $report = ['expired' => 0, 'sent' => 0, 'postponed' => 0, 'failed' => 0, 'played' => 0, 'confirmed' => 0];
        if (is_staging()) {
            return $report; // a test copy never sends requests to the real streaming server
        }

        // 1) Expire stale items.
        $expiry = now()->subHours((int) $agent->cfg('request_expiry_hours', 6));
        foreach (RequestQueueItem::whereIn('status', ['queued', 'ready'])->where('created_at', '<', $expiry)->get() as $item) {
            $item->update(['status' => 'expired']);
            $this->updateRequest($item, 'expired');
            $report['expired']++;
        }

        // 2) Detect broadcast of sent/confirmed items from the real track history.
        foreach (RequestQueueItem::whereIn('status', ['ready', 'sent', 'confirmed'])->get() as $item) {
            $since = $item->sent_at ?? $item->created_at;
            if (TrackHistory::where('track_id', $item->track_id)->where('played_at', '>=', $since)->exists()) {
                $item->update(['status' => 'played', 'played_at' => now()]);
                $this->updateRequest($item, 'played');
                $item->request?->markFulfilled(null);
                $report['played']++;
            }
        }

        $driver = $this->driver();

        // 3) Verify sent items when the driver can.
        foreach (RequestQueueItem::where('status', 'sent')->where('driver', $driver->key())->get() as $item) {
            if ($driver->verify($item) === true) {
                $item->update(['status' => 'confirmed', 'confirmed_at' => now()]);
                $this->updateRequest($item, 'confirmed');
                $report['confirmed']++;
            }
        }

        // 4) Dispatch queued items – paused by the agent's kill switch or when nothing is connected.
        if ($driver->key() === 'none' || $agent->killed_at || ! $this->withinHours($agent)) {
            return $report;
        }
        $perHour = (int) $agent->cfg('max_sent_per_hour', 6);
        $sentLastHour = RequestQueueItem::whereNotNull('sent_at')->where('sent_at', '>=', now()->subHour())->count();
        $items = RequestQueueItem::with('track.artist', 'request')->where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('not_before')->orWhere('not_before', '<=', now()))
            ->orderByDesc('priority')->orderBy('id')->limit(20)->get();

        foreach ($items as $item) {
            if ($sentLastHour >= $perHour) {
                break;
            }
            if (! $item->track || ! RequestQueueItem::trackIsBroadcastable($item->track)) {
                $item->update(['status' => 'cancelled', 'last_error' => 'Pesma više nema prava za emitovanje.']);
                $this->updateRequest($item, 'unavailable');

                continue;
            }
            if ($wait = $this->ruleDelay($item, $agent)) {
                $item->update(['not_before' => now()->addMinutes($wait)]);
                $report['postponed']++;

                continue;
            }
            $res = $driver->submit($item);
            if ($res['ok'] ?? false) {
                $status = $res['status'] ?? 'sent';
                $item->update(['status' => $status, 'driver' => $driver->key(), 'sent_at' => now(), 'external_id' => $res['external_id'] ?? $item->external_id, 'last_error' => null, 'attempts' => $item->attempts + 1]);
                if ($status === 'sent') {
                    $this->updateRequest($item, 'sent');
                }
                $sentLastHour++;
                $report['sent']++;
            } else {
                $attempts = $item->attempts + 1;
                $failed = $attempts >= 3;
                $item->update(['attempts' => $attempts, 'last_error' => mb_substr((string) ($res['error'] ?? 'Greška'), 0, 490), 'status' => $failed ? 'failed' : 'queued', 'not_before' => now()->addMinutes(5 * $attempts)]);
                if ($failed) {
                    $this->updateRequest($item, 'failed');
                    AiAgentAlert::send($agent, 'errors', 'Slanje muzičke želje nije uspelo', ($item->track?->label() ?? '').': '.$item->last_error, route('admin.ai.queue.index'), 'ai.moderation');
                    $report['failed']++;
                }
            }
        }

        return $report;
    }

    /** Minutes to wait because of repeat / artist-separation rules (0 = can go now). */
    public function ruleDelay(RequestQueueItem $item, AiAgent $agent): int
    {
        $repeat = (int) $agent->cfg('repeat_minutes', 180);
        $sep = (int) $agent->cfg('artist_separation_minutes', 30);
        $lastPlayed = TrackHistory::where('track_id', $item->track_id)->max('played_at');
        if ($repeat && $lastPlayed && now()->diffInMinutes($lastPlayed, true) < $repeat) {
            return max(5, $repeat - (int) now()->diffInMinutes($lastPlayed, true));
        }
        if ($sep && $item->track?->artist_id) {
            $recent = RequestQueueItem::whereIn('status', ['ready', 'sent', 'confirmed', 'played'])->where('sent_at', '>=', now()->subMinutes($sep))
                ->whereHas('track', fn ($q) => $q->where('artist_id', $item->track->artist_id))->max('sent_at');
            if ($recent) {
                return max(5, $sep - (int) now()->diffInMinutes($recent, true));
            }
        }

        return 0;
    }

    public function updateRequest(RequestQueueItem $item, string $status): void
    {
        $req = $item->request;
        if (! $req instanceof MusicRequest) {
            return;
        }
        $req->forceFill(['processing_status' => $status, 'reply_key' => $status])->save();
    }

    // ------------------------------------------------------------ automation pull API

    /** Items available to the automation software; marks them as sent. */
    public function pull(int $limit = 5): array
    {
        cache()->put('exyu:automation_last_pull', now()->toIso8601String(), now()->addDay());
        $items = RequestQueueItem::with('track.artist', 'track.album', 'request')->where('status', 'ready')->orderByDesc('priority')->orderBy('id')->limit($limit)->get();
        $out = [];
        foreach ($items as $item) {
            $item->update(['status' => 'sent', 'sent_at' => now()]);
            $this->updateRequest($item, 'sent');
            $out[] = [
                'id' => $item->id, 'track_id' => $item->track_id, 'external_id' => $item->track?->external_id,
                'artist' => $item->track?->artist?->name, 'title' => $item->track?->title, 'album' => $item->track?->album?->title,
                'duration_seconds' => $item->track?->duration_seconds, 'priority' => $item->priority,
                'requested_by' => $item->request ? mb_substr($item->request->name, 0, 40) : null,
                'dedicated_to' => $item->request?->status === 'approved' ? $item->request->dedicated_to : null,
            ];
        }

        return $out;
    }

    public function ack(RequestQueueItem $item, string $status, ?string $message = null): void
    {
        match ($status) {
            'inserted' => $item->update(['status' => 'confirmed', 'confirmed_at' => now(), 'last_error' => null]),
            'played' => $item->update(['status' => 'played', 'played_at' => now()]),
            default => $item->update(['status' => 'failed', 'last_error' => mb_substr((string) $message ?: 'Automation softver je prijavio grešku.', 0, 490)]),
        };
        $map = ['inserted' => 'confirmed', 'played' => 'played'];
        $this->updateRequest($item, $map[$status] ?? 'failed');
        if ($status === 'played') {
            $item->request?->markFulfilled(null);
        }
    }
}

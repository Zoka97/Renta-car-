<?php

namespace App\Services\Requests\Drivers;

use App\Models\RequestQueueItem;
use App\Models\StreamSetting;

/**
 * Compatible automation interface: the station's playout/automation software polls
 * GET /api/v1/automation/requests (Bearer automation token), inserts the songs itself and
 * reports back with POST /api/v1/automation/requests/{id}/ack. Nothing is pushed blindly.
 */
class AutomationPullDriver implements RequestDriver
{
    public function key(): string
    {
        return 'automation_pull';
    }

    public function label(): string
    {
        return 'Automation softver (pull API)';
    }

    public function health(): array
    {
        if (! StreamSetting::current()->automation_token_hash) {
            return ['state' => 'not_connected', 'message' => __('Automation token nije generisan (Streaming podešavanja).')];
        }
        $last = cache('exyu:automation_last_pull');
        if (! $last || \Illuminate\Support\Carbon::parse($last)->diffInMinutes(now(), true) > 10) {
            return ['state' => 'waiting', 'message' => __('Čeka se da automation softver preuzme red:last.', ['last' => ($last ? __(' (poslednje preuzimanje: :last)', ['last' => \Illuminate\Support\Carbon::parse($last)->format('d.m.Y H:i')]) : __(' – još nije se povezao'))])];
        }

        return ['state' => 'connected', 'message' => __('Automation softver redovno preuzima red.')];
    }

    public function submit(RequestQueueItem $item): array
    {
        return ['ok' => true, 'status' => 'ready'];
    }

    public function verify(RequestQueueItem $item): ?bool
    {
        return $item->status === 'confirmed' ? true : null;
    }
}

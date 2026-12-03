<?php

namespace App\Services\Requests\Drivers;

use App\Models\RequestQueueItem;

/** No streaming integration configured: approved requests wait in the queue ("Not Connected"). */
class NullDriver implements RequestDriver
{
    public function key(): string
    {
        return 'none';
    }

    public function label(): string
    {
        return 'Nije povezano (Not Connected)';
    }

    public function health(): array
    {
        return ['state' => 'not_connected', 'message' => 'Streaming server nije povezan – odobrene želje čekaju u redu i emituju se ručno.'];
    }

    public function submit(RequestQueueItem $item): array
    {
        return ['ok' => false, 'error' => 'Not Connected'];
    }

    public function verify(RequestQueueItem $item): ?bool
    {
        return null;
    }
}

<?php

namespace App\Services\Requests\Drivers;

use App\Models\RequestQueueItem;

/**
 * Interface to the playout / streaming system. Only the Music Request Scheduler calls drivers –
 * AI agents never do. Every driver authenticates to the streaming side.
 */
interface RequestDriver
{
    public function key(): string;

    public function label(): string;

    /** @return array{state: string, message: string} state: not_connected|waiting|connected|error */
    public function health(): array;

    /** @return array{ok: bool, status?: string, external_id?: ?string, error?: ?string} */
    public function submit(RequestQueueItem $item): array;

    /** Confirms the item is really in the streaming queue; null = cannot be verified by this driver. */
    public function verify(RequestQueueItem $item): ?bool;
}

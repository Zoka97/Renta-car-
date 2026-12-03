<?php

namespace Tests\Support;

use App\Services\Ai\AiException;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiRequest;
use App\Services\Ai\AiResponse;

/** Test double: returns queued responses and records every request. Never calls the network. */
class FakeAiGateway implements AiGateway
{
    /** @var array<int, AiResponse|AiException> */
    public array $queue = [];

    /** @var AiRequest[] */
    public array $requests = [];

    public bool $isConfigured = true;

    public function configured(): bool
    {
        return $this->isConfigured;
    }

    public function push(AiResponse|AiException $r): static
    {
        $this->queue[] = $r;

        return $this;
    }

    public function json(array $json, array $sources = []): static
    {
        return $this->push(new AiResponse(json_encode($json), $json, $sources, 100, 50, 0, 'end_turn', 'fake-model'));
    }

    public function text(string $text, array $sources = [], int $searches = 0): static
    {
        return $this->push(new AiResponse($text, null, $sources, 1000, 500, $searches, 'end_turn', 'fake-model'));
    }

    public function send(AiRequest $request): AiResponse
    {
        $this->requests[] = $request;
        $next = array_shift($this->queue);
        if ($next === null) {
            throw new AiException('Fake gateway: no response queued.', 'test');
        }
        if ($next instanceof AiException) {
            throw $next;
        }

        return $next;
    }
}

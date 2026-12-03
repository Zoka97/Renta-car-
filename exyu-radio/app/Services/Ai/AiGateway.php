<?php

namespace App\Services\Ai;

interface AiGateway
{
    /** API key present and the provider is usable. */
    public function configured(): bool;

    /** @throws AiException */
    public function send(AiRequest $request): AiResponse;
}

<?php

namespace App\Services\Ai;

use RuntimeException;

class AiException extends RuntimeException
{
    public function __construct(string $message, public readonly string $kind = 'error', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}

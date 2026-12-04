<?php

namespace App\Services\Ai;

final class AiResponse
{
    /**
     * @param  array<int,array{url:string,title:string,cited:?string}>  $sources  URLs actually returned by the web search tool
     */
    public function __construct(
        public string $text,
        public ?array $json = null,
        public array $sources = [],
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public int $webSearches = 0,
        public ?string $stopReason = null,
        public ?string $model = null,
    ) {}
}

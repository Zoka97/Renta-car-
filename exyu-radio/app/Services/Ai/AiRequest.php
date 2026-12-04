<?php

namespace App\Services\Ai;

/** One call to the language model. Output is always data – the model is never given tools that change the site. */
final class AiRequest
{
    public function __construct(
        public string $model,
        public string $system,
        public string $prompt,
        public int $maxTokens = 8000,
        public ?int $webSearches = null,      // server-side web search with max N uses (source verification)
        public ?array $jsonSchema = null,     // structured output schema
        public string $effort = 'medium',
        public array $images = [],            // [['media_type' => 'image/webp', 'data' => base64]] – read-only input (ALT suggestions)
    ) {}
}

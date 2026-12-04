<?php

namespace App\Services\Ai;

use App\Models\AiAgent;

/**
 * Writing style of the AI writers (2.6.0): professional, relaxed, or chosen by the AI for each topic.
 * The style changes only the tone – the fact rules (no invented facts, quotes or numbers) stay the same in every style.
 */
final class WritingStyle
{
    public const OPTIONS = [
        'auto' => 'AI bira stil prema temi',
        'professional' => 'Profesionalno (novinski, odmereno)',
        'relaxed' => 'Opušteno (kao radijski voditelj ili kolumnista)',
    ];

    public static function of(AiAgent $agent): string
    {
        $s = (string) $agent->cfg('writing_style', 'auto');

        return isset(self::OPTIONS[$s]) ? $s : 'auto';
    }

    /** Instruction appended to the writing prompt. */
    public static function instruction(string $style): string
    {
        $rules = ' The style never changes the facts: no invented facts, quotes, numbers or anecdotes, and anything unconfirmed is still marked as unconfirmed.';

        return 'WRITING STYLE: '.match ($style) {
            'professional' => 'professional magazine journalism – clear, measured, precise; no slang, no exclamation marks; a strong first paragraph with the most important information.',
            'relaxed' => 'relaxed and warm, like a real radio host or columnist talking to listeners who love this music – lively verbs, a bit of humour and nostalgia, short paragraphs, speaking to the reader directly ("sećate se…", "you may remember…"), but never vulgar or disrespectful.',
            default => 'choose the tone that fits the topic, like an experienced journalist would: relaxed, warm and conversational (radio-host voice, a little humour and nostalgia) for anecdotes, anniversaries of hits, fun stories and lists; professional and measured for news, history, deaths, serious or sensitive subjects. Keep one tone through the whole article.',
        }.$rules;
    }
}

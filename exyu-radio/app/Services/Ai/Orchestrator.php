<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\User;
use App\Support\Settings;
use App\Support\Audit;
use App\Support\SecurityLogger;

/**
 * AI Orchestration & Safety: the guard rails shared by all agents in one place –
 * global kill switch, global rate limit, automatic pause after consecutive errors, error overview.
 * Per-agent limits (daily requests, monthly budget, mode, permissions) stay on the agents themselves.
 */
class Orchestrator
{
    public static function ratePerMinute(): int
    {
        return max(0, (int) setting('ai.rate_per_minute', 20));
    }

    public static function maxConsecutiveErrors(): int
    {
        return max(0, (int) setting('ai.max_consecutive_errors', 5));
    }

    /** AI tasks started by all agents in the last minute (only runs that reached the AI). */
    public function lastMinute(): int
    {
        return AiRun::where('created_at', '>=', now()->subMinute())->where('model', '!=', '')->count();
    }

    public function rateLimited(): bool
    {
        return self::ratePerMinute() > 0 && $this->lastMinute() >= self::ratePerMinute();
    }

    /** Failed runs in a row, counted from the agent's latest run backwards (blocked runs are skipped). */
    public function consecutiveErrors(string $agent): int
    {
        $n = 0;
        foreach (AiRun::where('agent', $agent)->whereIn('status', ['success', 'failed'])->latest('id')->limit(max(1, self::maxConsecutiveErrors(), 20))->pluck('status') as $s) {
            if ($s !== 'failed') {
                break;
            }
            $n++;
        }

        return $n;
    }

    /** Called after every failed run: pauses the agent when the error threshold is reached. */
    public function afterFailure(AiAgent $agent): bool
    {
        $max = self::maxConsecutiveErrors();
        if (! $max || $agent->killed_at || $this->consecutiveErrors($agent->key) < $max) {
            return false;
        }
        $agent->forceFill(['is_enabled' => false, 'killed_at' => now(), 'killed_by' => null])->save();
        Audit::log('ai_agent_auto_paused', $agent, sr_text('Agent :key automatski pauziran posle :n uzastopnih grešaka', ['key' => $agent->key, 'n' => $max]));
        SecurityLogger::log('ai_agent_auto_paused', 'warning', meta: ['agent' => $agent->key, 'errors' => $max]);
        \App\Notifications\AiAgentAlert::send($agent, 'errors', sr_text('AI agent je automatski pauziran'),
            sr_text(':name: :n uzastopnih grešaka. Proverite dnevnik i ponovo ga uključite.', ['name' => $agent->name, 'n' => $max]), route('admin.ai.orchestration'));

        return true;
    }

    /** Global kill switch: stops every agent at once. */
    public function killAll(User $by): int
    {
        AiAgent::ensureDefaults();
        $n = 0;
        foreach (AiAgent::whereNull('killed_at')->get() as $a) {
            $a->forceFill(['is_enabled' => false, 'killed_at' => now(), 'killed_by' => $by->id])->save();
            $n++;
        }
        app(Settings::class)->set('ai.killed_all_at', now()->toIso8601String(), 'ai');
        Audit::log('ai_kill_all', null, sr_text('GLOBALNI KILL SWITCH: zaustavljeno agenata: :n', ['n' => $n]));
        SecurityLogger::log('ai_kill_all', 'warning', $by->id, meta: ['agents' => $n]);

        return $n;
    }

    /** Releases the global kill switch: agents stopped by it start again; agents stopped one by one stay stopped. */
    public function resumeAll(User $by): int
    {
        $at = setting('ai.killed_all_at');
        if (! $at) {
            return 0;
        }
        $n = 0;
        foreach (AiAgent::where('killed_at', '>=', \Illuminate\Support\Carbon::parse($at)->subSecond())->get() as $a) {
            $a->forceFill(['is_enabled' => true, 'killed_at' => null, 'killed_by' => null])->save();
            $n++;
        }
        app(Settings::class)->set('ai.killed_all_at', null, 'ai');
        Audit::log('ai_resume_all', null, sr_text('Globalni kill switch otpušten: ponovo pokrenuto agenata: :n', ['n' => $n]));

        return $n;
    }

    public function killedAll(): bool
    {
        return filled(setting('ai.killed_all_at'));
    }

    /** Errors in the period grouped by agent and message, plus the latest failed runs. */
    public function errors(int $days = 7): array
    {
        $since = now()->subDays($days);

        return [
            'groups' => AiRun::where('status', 'failed')->where('created_at', '>=', $since)
                ->selectRaw('agent, error, COUNT(*) as n, MAX(created_at) as last_at')->groupBy('agent', 'error')->orderByDesc('n')->limit(15)->get(),
            'recent' => AiRun::where('status', 'failed')->latest('id')->limit(15)->get(),
            'blocked' => AiRun::where('status', 'blocked')->where('created_at', '>=', $since)->count(),
            'failed' => AiRun::where('status', 'failed')->where('created_at', '>=', $since)->count(),
            'total' => AiRun::where('created_at', '>=', $since)->count(),
        ];
    }
}

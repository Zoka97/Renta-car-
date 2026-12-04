<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\User;
use App\Notifications\AiAgentAlert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Executes agent tasks with guard rails: global switch, per-agent kill switch, daily request limit,
 * monthly budget (per agent and global), global rate limit and automatic pause after errors (Orchestrator). Every run is logged with tokens, cost and a transcript.
 */
class AgentRunner
{
    public function __construct(private AiGateway $gateway) {}

    public function gateway(): AiGateway
    {
        return $this->gateway;
    }

    public function cost(string $model, int $in, int $out, int $searches = 0): float
    {
        $p = config('exyu_ai.models.'.$model) ?? config('exyu_ai.models.'.config('exyu_ai.default_model'));

        return round($in / 1_000_000 * $p['input'] + $out / 1_000_000 * $p['output'] + $searches * (float) config('exyu_ai.web_search_price'), 5);
    }

    public function monthSpend(?string $agent = null): float
    {
        return (float) AiRun::where('created_at', '>=', now()->startOfMonth())->when($agent, fn ($q) => $q->where('agent', $agent))->sum('cost_usd');
    }

    public function todayRequests(string $agent): int
    {
        return AiRun::where('agent', $agent)->where('created_at', '>=', now()->startOfDay())->whereIn('status', ['success', 'failed', 'running'])->where('model', '!=', '')->count();
    }

    /** Reason why the agent may not call the AI right now, or null. */
    public function blockReason(AiAgent $agent): ?string
    {
        $agent->refresh();

        return match (true) {
            is_staging() => __('Testno okruženje (staging): AI agenti ne rade.'),
            (bool) $agent->killed_at => __('Agent je zaustavljen (kill switch).'),
            ! $agent->is_enabled => __('Agent je isključen.'),
            ! module_enabled('ai') => __('Modul AI agenti je isključen (Moduli).'),
            $agent->key === AiAgent::SEO && ! module_enabled('ai_seo') => __('Modul AI SEO i menadžer sajta je isključen (Moduli).'),
            $agent->key === AiAgent::ENCYCLOPEDIA && ! module_enabled('encyclopedia') => __('Modul ExYu muzička enciklopedija je isključen (Moduli).'),
            ! setting('ai.enabled', false) => __('AI je globalno isključen.'),
            ! $this->gateway->configured() => __('AI API ključ nije podešen.'),
            app(Orchestrator::class)->rateLimited() => __('Dostignut globalni limit AI zadataka po minuti (:n) – pokušajte ponovo za minut.', ['n' => Orchestrator::ratePerMinute()]),
            $this->todayRequests($agent->key) >= $agent->daily_request_limit => __('Dostignut dnevni limit AI zahteva (:n).', ['n' => $agent->daily_request_limit]),
            $this->monthSpend($agent->key) >= (float) $agent->monthly_budget_usd => __('Dostignut mesečni budžet agenta ($:n).', ['n' => $agent->monthly_budget_usd]),
            (float) setting('ai.monthly_budget_usd', 0) > 0 && $this->monthSpend() >= (float) setting('ai.monthly_budget_usd') => __('Dostignut globalni mesečni AI budžet.'),
            default => null,
        };
    }

    /**
     * Runs $task. The callback receives the run and a $call(AiRequest) closure; each call re-checks the
     * guard rails (so the kill switch stops a task between steps) and accumulates usage on the run.
     */
    public function run(AiAgent $agent, string $task, callable $fn, ?Model $subject = null, ?User $by = null): AiRun
    {
        $run = AiRun::create([
            'agent' => $agent->key, 'task' => $task, 'status' => 'running', 'model' => '', 'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(), 'triggered_by' => $by?->id, 'transcript' => [],
        ]);
        $started = microtime(true);
        $call = function (AiRequest $req) use ($agent, $run): AiResponse {
            if ($reason = $this->blockReason($agent)) {
                throw new AiException($reason, 'blocked');
            }
            $res = $this->gateway->send($req);
            $model = $res->model ?: $req->model;
            $run->model = $model;
            $run->input_tokens += $res->inputTokens;
            $run->output_tokens += $res->outputTokens;
            $run->web_searches += $res->webSearches;
            $run->cost_usd = (float) $run->cost_usd + $this->cost($req->model, $res->inputTokens, $res->outputTokens, $res->webSearches);
            $run->transcript = array_merge((array) $run->transcript, [[
                'at' => now()->toIso8601String(), 'model' => $model,
                'prompt' => Str::limit($req->prompt, 4000), 'response' => Str::limit($res->text, 6000), 'sources' => count($res->sources),
            ]]);
            $run->save();

            return $res;
        };

        try {
            $summary = $fn($run, $call);
            $run->status = 'success';
            $run->summary = is_string($summary) ? Str::limit($summary, 490) : null;
        } catch (AiException $e) {
            $run->status = $e->kind === 'blocked' ? 'blocked' : 'failed';
            $run->error = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $run->status = 'failed';
            $run->error = Str::limit($e->getMessage(), 1000);
        }
        $run->duration_ms = (int) ((microtime(true) - $started) * 1000);
        $run->save();
        $agent->forceFill(['last_run_at' => now()])->save();

        if ($run->status === 'failed') {
            app(Orchestrator::class)->afterFailure($agent);
            AiAgentAlert::send($agent, 'errors', 'Greška AI agenta: '.$agent->name, $task.': '.$run->error, route('admin.ai.runs.show', $run));
        } elseif ($run->status === 'blocked' && str_contains((string) $run->error, 'budžet')) {
            AiAgentAlert::send($agent, 'budget', 'AI budžet je potrošen', $run->error, route('admin.ai.index'));
        }

        return $run;
    }
}

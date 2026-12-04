<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiRun;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\AiException;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiRequest;
use App\Services\Ai\Orchestrator;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

/** 2.4.0: AI Orchestration & Safety – global kill switch, rate limit, automatic pause after errors, error overview. */
class AiOrchestrationTest extends TestCase
{
    private FakeAiGateway $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
        AiAgent::ensureDefaults();
        AiAgent::query()->update(['is_enabled' => true, 'daily_request_limit' => 1000, 'monthly_budget_usd' => 100]);
    }

    private function runOnce(AiAgent $agent): AiRun
    {
        return app(AgentRunner::class)->run($agent, 'test', fn ($run, $call) => $call(new AiRequest('claude-sonnet-4-6', 'sys', 'hi'))->text);
    }

    public function test_agents_pause_automatically_after_consecutive_errors(): void
    {
        $this->setting('ai.max_consecutive_errors', 3, 'ai');
        $agent = AiAgent::for(AiAgent::HISTORIAN);
        $this->ai->text('ok');
        $this->assertSame('success', $this->runOnce($agent)->status);
        foreach (range(1, 3) as $i) {
            $this->ai->push(new AiException('API 529 overloaded', 'api'));
            $this->assertSame('failed', $this->runOnce($agent)->status);
        }
        $agent->refresh();
        $this->assertNotNull($agent->killed_at);
        $this->assertNull($agent->killed_by); // automatic, not a person
        $this->assertSame(3, app(Orchestrator::class)->consecutiveErrors($agent->key));
        $this->assertTrue(\App\Models\AuditLog::where('event', 'ai_agent_auto_paused')->exists());
        // Next run is blocked and does not reach the AI.
        $before = count($this->ai->requests);
        $this->assertSame('blocked', $this->runOnce($agent)->status);
        $this->assertCount($before, $this->ai->requests);
    }

    public function test_global_rate_limit_blocks_new_ai_calls(): void
    {
        $this->setting('ai.rate_per_minute', 2, 'ai');
        $agent = AiAgent::for(AiAgent::SEO);
        $this->setting('modules.ai_seo', true, 'modules');
        foreach (range(1, 2) as $i) {
            AiRun::create(['agent' => 'historian', 'task' => 'x', 'status' => 'success', 'model' => 'fake-model']);
        }
        $this->assertStringContainsString('po minuti', (string) app(AgentRunner::class)->blockReason($agent));
        $this->setting('ai.rate_per_minute', 0, 'ai');
        $this->assertStringNotContainsString('po minuti', (string) app(AgentRunner::class)->blockReason($agent));
    }

    public function test_global_kill_switch_stops_all_and_release_restores_only_its_own(): void
    {
        $user = $this->actingAsAdmin();
        $mod = AiAgent::for(AiAgent::MODERATOR);
        $mod->forceFill(['is_enabled' => false, 'killed_at' => now()->subDay(), 'killed_by' => $user->id])->save(); // stopped earlier, one by one

        $this->get(route('admin.ai.orchestration'))->assertOk()->assertSee('Globalni kill switch')->assertSee('data-killed-all="0"', false);
        $this->post(route('admin.ai.orchestration.kill-all'))->assertSessionHas('warning');
        $this->assertSame(0, AiAgent::whereNull('killed_at')->count());
        $this->get(route('admin.ai.orchestration'))->assertSee('data-killed-all="1"', false);
        $this->assertStringContainsString('kill switch', (string) app(AgentRunner::class)->blockReason(AiAgent::for(AiAgent::HISTORIAN)));

        $this->post(route('admin.ai.orchestration.resume-all'))->assertSessionHas('success');
        $this->assertNull(AiAgent::for(AiAgent::HISTORIAN)->killed_at);
        $this->assertNotNull($mod->fresh()->killed_at); // stays stopped
    }

    public function test_settings_errors_overview_and_permissions(): void
    {
        $this->actingAsAdmin();
        $this->put(route('admin.ai.orchestration.save'), ['rate_per_minute' => 30, 'max_consecutive_errors' => 4])->assertSessionHas('success');
        $this->assertSame(30, Orchestrator::ratePerMinute());
        $this->assertSame(4, Orchestrator::maxConsecutiveErrors());
        AiRun::create(['agent' => 'historian', 'task' => 'x', 'status' => 'failed', 'model' => 'm', 'error' => 'Timeout pri pozivu API-ja']);
        $this->get(route('admin.ai.orchestration'))->assertOk()->assertSee('Timeout pri pozivu API-ja')->assertSee('Greške (7 dana)');

        // A role that can only view AI may stop everything but not release or change the rules.
        $this->actingAsAdmin('editor');
        $u = auth()->user();
        if ($u->hasPermission('ai.view') && ! $u->hasPermission('ai.manage')) {
            $this->post(route('admin.ai.orchestration.kill-all'))->assertSessionHas('warning');
            $this->post(route('admin.ai.orchestration.resume-all'))->assertForbidden();
            $this->put(route('admin.ai.orchestration.save'), ['rate_per_minute' => 1, 'max_consecutive_errors' => 1])->assertForbidden();
        } else {
            $this->put(route('admin.ai.orchestration.save'), ['rate_per_minute' => 1, 'max_consecutive_errors' => 1])->assertForbidden();
        }
    }
}

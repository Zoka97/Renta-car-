<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiDecision;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\RequestQueueItem;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\AiException;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiRequest;
use App\Services\Ai\ListenerModeratorAgent;
use App\Services\Requests\RequestScheduler;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

/** Admin → AI agenti: central control panel for both agents. */
class AiController extends Controller
{
    public function __construct(private AgentRunner $runner) {}

    public function index(RequestScheduler $scheduler)
    {
        AiAgent::ensureDefaults();
        $agents = AiAgent::orderBy('id')->get();
        $stats = [];
        foreach ($agents as $a) {
            $stats[$a->key] = [
                'today' => AiRun::where('agent', $a->key)->where('created_at', '>=', now()->startOfDay())->count(),
                'month_cost' => $this->runner->monthSpend($a->key),
                'errors' => AiRun::where('agent', $a->key)->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
                'blocked' => $this->runner->blockReason($a),
            ];
        }

        return view('admin.ai.index', [
            'agents' => $agents, 'stats' => $stats, 'configured' => app(AiGateway::class)->configured(),
            'monthTotal' => $this->runner->monthSpend(),
            'pendingDrafts' => AiDraft::whereIn('status', ['pending_approval', 'needs_sources'])->count(),
            'escalations' => AiDecision::where('decision', 'escalate')->whereNull('overridden_at')->where('created_at', '>=', now()->subDays(7))->count(),
            'queueOpen' => RequestQueueItem::open()->count(),
            'driver' => $scheduler->driver(), 'stream' => \App\Models\StreamSetting::current(),
            'recent' => AiRun::latest('id')->limit(10)->get(),
            'models' => config('exyu_ai.models'),
            'retention' => \App\Services\Ai\ArticleRetention::config(),
            'retentionDue' => rescue(fn () => app(\App\Services\Ai\ArticleRetention::class)->due()->count(), 0, false),
            'retentionLast' => json_decode((string) setting('ai.retention_last', ''), true) ?: null,
            'photoSources' => \App\Services\Ai\PhotoFinder::enabledSources(),
        ]);
    }

    /** 2.6.0: photo sources for the AI writers and automatic removal of old AI articles. */
    public function updateContentSettings(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'photo_sources' => 'nullable|array', 'photo_sources.*' => [Rule::in(array_keys(\App\Services\Ai\PhotoFinder::SOURCES))],
            'retention_days' => 'required|integer|min:1|max:'.\App\Services\Ai\ArticleRetention::MAX_DAYS,
            'retention_mode' => ['required', Rule::in(array_keys(\App\Services\Ai\ArticleRetention::MODES))],
            'retention_protect_views' => 'required|integer|min:0|max:100000000',
        ]);
        $settings->set('ai.photo_sources', array_values($data['photo_sources'] ?? []), 'ai');
        $before = \App\Services\Ai\ArticleRetention::config();
        // Deleting content automatically is a Super Admin decision; other managers only see the rules.
        if ($request->user()->isSuperAdmin()) {
            $settings->setMany([
                'ai.retention_enabled' => $request->boolean('retention_enabled'),
                'ai.retention_days' => (int) $data['retention_days'],
                'ai.retention_mode' => $data['retention_mode'],
                'ai.retention_protect_featured' => $request->boolean('retention_protect_featured'),
                'ai.retention_protect_views' => (int) $data['retention_protect_views'],
            ], 'ai');
        }
        $after = \App\Services\Ai\ArticleRetention::config();
        Audit::log('ai_settings_updated', null, sr_text('AI fotografije i čišćenje: izvori :src; brisanje :state, :days dana, :mode', [
            'src' => implode(', ', $data['photo_sources'] ?? []) ?: '—', 'state' => $after['enabled'] ? sr_text('uključeno') : sr_text('isključeno'), 'days' => $after['days'], 'mode' => $after['mode'],
        ]), $before, $after);

        return back()->with('success', __('Podešavanja fotografija i čišćenja su sačuvana.'));
    }

    public function updateSettings(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'enabled' => 'nullable|boolean', 'api_key' => 'nullable|string|max:300', 'api_key_clear' => 'nullable|boolean',
            'default_model' => ['required', Rule::in(array_keys(config('exyu_ai.models')))],
            'monthly_budget_usd' => 'required|numeric|min:0|max:100000', 'notify_email' => 'nullable|boolean',
        ]);
        $settings->setMany([
            'ai.enabled' => $request->boolean('enabled'),
            'ai.default_model' => $data['default_model'],
            'ai.monthly_budget_usd' => (float) $data['monthly_budget_usd'],
            'ai.notify_email' => $request->boolean('notify_email'),
        ], 'ai');
        if ($request->boolean('api_key_clear')) {
            $settings->set('ai.api_key', null, 'ai');
        } elseif (filled($data['api_key'] ?? null)) {
            $settings->set('ai.api_key', Crypt::encryptString(trim($data['api_key'])), 'ai');
        }
        Audit::log('ai_settings_updated', null, sr_text('AI podešavanja: :request, model :default_model:data', ['request' => ($request->boolean('enabled') ? sr_text('uključeno') : sr_text('isključeno')), 'default_model' => $data['default_model'], 'data' => (filled($data['api_key'] ?? null) ? sr_text(', novi API ključ') : '')]));

        return back()->with('success', __('AI podešavanja su sačuvana.'));
    }

    /** Minimal real API call to verify the key and model. */
    public function test(AiGateway $gateway)
    {
        try {
            $res = $gateway->send(new AiRequest((string) setting('ai.default_model', config('exyu_ai.default_model')), 'Reply with the single word OK.', 'Ping', 50, null, null, 'low'));
            AiRun::create(['agent' => 'system', 'task' => 'connection_test', 'status' => 'success', 'model' => (string) $res->model, 'input_tokens' => $res->inputTokens, 'output_tokens' => $res->outputTokens,
                'cost_usd' => $this->runner->cost((string) setting('ai.default_model', config('exyu_ai.default_model')), $res->inputTokens, $res->outputTokens), 'summary' => 'Test veze: '.mb_substr(trim($res->text), 0, 50), 'triggered_by' => auth()->id()]);

            return back()->with('success', __('Veza sa AI servisom radi (model: :model).', ['model' => $res->model]));
        } catch (AiException $e) {
            return back()->with('error', __('Test nije uspeo: :getmessage', ['getmessage' => $e->getMessage()]));
        }
    }

    public function edit(AiAgent $agent)
    {
        if ($agent->key === AiAgent::JOURNALIST) {
            return redirect()->route('admin.ai.journalist.index');
        }
        if ($agent->key === AiAgent::TRIVIA) {
            return redirect()->route('admin.ai.trivia.index');
        }
        if ($agent->key === AiAgent::ENCYCLOPEDIA) {
            return redirect()->route('admin.encyclopedia-ai.index');
        }

        return view('admin.ai.agent', ['agent' => $agent, 'models' => config('exyu_ai.models'), 'categories' => config('exyu_ai.topic_categories')]);
    }

    public function update(Request $request, AiAgent $agent)
    {
        abort_if(in_array($agent->key, [AiAgent::JOURNALIST, AiAgent::TRIVIA, AiAgent::ENCYCLOPEDIA], true), 404); // own settings pages
        $request->validate([
            'mode' => ['required', Rule::in(array_keys(AiAgent::MODES))],
            'model' => ['nullable', Rule::in(array_keys(config('exyu_ai.models')))],
            'daily_request_limit' => 'required|integer|min:0|max:100000',
            'monthly_budget_usd' => 'required|numeric|min:0|max:100000',
            'config' => 'nullable|array', 'notifications' => 'nullable|array',
        ]);
        $defaults = AiAgent::defaults()[$agent->key]['config'];
        $in = (array) $request->input('config', []);
        $cfg = [];
        foreach ($defaults as $k => $def) {
            $v = $in[$k] ?? null;
            $cfg[$k] = match (true) {
                is_bool($def) => (bool) $v,
                is_int($def) => max(0, min(100000, (int) ($v ?? $def))),
                is_float($def) => max(0, min(1, (float) ($v ?? $def))),
                is_array($def) => array_values(array_filter((array) $v, 'is_string')),
                default => is_string($v) ? mb_substr($v, 0, 50) : $def,
            };
        }
        if ($agent->key === AiAgent::HISTORIAN) {
            $cfg['frequency'] = in_array($cfg['frequency'], ['off', 'daily', 'weekly'], true) ? $cfg['frequency'] : 'off';
            $cfg['run_hour'] = min(23, $cfg['run_hour']);
            $cfg['categories'] = array_values(array_intersect($cfg['categories'], array_keys(config('exyu_ai.topic_categories'))));
            $cfg['auto_publish_types'] = array_values(array_intersect($cfg['auto_publish_types'], ['fact'])); // articles never
            $cfg['min_confidence'] = min(100, $cfg['min_confidence']);
            $cfg['max_searches'] = max(1, min(20, $cfg['max_searches']));
            $cfg['photos_max'] = max(1, min(5, $cfg['photos_max']));
            // 2.6.0: publishing articles without approval is the owner's decision only.
            if (! $request->user()->isOwner()) {
                $cfg['auto_publish_articles'] = (bool) $agent->cfg('auto_publish_articles', false);
            } elseif ($cfg['auto_publish_articles'] !== (bool) $agent->cfg('auto_publish_articles', false)) {
                Audit::log($cfg['auto_publish_articles'] ? 'ai_auto_publish_enabled' : 'ai_auto_publish_disabled', $agent, $cfg['auto_publish_articles'] ? sr_text('Automatsko objavljivanje članaka AI istoričara uključeno') : sr_text('Automatsko objavljivanje članaka AI istoričara isključeno'));
            }
        } elseif ($agent->key === AiAgent::SEO) {
            $cfg['frequency'] = in_array($cfg['frequency'], ['off', 'weekly'], true) ? $cfg['frequency'] : 'off';
            foreach (['meta_per_run', 'alt_per_run', 'topics_per_run'] as $k) {
                $cfg[$k] = min(50, $cfg[$k]);
            }
        } else {
            $cfg['hours_from'] = min(23, $cfg['hours_from']);
            $cfg['hours_to'] = max(1, min(24, $cfg['hours_to']));
        }
        if (isset($cfg['writing_style']) && ! isset(\App\Services\Ai\WritingStyle::OPTIONS[$cfg['writing_style']])) {
            $cfg['writing_style'] = 'auto';
        }
        $notif = [];
        foreach (['escalation', 'errors', 'budget', 'drafts'] as $n) {
            $notif[$n] = (bool) data_get($request->input('notifications'), $n);
        }
        $old = $agent->only(['mode', 'model', 'daily_request_limit', 'monthly_budget_usd']);
        $agent->fill([
            'mode' => $request->input('mode'), 'model' => $request->input('model') ?: null,
            'daily_request_limit' => (int) $request->input('daily_request_limit'), 'monthly_budget_usd' => (float) $request->input('monthly_budget_usd'),
            'config' => $cfg, 'notifications' => $notif,
        ])->save();
        Audit::log('ai_agent_updated', $agent, sr_text('Agent :key: režim :mode', ['key' => $agent->key, 'mode' => $agent->mode]), $old, $agent->only(array_keys($old)));

        return back()->with('success', __('Podešavanja agenta su sačuvana.'));
    }

    public function toggle(Request $request, AiAgent $agent)
    {
        $on = $request->boolean('enabled');
        $agent->forceFill(['is_enabled' => $on, 'killed_at' => $on ? null : $agent->killed_at, 'killed_by' => $on ? null : $agent->killed_by])->save();
        Audit::log($on ? 'ai_agent_enabled' : 'ai_agent_disabled', $agent, sr_text('Agent :key:on', ['key' => $agent->key, 'on' => ($on ? sr_text(' uključen') : sr_text(' isključen'))]));

        return back()->with('success', __('Agent je :on.', ['on' => ($on ? __('uključen') : __('isključen'))]));
    }

    /** Kill switch: immediate stop. Running tasks check it before every AI call; the request scheduler pauses sending. */
    public function kill(Request $request, AiAgent $agent)
    {
        $agent->forceFill(['is_enabled' => false, 'killed_at' => now(), 'killed_by' => $request->user()->id])->save();
        Audit::log('ai_agent_killed', $agent, sr_text('KILL SWITCH: agent :key zaustavljen', ['key' => $agent->key]));
        \App\Support\SecurityLogger::log('ai_agent_killed', 'warning', $request->user()->id, meta: ['agent' => $agent->key]);

        return back()->with('warning', __('Agent „:name“ je odmah zaustavljen.', ['name' => stored_text($agent->name)]));
    }

    /** AI Orchestration & Safety: all shared guard rails, agent states and errors on one page. */
    public function orchestration(\App\Services\Ai\Orchestrator $o)
    {
        AiAgent::ensureDefaults();
        $agents = AiAgent::orderBy('id')->get();
        $rows = $agents->map(fn ($a) => [
            'agent' => $a,
            'state' => $a->killed_at ? 'error' : ($a->is_enabled ? 'active' : 'disabled'),
            'auto' => $a->killed_at && ! $a->killed_by,
            'today' => $this->runner->todayRequests($a->key), 'month' => $this->runner->monthSpend($a->key),
            'consecutive' => $o->consecutiveErrors($a->key), 'blocked' => $this->runner->blockReason($a),
        ]);

        return view('admin.ai.orchestration', [
            'rows' => $rows, 'errors' => $o->errors(7), 'killedAll' => $o->killedAll(), 'lastMinute' => $o->lastMinute(),
            'rate' => \App\Services\Ai\Orchestrator::ratePerMinute(), 'maxErrors' => \App\Services\Ai\Orchestrator::maxConsecutiveErrors(),
            'configured' => app(AiGateway::class)->configured(), 'month' => $this->runner->monthSpend(), 'budget' => (float) setting('ai.monthly_budget_usd', 0),
        ]);
    }

    public function saveOrchestration(Request $request, Settings $settings)
    {
        $data = $request->validate(['rate_per_minute' => 'required|integer|min:0|max:600', 'max_consecutive_errors' => 'required|integer|min:0|max:50']);
        $settings->setMany(['ai.rate_per_minute' => (int) $data['rate_per_minute'], 'ai.max_consecutive_errors' => (int) $data['max_consecutive_errors']], 'ai');
        Audit::log('ai_orchestration_updated', null, sr_text('AI orkestracija: :rate zadataka/min, pauza posle :errors grešaka', ['rate' => $data['rate_per_minute'], 'errors' => $data['max_consecutive_errors']]));

        return back()->with('success', __('Pravila AI orkestracije su sačuvana.'));
    }

    /** Global kill switch – allowed to anyone who can see the AI panel (like the per-agent switch). */
    public function killAll(Request $request, \App\Services\Ai\Orchestrator $o)
    {
        $n = $o->killAll($request->user());

        return back()->with('warning', __('Svi AI agenti su odmah zaustavljeni (:n).', ['n' => $n]));
    }

    public function resumeAll(Request $request, \App\Services\Ai\Orchestrator $o)
    {
        $n = $o->resumeAll($request->user());

        return back()->with('success', __('Globalni kill switch je otpušten. Ponovo pokrenuto agenata: :n.', ['n' => $n]));
    }

    /** AI Costs & Usage – from the logged runs only (ai_runs). */
    public function costs(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90, 365], true) ? (int) $request->query('days') : 30;
        $since = now()->subDays($days - 1)->startOfDay();
        $base = AiRun::where('created_at', '>=', $since);
        $daily = (clone $base)->selectRaw('DATE(created_at) as d, SUM(cost_usd) as cost, COUNT(*) as runs')->groupBy('d')->orderBy('d')->get()->keyBy('d');
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $since->copy()->addDays($i)->toDateString();
            $series[$d] = (float) ($daily[$d]->cost ?? 0);
        }

        return view('admin.ai.costs', [
            'days' => $days, 'series' => $series,
            'byAgent' => (clone $base)->selectRaw('agent, COUNT(*) as runs, SUM(input_tokens) as tin, SUM(output_tokens) as tout, SUM(web_searches) as ws, SUM(cost_usd) as cost, SUM(CASE WHEN status = \'failed\' THEN 1 ELSE 0 END) as failed')->groupBy('agent')->orderByDesc('cost')->get(),
            'byModel' => (clone $base)->whereNotNull('model')->where('model', '!=', '')->selectRaw('model, COUNT(*) as runs, SUM(cost_usd) as cost')->groupBy('model')->orderByDesc('cost')->get(),
            'byTask' => (clone $base)->selectRaw('agent, task, COUNT(*) as runs, SUM(cost_usd) as cost')->groupBy('agent', 'task')->orderByDesc('cost')->limit(15)->get(),
            'month' => $this->runner->monthSpend(), 'budget' => (float) setting('ai.monthly_budget_usd', 0),
            'agents' => AiAgent::orderBy('id')->get()->keyBy('key'),
        ]);
    }

    /** AI Rules & Permissions – what each agent may do, its limits and which roles control it. */
    public function rules()
    {
        AiAgent::ensureDefaults();
        $roles = \App\Models\Role::with('permissions')->orderBy('label')->get();
        $perms = ['ai.view' => 'Pregled i kill switch', 'ai.manage' => 'Podešavanja, limiti, pravila', 'ai.review' => 'Odobravanje AI nacrta', 'ai.moderation' => 'Ručna promena AI odluka'];

        return view('admin.ai.rules', [
            'agents' => AiAgent::orderBy('id')->get(), 'perms' => $perms,
            'matrix' => $roles->map(fn ($r) => ['role' => $r, 'has' => collect(array_keys($perms))->mapWithKeys(fn ($p) => [$p => $r->name === 'super_admin' || $r->permissions->contains('name', $p)])]),
        ]);
    }

    public function runs(Request $request)
    {
        $runs = AiRun::with('user')->when($request->agent, fn ($q, $a) => $q->where('agent', $a))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(40)->withQueryString();

        return view('admin.ai.runs', compact('runs'));
    }

    public function showRun(AiRun $run)
    {
        return view('admin.ai.run', ['run' => $run, 'decisions' => AiDecision::where('ai_run_id', $run->id)->get(), 'drafts' => AiDraft::where('ai_run_id', $run->id)->get()]);
    }

    public function decisions(Request $request)
    {
        $decisions = AiDecision::with('subject', 'overrider')
            ->when($request->decision, fn ($q, $d) => $q->where('decision', $d))
            ->when($request->type, fn ($q, $t) => $q->where('subject_type', $t === 'requests' ? (new \App\Models\MusicRequest)->getMorphClass() : (new \App\Models\ListenerMessage)->getMorphClass()))
            ->when($request->boolean('open'), fn ($q) => $q->whereNull('overridden_at')->whereIn('decision', ['escalate', 'suggest_approve', 'suggest_reject', 'suggest_queue']))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.ai.decisions', compact('decisions'));
    }

    public function override(Request $request, AiDecision $decision, ListenerModeratorAgent $agent)
    {
        $request->validate(['action' => 'required|in:approve,reject,queue,restore', 'note' => 'nullable|string|max:490']);
        $isRequest = $decision->subject instanceof \App\Models\MusicRequest;
        abort_unless($request->user()->hasPermission($isRequest ? 'requests.moderate' : 'messages.moderate') || $request->user()->hasPermission('ai.manage'), 403);
        try {
            $agent->override($decision, $request->input('action'), $request->user(), $request->input('note'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('AI odluka je ručno promenjena.'));
    }
}

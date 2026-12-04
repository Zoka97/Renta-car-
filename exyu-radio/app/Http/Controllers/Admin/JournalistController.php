<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\Category;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\ArticleQuality;
use App\Services\Ai\JournalistAgent;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → AI agenti → AI novinar (ExYu Magazine): schedule, rules, generated articles, review and approval. */
class JournalistController extends Controller
{
    public function __construct(private JournalistAgent $journalist, private AgentRunner $runner) {}

    public function index(Request $request)
    {
        $agent = $this->journalist->agent();
        $status = $request->input('status', 'open');
        $drafts = AiDraft::agent(AiAgent::JOURNALIST)->with('reviewer')
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['pending_approval', 'needs_sources']))
            ->when(! in_array($status, ['open', 'all'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.ai.journalist.index', [
            'agent' => $agent, 'drafts' => $drafts, 'status' => $status,
            'blocked' => $this->runner->blockReason($agent),
            'slots' => $this->journalist->todaySlots(),
            'monthCost' => $this->runner->monthSpend($agent->key),
            'monthArticles' => AiDraft::agent(AiAgent::JOURNALIST)->where('created_at', '>=', now()->startOfMonth())->count(),
            'monthPublished' => AiDraft::agent(AiAgent::JOURNALIST)->where('status', 'published')->where('reviewed_at', '>=', now()->startOfMonth())->count(),
            'runs' => AiRun::where('agent', $agent->key)->where('task', '!=', 'slot')->latest('id')->limit(8)->get(),
            'categories' => JournalistAgent::categories(),
            'magazineCategories' => Category::orderBy('sort_order')->get(),
            'models' => config('exyu_ai.models'),
            'autoBlocker' => $this->journalist->autoPublishBlocker($request->user()),
            'canManage' => $request->user()->hasPermission('ai.manage'),
        ]);
    }

    public function show(AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::JOURNALIST, 404);

        return view('admin.ai.journalist.show', ['draft' => $draft->load('topic', 'run', 'reviewer'), 'article' => $draft->article(), 'checks' => ArticleQuality::CHECKS]);
    }

    public function settings(Request $request)
    {
        $agent = $this->journalist->agent();
        $data = $request->validate([
            'articles_per_day' => 'required|integer|min:1|max:5',
            'times' => 'required|array|min:1|max:5', 'times.*' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'categories' => 'required|array|min:1', 'categories.*' => [Rule::in(array_keys(JournalistAgent::categories()))],
            'magazine_category_id' => 'nullable|integer|exists:categories,id',
            'model' => ['nullable', Rule::in(collect(config('exyu_ai.models'))->filter(fn ($m) => ! empty($m['web_search']))->keys()->all())],
            'monthly_budget_usd' => 'required|numeric|min:0|max:100000',
            'daily_request_limit' => 'required|integer|min:0|max:100000',
            'max_searches' => 'required|integer|min:1|max:20',
            'min_sources' => 'required|integer|min:1|max:10',
            'min_confidence' => 'required|integer|min:0|max:100',
            'similarity_limit' => 'required|integer|min:5|max:95',
            'auto_publish_delay_hours' => 'required|integer|min:0|max:168',
            'discard_failed_after_days' => 'nullable|integer|min:0|max:60',
            'writing_style' => ['nullable', Rule::in(array_keys(\App\Services\Ai\WritingStyle::OPTIONS))],
            'photos_max' => 'nullable|integer|min:1|max:5',
            'trusted_domains' => 'nullable|string|max:5000', 'blocked_domains' => 'nullable|string|max:5000',
        ]);
        $times = array_values(array_unique(array_filter($data['times'])));
        sort($times);
        if (count($times) < $data['articles_per_day']) {
            return back()->withInput()->with('error', __('Unesite bar onoliko termina koliko članaka dnevno želite.'));
        }
        $cfg = array_merge((array) $agent->config, [
            'schedule_on' => $request->boolean('schedule_on'),
            'articles_per_day' => (int) $data['articles_per_day'], 'times' => $times,
            'categories' => array_values($data['categories']),
            'magazine_category_id' => ! empty($data['magazine_category_id']) ? (int) $data['magazine_category_id'] : null,
            'max_searches' => (int) $data['max_searches'], 'fact_check' => $request->boolean('fact_check'),
            'min_sources' => (int) $data['min_sources'], 'min_confidence' => (int) $data['min_confidence'],
            'similarity_limit' => (int) $data['similarity_limit'], 'auto_publish_delay_hours' => (int) $data['auto_publish_delay_hours'],
            // 2.6.0 fields – a form without them keeps the saved values
            'discard_failed_after_days' => (int) ($data['discard_failed_after_days'] ?? $agent->cfg('discard_failed_after_days', 7)),
            'writing_style' => $data['writing_style'] ?? $agent->cfg('writing_style', 'auto'),
            'photos' => $request->has('photos_max') ? $request->boolean('photos') : (bool) $agent->cfg('photos', true),
            'photos_max' => (int) ($data['photos_max'] ?? $agent->cfg('photos_max', 4)),
            'trusted_domains' => $request->has('trusted_domains') ? trim((string) $data['trusted_domains']) : $agent->cfg('trusted_domains'),
            'blocked_domains' => $request->has('blocked_domains') ? trim((string) $data['blocked_domains']) : $agent->cfg('blocked_domains'),
        ]);
        $old = $agent->only(['monthly_budget_usd', 'daily_request_limit', 'model']);
        $agent->forceFill(['config' => $cfg, 'model' => ($data['model'] ?? null) ?: null, 'monthly_budget_usd' => (float) $data['monthly_budget_usd'], 'daily_request_limit' => (int) $data['daily_request_limit']])->save();
        Audit::log('ai_agent_updated', $agent, sr_text('AI novinar: :n članaka dnevno u :times, budžet $:b', ['n' => $cfg['articles_per_day'], 'times' => implode(', ', array_slice($times, 0, $cfg['articles_per_day'])), 'b' => $agent->monthly_budget_usd]), $old, $agent->only(array_keys($old)));

        return back()->with('success', __('Podešavanja AI novinara su sačuvana.'));
    }

    /** Automatic publishing: only a Super Admin, only after reviewing articles, only with an explicit confirmation. */
    public function autoPublish(Request $request)
    {
        $agent = $this->journalist->agent();
        $on = $request->boolean('enabled');
        if ($on) {
            if ($reason = $this->journalist->autoPublishBlocker($request->user())) {
                return back()->with('error', $reason);
            }
            if (! $request->boolean('confirm')) {
                return back()->with('error', __('Potvrdite da ste proverili kvalitet članaka i pravila automatskog objavljivanja.'));
            }
        } else {
            abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('ai.manage'), 403);
        }
        $cfg = array_merge((array) $agent->config, [
            'auto_publish' => $on,
            'auto_publish_without_photo' => $on && $request->boolean('without_photo'),
            'auto_publish_by' => $on ? $request->user()->id : null,
            'auto_publish_at' => $on ? now()->toIso8601String() : null,
        ]);
        $agent->forceFill(['config' => $cfg])->save();
        Audit::log($on ? 'ai_auto_publish_enabled' : 'ai_auto_publish_disabled', $agent, $on ? sr_text('Automatsko objavljivanje AI članaka uključeno') : sr_text('Automatsko objavljivanje AI članaka isključeno'));

        return back()->with('success', $on ? __('Automatsko objavljivanje je uključeno.') : __('Automatsko objavljivanje je isključeno.'));
    }

    /** Write one article now (in the background). */
    public function run(Request $request)
    {
        $data = $request->validate(['category' => ['required', Rule::in(array_keys(JournalistAgent::categories()))]]);
        $agent = $this->journalist->agent();
        if ($reason = $this->runner->blockReason($agent)) {
            return back()->with('error', __('Agent ne može da radi: :reason', ['reason' => $reason]));
        }
        $user = $request->user();
        Audit::log('ai_task_started', $agent, sr_text('Ručno pokrenut AI novinar: :cat', ['cat' => $data['category']]));
        dispatch(function () use ($data, $user) {
            @set_time_limit(900);
            app(JournalistAgent::class)->write($data['category'], null, $user);
        })->afterResponse();

        return back()->with('success', __('AI novinar je počeo da piše. Članak se pojavljuje ovde za 2–4 minuta (status i greške u Dnevniku AI aktivnosti).'));
    }

    public function check(AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::JOURNALIST, 404);
        $this->journalist->check($draft);

        return back()->with('success', __('Kontrola kvaliteta je ponovo urađena.'));
    }

    public function approve(Request $request, AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::JOURNALIST, 404);
        abort_unless($request->user()->hasPermission('articles.publish'), 403);
        try {
            $article = $this->journalist->approve($draft, $request->user(), $request->boolean('override'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai.journalist.show', $draft)->with('success', __('Članak je objavljen: :title', ['title' => $article->t('title', 'sr')]));
    }

    public function reject(Request $request, AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::JOURNALIST, 404);
        $request->validate(['note' => 'nullable|string|max:490']);
        try {
            $this->journalist->reject($draft, $request->user(), $request->input('note'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai.journalist.index')->with('success', __('Članak je odbijen i premešten u otpad.'));
    }
}

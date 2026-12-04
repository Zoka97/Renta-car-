<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\Category;
use App\Models\EncyclopediaSuggestion;
use App\Models\MediaReference;
use App\Models\VideoEmbed;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\ArticleQuality;
use App\Services\Ai\TriviaAgent;
use App\Services\Ai\VideoEmbeds;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → AI agenti → Ex-Yu Muzičke Zanimljivosti (2.7.0): schedule, rules, stories, review, approval and the activity log. */
class TriviaController extends Controller
{
    public function __construct(private TriviaAgent $trivia, private AgentRunner $runner) {}

    public function index(Request $request)
    {
        $agent = $this->trivia->agent();
        $status = $request->input('status', 'open');
        $drafts = AiDraft::agent(AiAgent::TRIVIA)->with('reviewer')
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['pending_approval', 'needs_sources']))
            ->when(! in_array($status, ['open', 'all'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.ai.trivia.index', [
            'agent' => $agent, 'drafts' => $drafts, 'status' => $status,
            'blocked' => $this->runner->blockReason($agent),
            'slots' => $this->trivia->todaySlots(),
            'hints' => $this->trivia->hints(),
            'nextTopic' => $this->trivia->nextTopic($agent),
            'monthCost' => $this->runner->monthSpend($agent->key),
            'monthItems' => AiDraft::agent(AiAgent::TRIVIA)->where('created_at', '>=', now()->startOfMonth())->count(),
            'monthPublished' => AiDraft::agent(AiAgent::TRIVIA)->where('status', 'published')->where('reviewed_at', '>=', now()->startOfMonth())->count(),
            'runs' => AiRun::where('agent', $agent->key)->latest('id')->limit(15)->get(),
            'topics' => TriviaAgent::topics(),
            'magazineCategories' => Category::orderBy('sort_order')->get(),
            'models' => config('exyu_ai.models'),
            'autoBlocker' => $this->trivia->autoPublishBlocker($request->user()),
            'canManage' => $request->user()->hasPermission('ai.manage'),
        ]);
    }

    public function show(AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::TRIVIA, 404);
        $article = $draft->article();

        return view('admin.ai.trivia.show', [
            'draft' => $draft->load('topic', 'run', 'reviewer'), 'article' => $article,
            'checks' => ArticleQuality::CHECKS + TriviaAgent::EXTRA_CHECKS,
            'videos' => $article ? VideoEmbed::where('owner_type', $article->getMorphClass())->where('owner_id', $article->id)->get() : collect(),
            'references' => MediaReference::where('owner_type', $draft->getMorphClass())->where('owner_id', $draft->id)->get(),
            'linkedArtists' => $article?->linkedArtists()->get() ?? collect(),
            'linkedAlbums' => $article?->linkedAlbums()->get() ?? collect(),
            'suggestions' => EncyclopediaSuggestion::where('ai_draft_id', $draft->id)->get(),
        ]);
    }

    public function settings(Request $request)
    {
        $agent = $this->trivia->agent();
        $data = $request->validate([
            'items_per_day' => 'required|integer|min:1|max:3',
            'times' => 'required|array|min:1|max:3', 'times.*' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'topics' => 'required|array|min:1', 'topics.*' => [Rule::in(array_keys(TriviaAgent::topics()))],
            'magazine_category_id' => 'nullable|integer|exists:categories,id',
            'model' => ['nullable', Rule::in(collect(config('exyu_ai.models'))->filter(fn ($m) => ! empty($m['web_search']))->keys()->all())],
            'monthly_budget_usd' => 'required|numeric|min:0|max:100000',
            'daily_request_limit' => 'required|integer|min:0|max:100000',
            'max_searches' => 'required|integer|min:1|max:20',
            'min_sources' => 'required|integer|min:1|max:10',
            'min_confidence' => 'required|integer|min:0|max:100',
            'similarity_limit' => 'required|integer|min:5|max:95',
            'auto_publish_delay_hours' => 'required|integer|min:0|max:168',
            'writing_style' => ['required', Rule::in(array_keys(\App\Services\Ai\WritingStyle::OPTIONS))],
            'photos_max' => 'required|integer|min:1|max:4',
            'videos_max' => 'required|integer|min:0|max:3',
            'trusted_domains' => 'nullable|string|max:5000', 'blocked_domains' => 'nullable|string|max:5000', 'official_channels' => 'nullable|string|max:5000',
        ]);
        $times = array_values(array_unique(array_filter($data['times'])));
        sort($times);
        if (count($times) < $data['items_per_day']) {
            return back()->withInput()->with('error', __('Unesite bar onoliko termina koliko zanimljivosti dnevno želite.'));
        }
        $cfg = array_merge((array) $agent->config, [
            'schedule_on' => $request->boolean('schedule_on'), 'items_per_day' => (int) $data['items_per_day'], 'times' => $times,
            'topics' => array_values($data['topics']),
            'magazine_category_id' => ! empty($data['magazine_category_id']) ? (int) $data['magazine_category_id'] : null,
            'max_searches' => (int) $data['max_searches'], 'fact_check' => $request->boolean('fact_check'),
            'min_sources' => (int) $data['min_sources'], 'min_confidence' => (int) $data['min_confidence'], 'similarity_limit' => (int) $data['similarity_limit'],
            'auto_publish_delay_hours' => (int) $data['auto_publish_delay_hours'], 'writing_style' => $data['writing_style'],
            'photos' => $request->boolean('photos'), 'photos_max' => (int) $data['photos_max'],
            'videos' => $request->boolean('videos'), 'videos_max' => (int) $data['videos_max'],
            'link_encyclopedia' => $request->boolean('link_encyclopedia'),
            'trusted_domains' => trim((string) ($data['trusted_domains'] ?? '')), 'blocked_domains' => trim((string) ($data['blocked_domains'] ?? '')),
            'official_channels' => trim((string) ($data['official_channels'] ?? '')) ?: VideoEmbeds::OFFICIAL_CHANNELS,
        ]);
        $old = $agent->only(['monthly_budget_usd', 'daily_request_limit', 'model']);
        $agent->forceFill(['config' => $cfg, 'model' => ($data['model'] ?? null) ?: null, 'monthly_budget_usd' => (float) $data['monthly_budget_usd'], 'daily_request_limit' => (int) $data['daily_request_limit']])->save();
        Audit::log('ai_agent_updated', $agent, sr_text('Ex-Yu Muzičke Zanimljivosti: :n dnevno u :times, budžet $:b', ['n' => $cfg['items_per_day'], 'times' => implode(', ', array_slice($times, 0, $cfg['items_per_day'])), 'b' => $agent->monthly_budget_usd]), $old, $agent->only(array_keys($old)));

        return back()->with('success', __('Podešavanja agenta su sačuvana.'));
    }

    public function autoPublish(Request $request)
    {
        $agent = $this->trivia->agent();
        $on = $request->boolean('enabled');
        if ($on) {
            if ($reason = $this->trivia->autoPublishBlocker($request->user())) {
                return back()->with('error', $reason);
            }
            if (! $request->boolean('confirm')) {
                return back()->with('error', __('Potvrdite da ste proverili kvalitet i pravila automatskog objavljivanja.'));
            }
        }
        $agent->forceFill(['config' => array_merge((array) $agent->config, [
            'auto_publish' => $on, 'auto_publish_without_photo' => ! $on || $request->boolean('without_photo'),
            'auto_publish_by' => $on ? $request->user()->id : null, 'auto_publish_at' => $on ? now()->toIso8601String() : null,
        ])])->save();
        Audit::log($on ? 'ai_auto_publish_enabled' : 'ai_auto_publish_disabled', $agent, $on ? sr_text('Automatsko objavljivanje zanimljivosti uključeno') : sr_text('Automatsko objavljivanje zanimljivosti isključeno'));

        return back()->with('success', $on ? __('Automatsko objavljivanje je uključeno.') : __('Automatsko objavljivanje je isključeno.'));
    }

    /** One story now, in the background (the lock in the agent prevents a second parallel run). */
    public function run(Request $request)
    {
        $data = $request->validate(['topic' => ['required', Rule::in(array_keys(TriviaAgent::topics()))]]);
        $agent = $this->trivia->agent();
        if ($reason = $this->runner->blockReason($agent)) {
            return back()->with('error', __('Agent ne može da radi: :reason', ['reason' => $reason]));
        }
        $user = $request->user();
        Audit::log('ai_task_started', $agent, sr_text('Ručno pokrenute Ex-Yu Muzičke Zanimljivosti: :t', ['t' => $data['topic']]));
        dispatch(function () use ($data, $user) {
            @set_time_limit(900);
            app(TriviaAgent::class)->write($data['topic'], $user);
        })->afterResponse();

        return back()->with('success', __('Agent je počeo da istražuje. Priča se pojavljuje ovde za 2–4 minuta (status i greške u dnevniku ispod).'));
    }

    public function check(AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::TRIVIA, 404);
        $this->trivia->check($draft);

        return back()->with('success', __('Kontrola kvaliteta je ponovo urađena.'));
    }

    public function approve(Request $request, AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::TRIVIA, 404);
        abort_unless($request->user()->hasPermission('articles.publish'), 403);
        try {
            $article = $this->trivia->approve($draft, $request->user(), $request->boolean('override'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai.trivia.show', $draft)->with('success', __('Članak je objavljen: :title', ['title' => $article->t('title', 'sr')]));
    }

    public function reject(Request $request, AiDraft $draft)
    {
        abort_unless($draft->agent === AiAgent::TRIVIA, 404);
        $request->validate(['note' => 'nullable|string|max:490']);
        try {
            $this->trivia->reject($draft, $request->user(), $request->input('note'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai.trivia.index')->with('success', __('Članak je odbijen i premešten u otpad.'));
    }
}

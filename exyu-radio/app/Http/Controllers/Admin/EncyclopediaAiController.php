<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiRun;
use App\Models\Album;
use App\Models\Artist;
use App\Models\EncyclopediaSuggestion;
use App\Models\Festival;
use App\Models\Label;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\EncyclopediaCurator;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Admin → Muzička enciklopedija → AI urednik (2.7.0): completeness per category, country and decade,
 * the weakest entries, AI suggestions with sources (apply only what you tick, or reject), and the agent settings.
 */
class EncyclopediaAiController extends Controller
{
    public function __construct(private EncyclopediaCurator $curator, private AgentRunner $runner) {}

    public function index(Request $request)
    {
        $agent = $this->curator->agent();
        $status = $request->input('status', 'pending');
        $kind = $request->input('kind');
        $report = $this->curator->report();
        $suggestions = EncyclopediaSuggestion::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($kind && isset(EncyclopediaSuggestion::KINDS[$kind]), fn ($q) => $q->where('kind', $kind))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.encyclopedia.ai', [
            'agent' => $agent, 'report' => $report, 'thin' => $this->curator->thin($report), 'gaps' => $this->curator->gaps(20),
            'suggestions' => $suggestions, 'status' => $status, 'kind' => $kind,
            'counts' => EncyclopediaSuggestion::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'blocked' => $this->runner->blockReason($agent),
            'monthCost' => $this->runner->monthSpend($agent->key),
            'runs' => AiRun::where('agent', $agent->key)->latest('id')->limit(10)->get(),
            'canManage' => $request->user()->hasPermission('ai.manage'),
            'models' => config('exyu_ai.models'),
        ]);
    }

    public function show(EncyclopediaSuggestion $suggestion)
    {
        $entity = $suggestion->entity();

        return view('admin.encyclopedia.ai-suggestion', [
            's' => $suggestion->load('draft', 'reviewer'), 'entity' => $entity,
            'facts' => EncyclopediaCurator::FACTS[$suggestion->entity_type] ?? [],
            'defaultAccept' => $suggestion->status === 'pending' ? $this->curator->defaultAccept($suggestion) : [],
            'related' => $suggestion->kind === 'duplicate' ? Artist::whereIn('id', (array) data_get($suggestion->payload, 'ids', []))->withCount('tracks', 'albums')->get() : collect(),
        ]);
    }

    public function apply(Request $request, EncyclopediaSuggestion $suggestion)
    {
        $data = $request->validate(['accept' => 'nullable|array', 'accept.*' => 'string|max:80']);
        try {
            $done = $this->curator->apply($suggestion, $request->user(), $suggestion->kind === 'fill_fields' ? array_values($data['accept'] ?? []) : null);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        $msg = $suggestion->kind === 'new_entity'
            ? __('Odrednica je dodata u enciklopediju.')
            : __('Primenjeno: :f polja, :m članova, :a albuma, :s pesama.', ['f' => count($done['fields'] ?? []), 'm' => count($done['members'] ?? []), 'a' => count($done['albums'] ?? []), 's' => count($done['top_songs'] ?? []) + count($done['credits'] ?? [])]);

        return redirect()->route('admin.encyclopedia-ai.show', $suggestion)->with('success', $msg);
    }

    public function reject(Request $request, EncyclopediaSuggestion $suggestion)
    {
        $request->validate(['note' => 'nullable|string|max:490']);
        try {
            $this->curator->reject($suggestion, $request->user(), $request->input('note'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.encyclopedia-ai.index')->with('success', __('Predlog je odbijen (neće biti ponovo predložen).'));
    }

    /** Recount completeness and look for duplicates (no AI, no cost). */
    public function scan()
    {
        $n = $this->curator->refreshScores();
        $d = $this->curator->findDuplicates();
        Cache::forget('encyclopedia.report');

        return back()->with('success', __('Ocenjeno :n odrednica, novih mogućih duplikata: :d.', ['n' => $n, 'd' => $d]));
    }

    /** Research one entry now (in the background). */
    public function research(Request $request)
    {
        $data = $request->validate(['type' => ['required', Rule::in(['artist', 'album', 'label', 'festival'])], 'id' => 'required|integer']);
        $class = ['artist' => Artist::class, 'album' => Album::class, 'label' => Label::class, 'festival' => Festival::class][$data['type']];
        $entity = $class::findOrFail($data['id']);
        if ($reason = $this->runner->blockReason($this->curator->agent())) {
            return back()->with('error', __('Agent ne može da radi: :reason', ['reason' => $reason]));
        }
        $user = $request->user();
        Audit::log('ai_task_started', $entity, sr_text('Enciklopedija: ručno pokrenuto istraživanje odrednice'));
        dispatch(function () use ($entity, $user) {
            @set_time_limit(600);
            app(EncyclopediaCurator::class)->research($entity, $user);
        })->afterResponse();

        return back()->with('success', __('Istraživanje je pokrenuto. Predlog se pojavljuje na listi za 1–3 minuta.'));
    }

    public function discover(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(EncyclopediaSuggestion::ENTITY_TYPES))],
            'country' => ['nullable', Rule::in(EncyclopediaCurator::COUNTRIES)],
            'decade' => 'nullable|integer|min:1900|max:2020',
        ]);
        if ($reason = $this->runner->blockReason($this->curator->agent())) {
            return back()->with('error', __('Agent ne može da radi: :reason', ['reason' => $reason]));
        }
        $user = $request->user();
        dispatch(function () use ($data, $user) {
            @set_time_limit(600);
            app(EncyclopediaCurator::class)->discover($data['type'], $data['country'] ?? null, isset($data['decade']) ? (int) $data['decade'] : null, $user);
        })->afterResponse();

        return back()->with('success', __('Traženje odrednica koje nedostaju je pokrenuto. Predlozi se pojavljuju na listi za 1–3 minuta.'));
    }

    public function settings(Request $request)
    {
        $agent = $this->curator->agent();
        $data = $request->validate([
            'run_hour' => 'required|integer|min:0|max:23',
            'research_per_day' => 'required|integer|min:0|max:20',
            'discover_count' => 'required|integer|min:1|max:20',
            'max_searches' => 'required|integer|min:1|max:15',
            'min_sources' => 'required|integer|min:1|max:5',
            'research_again_after_days' => 'required|integer|min:7|max:730',
            'model' => ['nullable', Rule::in(collect(config('exyu_ai.models'))->filter(fn ($m) => ! empty($m['web_search']))->keys()->all())],
            'monthly_budget_usd' => 'required|numeric|min:0|max:100000',
            'daily_request_limit' => 'required|integer|min:0|max:100000',
            'trusted_domains' => 'nullable|string|max:5000', 'blocked_domains' => 'nullable|string|max:5000',
        ]);
        $cfg = array_merge((array) $agent->config, [
            'schedule_on' => $request->boolean('schedule_on'), 'discover_weekly' => $request->boolean('discover_weekly'),
            'run_hour' => (int) $data['run_hour'], 'research_per_day' => (int) $data['research_per_day'], 'discover_count' => (int) $data['discover_count'],
            'max_searches' => (int) $data['max_searches'], 'min_sources' => (int) $data['min_sources'], 'research_again_after_days' => (int) $data['research_again_after_days'],
            'trusted_domains' => trim((string) ($data['trusted_domains'] ?? '')), 'blocked_domains' => trim((string) ($data['blocked_domains'] ?? '')),
        ]);
        $agent->forceFill(['config' => $cfg, 'model' => ($data['model'] ?? null) ?: null, 'monthly_budget_usd' => (float) $data['monthly_budget_usd'], 'daily_request_limit' => (int) $data['daily_request_limit']])->save();
        Audit::log('ai_agent_updated', $agent, sr_text('AI urednik enciklopedije: :n odrednica po noći u :h h', ['n' => $cfg['research_per_day'], 'h' => $cfg['run_hour']]));

        return back()->with('success', __('Podešavanja agenta su sačuvana.'));
    }
}

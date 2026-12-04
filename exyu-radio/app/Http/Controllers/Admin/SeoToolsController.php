<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\LinkCheck;
use App\Models\Media;
use App\Models\SeoAudit;
use App\Models\SeoReport;
use App\Models\SeoSuggestion;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\SeoManagerAgent;
use App\Services\Seo\ContentSource;
use App\Services\Seo\DuplicateFinder;
use App\Services\Seo\LinkChecker;
use App\Services\Seo\SearchConsole;
use App\Services\Seo\SeoAnalyzer;
use App\Services\Seo\SeoReportBuilder;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Advanced SEO: content audits, links, duplicates, ALT texts, Search Console, weekly reports and the AI SEO assistant. */
class SeoToolsController extends Controller
{
    // ---------------------------------------------------------------- audits

    public function audits(Request $request)
    {
        $q = SeoAudit::with('auditable')
            ->when($request->band === 'poor', fn ($q) => $q->where('score', '<', 50))
            ->when($request->band === 'fair', fn ($q) => $q->whereBetween('score', [50, 79]))
            ->when($request->band === 'good', fn ($q) => $q->where('score', '>=', 80))
            ->when($request->type && isset(ContentSource::TYPES[$request->type]), fn ($q) => $q->where('auditable_type', (new (ContentSource::TYPES[$request->type]))->getMorphClass()))
            ->when(in_array($request->locale, locales(), true), fn ($q) => $q->where('locale', $request->locale))
            ->when($request->issue, fn ($q, $c) => $q->where('issues', 'like', '%"code":"'.str_replace(['%', '_', '"'], '', $c).'"%'));
        $all = SeoAudit::query();

        return view('admin.seo.audits', [
            'audits' => $q->orderBy('score')->paginate(40)->withQueryString(),
            'stats' => ['count' => (clone $all)->count(), 'avg' => (clone $all)->avg('score'), 'poor' => (clone $all)->where('score', '<', 50)->count(),
                'fair' => (clone $all)->whereBetween('score', [50, 79])->count(), 'good' => (clone $all)->where('score', '>=', 80)->count(), 'last' => (clone $all)->max('checked_at')],
        ]);
    }

    public function runAudits(SeoAnalyzer $analyzer)
    {
        @set_time_limit(300);
        $n = $analyzer->auditAll();
        Audit::log('seo_audit_run', null, sr_text('SEO analiza: :n stavki', ['n' => $n]));

        return back()->with('success', __('SEO analiza je završena (:n stavki po jezicima).', ['n' => $n]));
    }

    // ---------------------------------------------------------------- links

    public function links(Request $request)
    {
        $result = array_key_exists((string) $request->result, LinkCheck::RESULTS) ? $request->result : null;
        $q = LinkCheck::query()->when($result, fn ($q) => $q->where('result', $result))
            ->when($request->scope === 'internal', fn ($q) => $q->where('is_internal', true))->when($request->scope === 'external', fn ($q) => $q->where('is_internal', false))
            ->when($request->boolean('ignored'), fn ($q) => $q->where('is_ignored', true), fn ($q) => $q->where('is_ignored', false))
            ->when($request->q, fn ($q, $s) => $q->where('url', 'like', '%'.$s.'%'));

        return view('admin.seo.links', [
            'links' => $q->orderByRaw("CASE result WHEN 'broken' THEN 0 WHEN 'retry' THEN 1 WHEN 'unverified' THEN 2 WHEN 'pending' THEN 3 ELSE 4 END")->orderByDesc('fail_count')->paginate(50)->withQueryString(),
            'counts' => LinkCheck::where('is_ignored', false)->selectRaw('result, COUNT(*) n')->groupBy('result')->pluck('n', 'result'),
            'lastCheck' => LinkCheck::max('checked_at'),
        ]);
    }

    public function scanLinks(LinkChecker $checker)
    {
        @set_time_limit(300);
        [$found, $new, $removed] = $checker->collect();
        $s = $checker->checkDue(25);

        return back()->with('success', __('Pronađeno linkova: :found (novih :new, uklonjenih :removed). Provereno sada: :checked – ostatak proverava cron (do 150 dnevno).', ['found' => $found, 'new' => $new, 'removed' => $removed, 'checked' => $s['checked']]));
    }

    public function recheck(LinkCheck $link, LinkChecker $checker)
    {
        $checker->check($link);

        return back()->with('success', __('Link je proveren: :link:link2.', ['link' => LinkCheck::RESULTS[$link->result], 'link2' => ($link->status_code ? __(' (HTTP :status_code)', ['status_code' => $link->status_code]) : '')]));
    }

    public function ignoreLink(LinkCheck $link)
    {
        $link->forceFill(['is_ignored' => ! $link->is_ignored])->save();

        return back()->with('success', $link->is_ignored ? __('Link se više ne prijavljuje.') : __('Link se ponovo proverava.'));
    }

    // ---------------------------------------------------------------- duplicates

    public function duplicates(DuplicateFinder $finder)
    {
        $ai = SeoSuggestion::where('kind', 'duplicate')->latest('id')->get()->keyBy(fn ($s) => $s->subject_id.'-'.($s->payload['b'] ?? 0));

        return view('admin.seo.duplicates', ['pairs' => $finder->articles()->take(100), 'meta' => $finder->meta(), 'ai' => $ai, 'canRunAi' => $this->canRunAi()]);
    }

    // ---------------------------------------------------------------- ALT

    public function alt()
    {
        $pending = SeoSuggestion::with('subject')->where('kind', 'alt')->pending()->latest('id')->get()->filter(fn ($s) => $s->subject);

        return view('admin.seo.alt', ['images' => SeoManagerAgent::withoutAlt()->whereNotIn('id', $pending->pluck('subject_id'))->take(60), 'pending' => $pending, 'canRunAi' => $this->canRunAi()]);
    }

    public function saveAlt(Request $request, Media $media)
    {
        $data = $request->validate(['alt' => 'required|array', 'alt.*' => 'nullable|string|max:250']);
        foreach (locales() as $loc) {
            if (filled($data['alt'][$loc] ?? null)) {
                $media->setTranslation('alt', $loc, trim(strip_tags($data['alt'][$loc])));
            }
        }
        $media->save();
        SeoSuggestion::where('kind', 'alt')->where('subject_id', $media->id)->pending()->update(['status' => 'dismissed', 'decided_by' => $request->user()->id, 'decided_at' => now()]);
        Audit::log('media_alt_updated', $media, sr_text('ALT tekst (SEO)'));

        return back()->with('success', __('ALT tekst je sačuvan.'));
    }

    // ---------------------------------------------------------------- reports

    public function reports()
    {
        return view('admin.seo.reports', ['reports' => SeoReport::latest('id')->paginate(20)]);
    }

    public function showReport(SeoReport $report)
    {
        return view('admin.seo.report', ['report' => $report, 'canRunAi' => $this->canRunAi()]);
    }

    public function makeReport(Request $request, SeoReportBuilder $builder)
    {
        $report = $builder->build(null, $request->user());
        Audit::log('seo_report_created', $report, sr_text('Ručno napravljen SEO izveštaj'));

        return redirect()->route('admin.seo.reports.show', $report)->with('success', __('Izveštaj je napravljen iz trenutnih podataka.'));
    }

    public function summarizeReport(Request $request, SeoReport $report, SeoManagerAgent $agent)
    {
        abort_unless($this->canRunAi(), 403);

        return $this->aiResult($agent->summarizeReport($report, $request->user()), 'AI rezime je dodat izveštaju.');
    }

    // ---------------------------------------------------------------- Search Console

    public function searchConsole(Request $request, SearchConsole $gsc)
    {
        $days = in_array((int) $request->query('days'), [7, 28, 90], true) ? (int) $request->query('days') : 28;
        $status = $gsc->status();
        $sites = [];
        $sitesError = null;
        if ($gsc->connected() && ! $gsc->property()) {
            try {
                $sites = $gsc->sites();
            } catch (\Throwable $e) {
                $sitesError = $e->getMessage();
            }
        }
        $to = now()->subDays(3)->startOfDay();

        return view('admin.seo.search-console', [
            'gsc' => $gsc, 'status' => $status, 'sites' => $sites, 'sitesError' => $sitesError, 'days' => $days,
            'summary' => in_array($status, ['connected', 'error'], true) ? $gsc->summary($to->copy()->subDays($days - 1), $to) : null,
        ]);
    }

    public function saveGscClient(Request $request, SearchConsole $gsc)
    {
        $data = $request->validate(['client_id' => 'required|string|max:200|regex:/^[\w.\-]+$/', 'client_secret' => [$gsc->configured() ? 'nullable' : 'required', 'string', 'max:200']]);
        $gsc->saveClient($data['client_id'], $data['client_secret'] ?? null);
        Audit::log('gsc_client_saved', null, sr_text('Search Console OAuth klijent sačuvan'));

        return back()->with('success', __('OAuth podaci su sačuvani. Sada kliknite „Poveži Google nalog“.'));
    }

    public function connectGsc(Request $request, SearchConsole $gsc)
    {
        abort_unless($gsc->configured(), 422);
        $state = Str::random(40);
        $request->session()->put('gsc_oauth_state', $state);

        return redirect()->away($gsc->authUrl($state));
    }

    public function gscCallback(Request $request, SearchConsole $gsc)
    {
        $expected = $request->session()->pull('gsc_oauth_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('admin.seo.gsc')->with('error', __('Neispravan ili istekao OAuth zahtev – pokušajte ponovo.'));
        }
        if ($request->query('error')) {
            return redirect()->route('admin.seo.gsc')->with('error', __('Google je odbio povezivanje: :request', ['request' => Str::limit((string) $request->query('error'), 100)]));
        }
        try {
            $gsc->exchange((string) $request->query('code'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.seo.gsc')->with('error', $e->getMessage());
        }
        Audit::log('gsc_connected', null, sr_text('Google Search Console povezan'));

        return redirect()->route('admin.seo.gsc')->with('success', __('Google nalog je povezan. Izaberite svojstvo (sajt).'));
    }

    public function gscProperty(Request $request, SearchConsole $gsc)
    {
        $site = (string) $request->validate(['property' => 'required|string|max:300'])['property'];
        abort_unless(collect($gsc->sites())->contains('siteUrl', $site), 422, __('Svojstvo nije dostupno ovom Google nalogu.'));
        $gsc->setProperty($site);
        Audit::log('gsc_property', null, sr_text('Search Console svojstvo: :site', ['site' => $site]));

        return back()->with('success', __('Svojstvo je izabrano. Podaci se uvoze svake noći; možete pokrenuti i uvoz odmah.'));
    }

    public function gscSync(SearchConsole $gsc)
    {
        @set_time_limit(300);
        try {
            $n = $gsc->sync(5);
        } catch (\Throwable $e) {
            return back()->with('error', __('Uvoz nije uspeo: :getmessage', ['getmessage' => $e->getMessage()]));
        }

        return back()->with('success', $n ? __('Uvezeno dana: :n (ostatak uvozi cron).', ['n' => $n]) : __('Nema novih završenih dana za uvoz (Google objavljuje podatke sa 2–3 dana zakašnjenja).'));
    }

    public function gscDisconnect(SearchConsole $gsc)
    {
        $gsc->disconnect();
        Audit::log('gsc_disconnected', null, sr_text('Google Search Console odvezan (uvezeni podaci ostaju)'));

        return back()->with('success', __('Google nalog je odvezan. Već uvezeni podaci ostaju; možete ih obrisati ispod.'));
    }

    public function gscPurge()
    {
        \App\Models\SearchConsoleStat::query()->delete();
        Audit::log('gsc_data_deleted', null, sr_text('Obrisani uvezeni Search Console podaci'));

        return back()->with('success', __('Uvezeni Search Console podaci su obrisani.'));
    }

    // ---------------------------------------------------------------- AI SEO assistant

    public function canRunAi(): bool
    {
        $u = auth()->user();

        return module_enabled('ai_seo') && module_enabled('ai') && ($u->hasPermission('ai.manage') || $u->hasPermission('seo.manage'));
    }

    public function assistant(Request $request, AgentRunner $runner)
    {
        $kind = array_key_exists((string) $request->kind, SeoSuggestion::KINDS) ? $request->kind : null;
        $agent = AiAgent::for(AiAgent::SEO);

        return view('admin.seo.assistant', [
            'agent' => $agent, 'blocked' => $runner->blockReason($agent), 'kind' => $kind, 'canRunAi' => $this->canRunAi(),
            'suggestions' => SeoSuggestion::with('subject', 'decider')->when($kind, fn ($q) => $q->where('kind', $kind))
                ->when($request->status !== 'all', fn ($q) => $q->pending())->latest('id')->paginate(30)->withQueryString(),
            'counts' => SeoSuggestion::pending()->selectRaw('kind, COUNT(*) n')->groupBy('kind')->pluck('n', 'kind'),
            'monthCost' => $runner->monthSpend(AiAgent::SEO),
        ]);
    }

    public function runAi(Request $request, SeoManagerAgent $agent)
    {
        abort_unless($this->canRunAi(), 403);
        $task = $request->validate(['task' => 'required|in:alt,topics,duplicates,meta', 'type' => 'nullable|in:article,page', 'id' => 'nullable|integer', 'locale' => 'nullable|string|max:5'])['task'];
        $by = $request->user();
        if ($task === 'meta') {
            $class = ContentSource::TYPES[$request->input('type')] ?? abort(422);
            $m = $class::findOrFail($request->integer('id'));
            $loc = in_array($request->input('locale'), locales(), true) ? $request->input('locale') : config('exyu.default_locale');

            return $this->aiResult($agent->recommendMeta($m, $loc, $by), 'AI predlog je spreman – pregledajte ga ispod.');
        }

        return $this->aiResult(match ($task) {
            'alt' => $agent->suggestAlt(null, $by),
            'topics' => $agent->suggestTopics(null, $by),
            'duplicates' => $agent->reviewDuplicates(5, $by),
        });
    }

    private function aiResult(\App\Models\AiRun $run, ?string $ok = null)
    {
        return match ($run->status) {
            'success' => back()->with('success', $ok ?? (string) $run->summary),
            'blocked' => back()->with('warning', __('AI agent nije pokrenut: :error', ['error' => $run->error])),
            default => back()->with('error', __('AI zadatak nije uspeo: :error', ['error' => $run->error])),
        };
    }

    public function decide(Request $request, SeoSuggestion $suggestion, SeoManagerAgent $agent)
    {
        abort_unless($suggestion->status === 'pending', 422);
        $action = $request->validate(['action' => 'required|in:apply,dismiss'])['action'];
        if ($action === 'dismiss') {
            $suggestion->forceFill(['status' => 'dismissed', 'decided_by' => $request->user()->id, 'decided_at' => now()])->save();

            return back()->with('success', __('Predlog je odbačen.'));
        }
        match ($suggestion->kind) {
            'meta' => $agent->applyMeta($suggestion, $request->user(), $request->validate([
                'seo_title' => 'nullable|string|max:120', 'meta_description' => 'nullable|string|max:300', 'focus_keyword' => 'nullable|string|max:100'])),
            'alt' => $agent->applyAlt($suggestion, $request->user(), (array) ($request->validate(['alt' => 'nullable|array', 'alt.*' => 'nullable|string|max:250'])['alt'] ?? [])),
            default => $suggestion->forceFill(['status' => 'applied', 'decided_by' => $request->user()->id, 'decided_at' => now()])->save(),
        };

        return back()->with('success', $suggestion->kind === 'duplicate' ? __('Označeno kao rešeno.') : __('Predlog je primenjen.'));
    }
}

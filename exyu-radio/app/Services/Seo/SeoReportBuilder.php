<?php

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\LinkCheck;
use App\Models\NotFoundLog;
use App\Models\SeoAudit;
use App\Models\SeoReport;
use App\Models\SeoSuggestion;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Weekly SEO report: built only from stored audits, link checks, 404 log and Search Console rows. */
class SeoReportBuilder
{
    public function __construct(private SearchConsole $gsc, private DuplicateFinder $dups) {}

    public function build(?Carbon $end = null, ?User $by = null): SeoReport
    {
        $end = ($end ?? now()->subDay())->copy()->endOfDay();
        $start = $end->copy()->subDays(6)->startOfDay();

        $audits = SeoAudit::with('auditable')->get();
        $issueFreq = [];
        foreach ($audits as $a) {
            foreach ($a->issues as $i) {
                $issueFreq[$i['code']] ??= ['code' => $i['code'], 'level' => $i['level'], 'message' => preg_replace('/\s*\(.*$|:\s*\d+\.?$/u', '', $i['message']), 'count' => 0];
                $issueFreq[$i['code']]['count']++;
            }
        }
        usort($issueFreq, fn ($x, $y) => $y['count'] <=> $x['count']);

        $broken = LinkCheck::where('result', 'broken')->where('is_ignored', false)->orderByDesc('fail_count')->limit(20)->get();
        $pairs = $this->dups->articles();

        $gsc = null;
        if ($this->gsc->status() === 'connected') {
            // Search Console lags ~3 days: compare the last 7 imported days with the 7 before them.
            $gEnd = now()->subDays(3)->startOfDay();
            $cur = $this->gsc->summary($gEnd->copy()->subDays(6), $gEnd);
            $prev = $this->gsc->summary($gEnd->copy()->subDays(13), $gEnd->copy()->subDays(7));
            $gsc = ['from' => $gEnd->copy()->subDays(6)->toDateString(), 'to' => $gEnd->toDateString(), 'current' => $cur,
                'previous' => ['clicks' => $prev['clicks'], 'impressions' => $prev['impressions'], 'ctr' => $prev['ctr'], 'position' => $prev['position'], 'days' => $prev['days']]];
        }

        $data = [
            'audits' => [
                'count' => $audits->count(),
                'avg' => $audits->count() ? round($audits->avg('score'), 1) : null,
                'bands' => ['good' => $audits->where('score', '>=', 80)->count(), 'fair' => $audits->whereBetween('score', [50, 79])->count(), 'poor' => $audits->where('score', '<', 50)->count()],
                'worst' => $audits->sortBy('score')->take(10)->filter(fn ($a) => $a->auditable)->map(fn ($a) => [
                    'type' => ContentSource::typeOf($a->auditable), 'id' => $a->auditable_id, 'locale' => $a->locale, 'score' => $a->score,
                    'title' => ContentSource::title($a->auditable, $a->locale), 'issues' => array_slice(array_column($a->issues, 'message'), 0, 3)])->values()->all(),
                'issues' => array_slice($issueFreq, 0, 10),
            ],
            'links' => [
                'total' => LinkCheck::count(), 'broken' => LinkCheck::where('result', 'broken')->where('is_ignored', false)->count(),
                'unverified' => LinkCheck::where('result', 'unverified')->count(), 'unchecked' => LinkCheck::whereNull('checked_at')->count(),
                'list' => $broken->map(fn ($l) => ['url' => $l->url, 'code' => $l->status_code, 'error' => $l->error, 'sources' => array_slice($l->sources, 0, 3)])->all(),
            ],
            'duplicates' => [
                'articles' => $pairs->count(),
                'list' => $pairs->take(10)->map(fn ($p) => ['a' => $p['a']->id, 'a_title' => $p['a']->t('title'), 'b' => $p['b']->id, 'b_title' => $p['b']->t('title'), 'title' => $p['title'], 'text' => $p['text']])->all(),
                'meta' => count($this->dups->meta()),
            ],
            'not_found' => NotFoundLog::where('is_ignored', false)->where('last_seen_at', '>=', $start)->orderByDesc('hits')->limit(10)->get(['path', 'hits'])->toArray(),
            'content' => [
                'published' => Article::where('status', 'published')->whereBetween('published_at', [$start, $end])->count(),
                'suggestions_pending' => SeoSuggestion::pending()->count(),
            ],
            'gsc' => $gsc,
            'gsc_status' => $this->gsc->status(),
        ];

        return SeoReport::create(['period_start' => $start->toDateString(), 'period_end' => $end->toDateString(), 'data' => $data, 'created_by' => $by?->id]);
    }
}

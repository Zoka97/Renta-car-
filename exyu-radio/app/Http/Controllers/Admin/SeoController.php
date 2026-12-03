<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesContent;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use Illuminate\Http\Request;

/** SEO overview: what is missing, per-item SEO editor (also for SEO managers without content rights). */
class SeoController extends Controller
{
    use ManagesContent;

    private const TYPES = ['page' => Page::class, 'article' => Article::class, 'category' => Category::class];

    public function index(Request $request)
    {
        $items = collect();
        foreach (self::TYPES as $type => $class) {
            $q = $class::query()->with('seo');
            if ($type !== 'category') {
                $q->whereIn('status', ['published', 'scheduled']);
            }
            foreach ($q->get() as $m) {
                foreach (locales() as $loc) {
                    if ($loc !== config('exyu.default_locale') && ($m->translation_status[$loc] ?? null) !== 'published') {
                        continue;
                    }
                    $s = $m->seo->firstWhere('locale', $loc);
                    $issues = [];
                    if (! $s?->title) {
                        $issues[] = 'SEO naslov';
                    }
                    if (! $s?->description) {
                        $issues[] = 'meta opis';
                    }
                    if (! $s?->focus_keyword) {
                        $issues[] = 'ključna reč';
                    }
                    if ($s && ! $s->robots_index) {
                        $issues[] = 'noindex';
                    }
                    $items->push((object) ['type' => $type, 'model' => $m, 'locale' => $loc, 'issues' => $issues, 'title' => $type === 'category' ? $m->t('name', $loc) : $m->t('title', $loc)]);
                }
            }
        }
        if ($request->query('show') !== 'all') {
            $items = $items->filter(fn ($i) => $i->issues);
        }

        return view('admin.seo.index', [
            'items' => $items->take(300),
            'missingAlt' => Media::where('mime_type', 'like', 'image/%')->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', '{}')->orWhere('alt', '[]'))->count(),
            'notFound' => NotFoundLog::where('is_ignored', false)->count(),
            'redirects' => Redirect::where('is_active', true)->count(),
            'indexing' => (bool) setting('seo.allow_indexing', true),
            'ga' => (bool) setting('analytics.ga4_id'),
            'gsc' => (bool) setting('seo.google_verification'),
            'scores' => \App\Models\SeoAudit::get(['auditable_type', 'auditable_id', 'locale', 'score'])->mapWithKeys(fn ($a) => [$a->auditable_type.'-'.$a->auditable_id.'-'.$a->locale => $a->score]),
            'advanced' => module_enabled('seo_advanced') ? [
                'avg' => \App\Models\SeoAudit::avg('score'), 'broken' => \App\Models\LinkCheck::where('result', 'broken')->where('is_ignored', false)->count(),
                'gsc' => app(\App\Services\Seo\SearchConsole::class)->status(), 'pending' => module_enabled('ai_seo') ? \App\Models\SeoSuggestion::pending()->count() : null,
            ] : null,
        ]);
    }

    private function model(string $type, int $id)
    {
        return self::TYPES[$type]::findOrFail($id);
    }

    public function edit(Request $request, string $type, int $id)
    {
        $m = $this->model($type, $id);
        $loc = in_array($request->query('locale'), locales(), true) ? $request->query('locale') : config('exyu.default_locale');
        $tools = null;
        if ($type !== 'category' && module_enabled('seo_advanced')) {
            $tools = [
                'locale' => $loc,
                'audit' => app(\App\Services\Seo\SeoAnalyzer::class)->analyze($m, $loc),
                'links' => app(\App\Services\Seo\InternalLinkSuggester::class)->suggest($m, $loc),
                'suggestion' => \App\Models\SeoSuggestion::where('kind', 'meta')->where('subject_type', $m->getMorphClass())->where('subject_id', $m->id)->where('locale', $loc)->pending()->latest('id')->first(),
                'canRunAi' => app(SeoToolsController::class)->canRunAi(),
                'published' => $m->status === 'published',
            ];
        }

        return view('admin.seo.edit', ['type' => $type, 'item' => $m, 'seo' => $this->seoValues($m), 'tools' => $tools,
            'title' => $type === 'category' ? $m->t('name') : $m->t('title')]);
    }

    public function update(Request $request, string $type, int $id)
    {
        $m = $this->model($type, $id);
        $request->validate(array_filter($this->baseRules(), fn ($k) => str_starts_with($k, 'seo'), ARRAY_FILTER_USE_KEY));
        $this->saveSeoFrom($m, $request);
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        if ($type !== 'category' && module_enabled('seo_advanced') && $m->status === 'published') {
            foreach (\App\Services\Seo\ContentSource::locales($m) as $loc) {
                app(\App\Services\Seo\SeoAnalyzer::class)->audit($m->fresh(), $loc);
            }
        }

        return back()->with('success', __('SEO podaci su sačuvani.'));
    }
}

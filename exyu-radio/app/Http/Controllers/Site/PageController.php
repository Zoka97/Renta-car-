<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\SeoManager;

class PageController extends Controller
{
    public function show(string $path, SeoManager $seo)
    {
        $locale = app()->getLocale();
        $slugs = explode('/', trim($path, '/'));
        $page = Page::visibleIn()->whereTranslation('slug', end($slugs))->with('seo', 'parent')->get()
            ->first(fn ($p) => $p->path($locale) === implode('/', $slugs));
        abort_unless($page, 404);

        return $this->render($page, $seo);
    }

    public static function render(Page $page, SeoManager $seo, bool $preview = false)
    {
        $blocks = $page->t('blocks') ?: [];
        $firstText = collect($blocks)->firstWhere('type', 'text')['data']['html'] ?? null;
        $seo->fromModel($page, $page->t('title'), $firstText)
            ->breadcrumb(__('Početna'), lroute('home'));
        if ($page->parent) {
            $seo->breadcrumb($page->parent->t('title'), $page->parent->url());
        }
        $seo->breadcrumb($page->t('title'));
        if (! $preview) {
            $seo->alternates(collect(locales())->filter(fn ($l) => $page->isVisibleIn($l))->mapWithKeys(fn ($l) => [$l => $page->url($l)])->all());
        } else {
            $seo->noindex();
        }

        view()->share('sponsorTarget', 'page:'.$page->id);

        return view('site.page', ['page' => $page, 'blocks' => $blocks, 'preview' => $preview]);
    }
}

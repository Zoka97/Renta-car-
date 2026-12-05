<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SeoManager;
use App\Services\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Full search page (also the fallback without JavaScript). */
    public function index(Request $request, SeoManager $seo, SiteSearch $search)
    {
        $q = SiteSearch::clean((string) $request->query('q', ''));
        $seo->title($q ? __('Pretraga: :q', ['q' => $q]) : __('Pretraga'))->noindex()
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Pretraga'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('search', [], $l)])->all());
        $res = $search->search($q, 12, true);

        return view('site.search', ['q' => $q, 'res' => $res, 'popular' => $q === '' ? $search->popular(8) : []]);
    }

    /** 2.9.0: instant results for the search window in the header (JSON). */
    public function instant(Request $request, SiteSearch $search): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $res = trim($q) === '' ? ['q' => '', 'groups' => [], 'total' => 0, 'similar' => false, 'popular' => $search->popular()] : $search->search($q, 5);
        $res['all'] = $res['q'] !== '' ? lroute('search').'?q='.rawurlencode($res['q']) : null;

        return response()->json($res)->header('Cache-Control', 'private, max-age=30');
    }
}

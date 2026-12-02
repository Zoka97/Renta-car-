<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Artist;
use App\Models\Page;
use App\Models\Track;
use App\Services\SeoManager;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SeoManager $seo)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $seo->title($q ? __('Pretraga: :q', ['q' => $q]) : __('Pretraga'))->noindex()
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Pretraga'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('search', [], $l)])->all());
        $locale = app()->getLocale();
        $results = ['articles' => collect(), 'pages' => collect(), 'artists' => collect(), 'tracks' => collect()];
        if (mb_strlen($q) >= 2) {
            $like = '%'.$q.'%';
            $results['articles'] = Article::visibleIn()->with('cover', 'categories')->where(fn ($w) => $w->where("title->$locale", 'like', $like)->orWhere("excerpt->$locale", 'like', $like)->orWhere("body->$locale", 'like', $like))->latest('published_at')->take(12)->get();
            $results['pages'] = Page::visibleIn()->where("title->$locale", 'like', $like)->take(8)->get();
            if (module_enabled('music_archive')) {
                $results['artists'] = Artist::where('name', 'like', $like)->take(8)->get();
                $results['tracks'] = Track::with('artist')->where('title', 'like', $like)->take(12)->get();
            }
        }

        return view('site.search', compact('q', 'results'));
    }
}

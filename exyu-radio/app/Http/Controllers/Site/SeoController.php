<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** XML sitemap with hreflang alternates for every language version. */
    public function sitemap()
    {
        $xml = Cache::remember('exyu.sitemap', 3600, function () {
            $urls = [];
            $add = function (array $byLocale, $lastmod = null, string $freq = 'weekly', string $prio = '0.6') use (&$urls) {
                foreach ($byLocale as $loc => $url) {
                    $urls[] = compact('url', 'byLocale', 'lastmod', 'freq', 'prio');
                }
            };
            $static = ['home' => ['daily', '1.0'], 'magazine' => ['daily', '0.9'], 'chart' => ['daily', '0.8'], 'requests' => ['weekly', '0.7'], 'messages' => ['daily', '0.6'],
                'archive' => ['weekly', '0.7'], 'history' => ['hourly', '0.5'], 'live' => ['daily', '0.8'], 'now_playing' => ['hourly', '0.6'], 'contact' => ['monthly', '0.5'], 'facts' => ['weekly', '0.6'], 'dedications' => ['daily', '0.5']];
            $moduleFor = ['magazine' => 'magazine', 'chart' => 'chart', 'requests' => 'requests', 'messages' => 'live_feed', 'archive' => 'music_archive', 'dedications' => 'community'];
            foreach ($static as $route => [$freq, $prio]) {
                if (isset($moduleFor[$route]) && ! module_enabled($moduleFor[$route])) {
                    continue;
                }
                $add(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute($route, [], $l)])->all(), null, $freq, $prio);
            }
            if (module_enabled('magazine')) {
                Article::published()->with('seo')->get()->each(function ($a) use ($add) {
                    $locs = collect(locales())->filter(fn ($l) => $a->isVisibleIn($l) && ($a->seoFor($l)?->robots_index ?? true));
                    if ($locs->isNotEmpty()) {
                        $add($locs->mapWithKeys(fn ($l) => [$l => $a->url($l)])->all(), $a->updated_at, 'monthly', '0.8');
                    }
                });
                Category::where('is_active', true)->get()->each(fn ($c) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $c->url($l)])->all(), $c->updated_at, 'weekly', '0.6'));
            }
            Page::published()->where('show_in_sitemap', true)->with('seo', 'parent')->get()->each(function ($p) use ($add) {
                $locs = collect(locales())->filter(fn ($l) => $p->isVisibleIn($l) && ($p->seoFor($l)?->robots_index ?? true));
                if ($locs->isNotEmpty()) {
                    $add($locs->mapWithKeys(fn ($l) => [$l => $p->url($l)])->all(), $p->updated_at, 'monthly', '0.5');
                }
            });
            if (module_enabled('music_archive')) {
                Artist::select('id', 'slug', 'updated_at')->get()->each(fn ($a) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $a->url($l)])->all(), $a->updated_at, 'monthly', '0.4'));
                Album::select('id', 'slug', 'updated_at')->get()->each(fn ($a) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $a->url($l)])->all(), $a->updated_at, 'monthly', '0.4'));
            }

            $byLocale = fn (string $route, array $params = []) => collect(locales())->mapWithKeys(fn ($l) => [$l => lroute($route, $params, $l)])->all();
            if (module_enabled('encyclopedia')) {
                $add($byLocale('encyclopedia'), null, 'weekly', '0.6');
                $add($byLocale('timeline'), null, 'weekly', '0.5');
                $add($byLocale('map'), null, 'monthly', '0.4');
                \App\Models\Label::select('id', 'slug', 'updated_at')->get()->each(fn ($x) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $x->url($l)])->all(), $x->updated_at, 'monthly', '0.4'));
                \App\Models\Festival::select('id', 'slug', 'updated_at')->get()->each(fn ($x) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $x->url($l)])->all(), $x->updated_at, 'monthly', '0.5'));
            }
            if (module_enabled('retro_features')) {
                $add($byLocale('song_of_day'), null, 'daily', '0.6');
                $add($byLocale('on_this_day'), null, 'daily', '0.5');
                $add($byLocale('quizzes'), null, 'weekly', '0.4');
                $add($byLocale('retro_archive'), null, 'weekly', '0.4');
                foreach (\App\Http\Controllers\Site\EncyclopediaController::decadesWithData() as $d) {
                    $add($byLocale('decade', ['decade' => $d]), null, 'weekly', '0.6');
                }
                \App\Models\Quiz::where('is_published', true)->has('questions')->get()->each(fn ($x) => $add(collect(locales())->mapWithKeys(fn ($l) => [$l => $x->url($l)])->all(), $x->updated_at, 'monthly', '0.3'));
            }

            return view('site.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = ['User-agent: *'];
        if (! setting('seo.allow_indexing', true) || is_staging()) {
            $lines[] = 'Disallow: /';
        } else {
            $lines = array_merge($lines, ['Disallow: /admin', 'Disallow: /install', 'Disallow: /livewire', 'Disallow: /api/', 'Disallow: /ad/', 'Disallow: /*/'.seg('search', 'sr'), 'Disallow: /*/'.seg('search', 'en'), 'Allow: /']);
        }
        if ($extra = trim((string) setting('seo.robots_extra'))) {
            $lines[] = $extra;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

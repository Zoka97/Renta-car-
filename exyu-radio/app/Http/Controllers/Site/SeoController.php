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
    /** RSS 2.0 feed of the latest published magazine articles in one language (audit 2.5.0, BUG-19). */
    public function feed(string $locale)
    {
        abort_unless(in_array($locale, locales(), true) && module_enabled('magazine'), 404);
        app()->setLocale($locale);
        $xml = Cache::remember("exyu.feed.$locale", 900, function () use ($locale) {
            $x = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $site = (string) setting('site.name', 'EXYU RADIO');
            $items = Article::published()->with(['author', 'categories'])->latest('published_at')->limit(50)->get()
                ->filter(fn ($a) => $a->isVisibleIn($locale))->take(30);
            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel>'
                .'<title>'.$x($site.' – '.__('Magazin')).'</title>'
                .'<link>'.$x(lroute('magazine', [], $locale)).'</link>'
                .'<atom:link href="'.$x(route('feed', $locale)).'" rel="self" type="application/rss+xml"/>'
                .'<description>'.$x((string) (tsetting('seo.default_description') ?: tsetting('site.tagline') ?: $site)).'</description>'
                .'<language>'.$x(config("exyu.locales.$locale.hreflang", $locale)).'</language>'
                .'<lastBuildDate>'.now()->toRfc2822String().'</lastBuildDate>';
            foreach ($items as $a) {
                $text = trim((string) ($a->t('excerpt', $locale) ?: \Illuminate\Support\Str::limit(html_entity_decode(strip_tags((string) $a->t('body', $locale)), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 400)));
                $out .= '<item><title>'.$x($a->t('title', $locale)).'</title>'
                    .'<link>'.$x($a->url($locale)).'</link>'
                    .'<guid isPermaLink="true">'.$x($a->url($locale)).'</guid>'
                    .'<pubDate>'.$a->published_at?->toRfc2822String().'</pubDate>'
                    .($a->author ? '<dc:creator>'.$x($a->author->name).'</dc:creator>' : '')
                    .$a->categories->map(fn ($c) => '<category>'.$x($c->t('name', $locale)).'</category>')->join('')
                    .'<description>'.$x($text).'</description></item>';
            }

            return $out.'</channel></rss>';
        });

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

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

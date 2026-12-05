<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Article;
use App\Models\Festival;
use App\Models\HistoricalEvent;
use App\Models\MusicFact;
use App\Models\Page;
use App\Models\Quiz;
use App\Models\Track;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * 2.9.0 – one search over the whole public site (instant search window + the search page).
 *
 *  - music (artists, songs, albums) uses the archive search: no diacritics needed, đ = dj, words in any order;
 *  - Cyrillic is understood ("рибља чорба" = "riblja čorba");
 *  - magazine, pages, encyclopedia (festivals, events), quizzes, music facts and the site's own sections;
 *  - when nothing matches all words, the longest word alone is tried ("slični rezultati").
 * Only published / active content is ever returned.
 */
class SiteSearch
{
    private const CYR = ['љ' => 'lj', 'њ' => 'nj', 'џ' => 'dž', 'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž', 'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'č', 'ш' => 'š',
        'Љ' => 'Lj', 'Њ' => 'Nj', 'Џ' => 'Dž', 'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Ђ' => 'Đ', 'Е' => 'E', 'Ж' => 'Ž', 'З' => 'Z', 'И' => 'I', 'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'Ћ' => 'Ć', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C', 'Ч' => 'Č', 'Ш' => 'Š'];

    /** Site sections that can be found by name (route => label). */
    private const SECTIONS = [
        'live' => 'Slušaj uživo', 'now_playing' => 'Trenutno se emituje', 'history' => 'Istorija emitovanja', 'chart' => 'Top lista',
        'requests' => 'Muzičke želje', 'messages' => 'Poruke i pozdravi', 'dedications' => 'Posvete', 'magazine' => 'ExYu magazin',
        'archive' => 'Muzička arhiva', 'encyclopedia' => 'Muzička enciklopedija', 'timeline' => 'Vremenska linija', 'map' => 'Muzička mapa',
        'song_of_day' => 'Pesma dana', 'on_this_day' => 'Na današnji dan', 'quizzes' => 'Kvizovi', 'retro_archive' => 'Retro arhiva',
        'facts' => 'Muzičke zanimljivosti', 'contact' => 'Kontakt',
    ];

    public function __construct(private ArchiveSearch $archive) {}

    /** Small symbol for a result without a picture. */
    public static function icon(string $type): string
    {
        return ['section' => '→', 'artist' => '★', 'track' => '♪', 'album' => '◉', 'article' => '✎', 'festival' => '♫', 'event' => '⌛', 'quiz' => '?', 'fact' => '!', 'page' => '▤'][$type] ?? '•';
    }

    /** Cyrillic → Latin, trimmed, at most 100 characters. */
    public static function clean(string $q): string
    {
        return trim(mb_substr(strtr(trim($q), self::CYR), 0, 100));
    }

    /** Variants used for LIKE on text columns: as typed, and with "dj" → "đ" (Djordje → Đorđe). */
    private static function variants(string $q): array
    {
        $v = [$q];
        if (str_contains(Str::lower($q), 'dj')) {
            $v[] = str_ireplace('dj', 'đ', $q);
        }

        return array_unique($v);
    }

    /**
     * Grouped results. $limit = items per group (instant window), $full = the search page (more items, also article bodies).
     *
     * @return array{q:string, groups:array<int,array{key:string,label:string,items:array}>, total:int, similar:bool}
     */
    public function search(string $q, int $limit = 5, bool $full = false): array
    {
        $q = self::clean($q);
        if (mb_strlen($q) < 2 || ! ArchiveSearch::words($q)) {
            return ['q' => $q, 'groups' => [], 'total' => 0, 'similar' => false];
        }
        $key = 'site-search:'.app()->getLocale().':'.($full ? 'f' : 'i').$limit.':'.md5(ArchiveSearch::norm($q));

        return Cache::remember($key, 60, function () use ($q, $limit, $full) {
            $groups = $this->groups($q, $limit, $full);
            $similar = false;
            $words = ArchiveSearch::words($q);
            if (! $groups && count($words) > 1) {
                $longest = collect($words)->sortByDesc(fn ($w) => mb_strlen($w))->first();
                if (mb_strlen($longest) >= 3) {
                    $groups = $this->groups($longest, $limit, $full);
                    $similar = (bool) $groups;
                }
            }

            return ['q' => $q, 'groups' => $groups, 'total' => collect($groups)->sum(fn ($g) => count($g['items'])), 'similar' => $similar];
        });
    }

    private function groups(string $q, int $limit, bool $full): array
    {
        $locale = app()->getLocale();
        $groups = [];
        $add = function (string $key, string $label, $items) use (&$groups) {
            $items = collect($items)->filter()->values()->all();
            if ($items) {
                $groups[] = ['key' => $key, 'label' => __($label), 'items' => $items];
            }
        };
        $likeAny = function ($query, array $cols, string $q) {
            $words = preg_split('/\s+/', $q);
            foreach ($words as $w) {
                $query->where(function ($x) use ($cols, $w) {
                    foreach (self::variants($w) as $v) {
                        foreach ($cols as $c) {
                            $x->orWhere($c, 'like', '%'.$v.'%');
                        }
                    }
                });
            }

            return $query;
        };

        // site sections ("top", "zelje", "kviz" …)
        $norm = ArchiveSearch::norm($q);
        $add('sections', 'Stranice sajta', collect(self::SECTIONS)
            ->filter(fn ($label, $route) => Route::has($locale.'.'.$route) && str_contains(ArchiveSearch::norm(__($label)), $norm))
            ->take(4)->map(fn ($label, $route) => ['type' => 'section', 'title' => __($label), 'url' => lroute($route)])->values());

        if (module_enabled('music_archive')) {
            $add('artists', 'Izvođači', $this->archive->artists($q)->limit($limit)->get()->map(fn (Artist $a) => [
                'type' => 'artist', 'title' => $a->name, 'url' => $a->url(),
                'sub' => trim(collect([$a->country, $a->active_from ? (string) $a->active_from : null, $a->tracks_count ? trans_choice('{1} :count pesma|[2,4] :count pesme|[5,*] :count pesama', $a->tracks_count, ['count' => $a->tracks_count]) : null])->filter()->implode(' · ')),
                'image' => $a->image?->url('thumb') ?? $a->image?->url(),
            ]));
            $add('tracks', 'Pesme', $this->archive->tracks($q)->limit($limit + ($full ? 10 : 1))->get()->filter(fn (Track $t) => $t->slug && $t->artist_id)->take($full ? $limit + 10 : $limit)->map(fn (Track $t) => [
                'type' => 'track', 'title' => $t->title, 'url' => $t->url(), 'panel' => $t->panelUrl(),
                'sub' => trim(collect([$t->artist?->name, $t->release_year ?? $t->album?->release_year])->filter()->implode(' · ')),
                'image' => $t->cover?->url('thumb') ?? $t->album?->cover?->url('thumb'),
            ]));
            $add('albums', 'Albumi', $this->archive->albums($q)->limit($limit)->get()->map(fn (Album $a) => [
                'type' => 'album', 'title' => $a->title, 'url' => $a->url(),
                'sub' => trim(collect([$a->artist?->name, $a->release_year])->filter()->implode(' · ')),
                'image' => $a->cover?->url('thumb') ?? $a->cover?->url(),
            ]));
        }

        if (module_enabled('magazine')) {
            $cols = ["title->$locale", "excerpt->$locale"];
            if ($full) {
                $cols[] = "body->$locale";
            }
            $articles = $likeAny(Article::visibleIn()->with('cover', 'categories'), $cols, $q)->latest('published_at')->take($limit)->get();
            $add('articles', 'Magazin', $articles->map(fn (Article $a) => [
                'type' => 'article', 'title' => $a->t('title'), 'url' => $a->url(),
                'sub' => trim(collect([$a->categories->first()?->t('name'), $a->published_at?->translatedFormat('j. M Y.')])->filter()->implode(' · ')),
                'image' => $a->cover?->url('thumb') ?? $a->cover?->url(),
            ]));
        }

        if (module_enabled('encyclopedia')) {
            $add('festivals', 'Festivali', $likeAny(Festival::query(), ['name', 'city'], $q)->orderBy('name')->take($limit)->get()->map(fn (Festival $f) => [
                'type' => 'festival', 'title' => $f->name, 'url' => $f->url(),
                'sub' => trim(collect([$f->city, $f->first_year ? $f->first_year.'–'.($f->last_year ?: '') : null])->filter()->implode(' · '), ' –'),
            ]));
            if (Route::has($locale.'.timeline')) {
                $add('events', 'Događaji', $likeAny(HistoricalEvent::published(), ["title->$locale"], $q)->orderBy('event_year')->take($limit)->get()->map(fn (HistoricalEvent $e) => [
                    'type' => 'event', 'title' => $e->t('title'), 'url' => $e->event_year ? lroute('timeline').'?decade='.(intdiv($e->event_year, 10) * 10).'#y'.$e->event_year : lroute('timeline'),
                    'sub' => $e->event_month ? $e->dateLabel() : (string) $e->event_year,
                ]));
            }
        }

        if (Route::has($locale.'.quizzes')) {
            $add('quizzes', 'Kvizovi', $likeAny(Quiz::where('is_published', true), ["title->$locale"], $q)->take(3)->get()->map(fn (Quiz $z) => [
                'type' => 'quiz', 'title' => $z->t('title'), 'url' => $z->url(),
            ]));
        }

        $add('facts', 'Zanimljivosti', $likeAny(MusicFact::where('is_active', true), ["title->$locale", "body->$locale"], $q)->take(3)->get()->map(fn (MusicFact $f) => [
            'type' => 'fact', 'title' => $f->t('title') ?: Str::limit(strip_tags((string) $f->t('body')), 70), 'url' => lroute('facts'),
            'sub' => $f->year ? (string) $f->year : null,
        ]));

        $add('pages', 'Stranice', $likeAny(Page::visibleIn(), ["title->$locale"], $q)->take(4)->get()->map(fn (Page $p) => [
            'type' => 'page', 'title' => $p->t('title'), 'url' => $p->url(),
        ]));

        return $groups;
    }

    /** Shown in the empty search window: the most played artists of the last 30 days (real data only). */
    public function popular(int $n = 6): array
    {
        if (! module_enabled('music_archive')) {
            return [];
        }

        return Cache::remember('site-search:popular:'.app()->getLocale(), 600, fn () => app(HomeData::class)->popularArtists(30, $n)
            ->map(fn ($r) => ['type' => 'artist', 'title' => $r->artist->name, 'url' => $r->artist->url()])->values()->all());
    }
}

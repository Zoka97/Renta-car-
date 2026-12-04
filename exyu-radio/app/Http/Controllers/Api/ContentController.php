<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ListenerMessage;
use App\Models\Track;
use App\Services\ChartService;
use Illuminate\Http\Request;

/** Public read-only API (future mobile app, widgets, partners). */
class ContentController extends Controller
{
    private function locale(Request $r): string
    {
        $l = $r->query('lang', config('exyu.default_locale'));
        $l = in_array($l, locales(), true) ? $l : config('exyu.default_locale');
        app()->setLocale($l);

        return $l;
    }

    private function articleArray(Article $a, string $l, bool $full = false): array
    {
        return array_filter([
            'id' => $a->id, 'title' => $a->t('title', $l), 'slug' => $a->t('slug', $l), 'excerpt' => $a->t('excerpt', $l),
            'body' => $full ? $a->t('body', $l) : null, 'url' => $a->url($l), 'cover' => $a->cover?->url(),
            'categories' => $a->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->t('name', $l)])->all(),
            'author' => $a->author?->name, 'published_at' => $a->published_at?->toIso8601String(),
        ], fn ($v) => $v !== null);
    }

    public function articles(Request $r)
    {
        $l = $this->locale($r);
        $p = Article::visibleIn($l)->with('cover', 'categories', 'author')->latest('published_at')->paginate(min(50, $r->integer('per_page', 12)));

        return response()->json(['data' => $p->getCollection()->map(fn ($a) => $this->articleArray($a, $l))->all(), 'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total()]]);
    }

    public function article(Request $r, int $id)
    {
        $l = $this->locale($r);
        $a = Article::visibleIn($l)->with('cover', 'categories', 'author')->findOrFail($id);

        return response()->json(['data' => $this->articleArray($a, $l, true)]);
    }

    public function chart(Request $r, ChartService $chart)
    {
        $type = $r->query('period') === 'monthly' ? 'monthly' : 'weekly';

        return response()->json(['period' => $type, 'data' => $chart->ranking($type)->map(fn ($row) => [
            'position' => $row->position, 'votes' => setting('chart.show_votes', true) ? $row->votes : null, 'previous' => $row->previous,
            'track' => ['id' => $row->track->id, 'title' => $row->track->title, 'artist' => $row->track->artist?->name, 'cover' => $row->track->coverUrl()],
        ])->values()]);
    }

    public function messages()
    {
        return response()->json(['data' => ListenerMessage::approved()->latest('published_at')->take(30)->get()->map(fn ($m) => [
            'type' => $m->type, 'name' => $m->name, 'city' => $m->city, 'country' => $m->country, 'to' => $m->dedicated_to,
            'message' => $m->message, 'published_at' => ($m->published_at ?? $m->created_at)->toIso8601String(),
        ])]);
    }

    public function tracks(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $p = Track::with('artist', 'album')->when($q, fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$q%")))
            ->orderBy('title')->paginate(min(50, $r->integer('per_page', 20)));

        return response()->json(['data' => $p->getCollection()->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'artist' => $t->artist?->name, 'album' => $t->album?->title,
            'year' => $t->release_year, 'duration' => $t->duration_seconds, 'cover' => $t->coverUrl()]), 'meta' => ['total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }
}

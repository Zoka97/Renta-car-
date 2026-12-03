<?php

namespace App\Admin;

use App\Models\Advertisement;
use App\Models\Advertiser;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\Page;
use App\Models\Track;
use App\Models\User;
use Illuminate\Support\Str;

/** Control Center search across modules. Every source checks the user's permission and the module state. */
class GlobalSearch
{
    private const LIMIT = 6;

    public function __construct(private User $user) {}

    public function run(string $q): array
    {
        $q = trim(mb_substr($q, 0, 80));
        $nav = Navigation::for($this->user);
        $groups = [];

        $add = function (string $label, iterable $items) use (&$groups) {
            $items = collect($items)->filter()->values()->all();
            if ($items) {
                $groups[] = ['label' => $label, 'items' => $items];
            }
        };

        // Pages of the Control Center and quick actions are always searchable (also with an empty query).
        $needle = mb_strtolower($q);
        $match = fn (string ...$texts) => $needle === '' || collect($texts)->contains(fn ($t) => str_contains(mb_strtolower($t), $needle));
        $add('Stranice administracije', collect($nav->items())->filter(fn ($i) => $match($i['label'], $i['group']))->take($needle === '' ? 6 : 8)
            ->map(fn ($i) => ['title' => $i['label'], 'meta' => ucfirst(mb_strtolower($i['group'])), 'url' => $i['url'], 'badge' => ! empty($i['coming']) ? 'Coming Soon' : null]));
        $add('Quick Actions', collect(QuickActions::for($this->user))->where('method', 'GET')->filter(fn ($a) => $match($a['label'], $a['hint']))->take($needle === '' ? 4 : 6)
            ->map(fn ($a) => ['title' => $a['label'], 'meta' => $a['hint'], 'url' => $a['url']]));

        if (mb_strlen($q) < 2) {
            return $groups;
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        if ($this->user->hasPermission('music.manage')) {
            $add('Pesme', Track::with('artist')->where(fn ($w) => $w->where('title', 'like', $like)->orWhereHas('artist', fn ($a) => $a->where('name', 'like', $like)))
                ->limit(self::LIMIT)->get()->map(fn ($t) => ['title' => $t->title, 'meta' => $t->artist?->name, 'url' => route('admin.tracks.edit', $t)]));
            $add('Izvođači i bendovi', Artist::where('name', 'like', $like)->limit(self::LIMIT)->get()
                ->map(fn ($a) => ['title' => $a->name, 'meta' => trim(($a->city ?? '').' '.($a->country ?? '')), 'url' => route('admin.artists.edit', $a)]));
            $add('Albumi', Album::with('artist')->where('title', 'like', $like)->limit(self::LIMIT)->get()
                ->map(fn ($a) => ['title' => $a->title, 'meta' => $a->artist?->name, 'url' => route('admin.albums.edit', $a)]));
        }
        if ($this->user->hasPermission('encyclopedia.manage') && module_enabled('encyclopedia')) {
            $add('Enciklopedija', collect()
                ->merge(\App\Models\Label::where('name', 'like', $like)->limit(3)->get()->map(fn ($x) => ['title' => $x->name, 'meta' => 'Izdavačka kuća', 'url' => route('admin.labels.edit', $x)]))
                ->merge(\App\Models\Festival::where('name', 'like', $like)->limit(3)->get()->map(fn ($x) => ['title' => $x->name, 'meta' => 'Festival', 'url' => route('admin.festivals.edit', $x)]))
                ->merge(\App\Models\HistoricalEvent::whereTranslationLike('title', $q)->limit(self::LIMIT)->get()->map(fn ($x) => ['title' => $x->t('title'), 'meta' => 'Događaj · '.$x->dateLabel(), 'url' => route('admin.historical-events.edit', $x)]))
                ->merge(\App\Models\Place::where('name', 'like', $like)->limit(3)->get()->map(fn ($x) => ['title' => $x->label(), 'meta' => 'Mesto', 'url' => route('admin.places.edit', $x)]))
                ->take(self::LIMIT));
        }
        if ($this->user->hasPermission('retro.manage') && module_enabled('retro_features')) {
            $add('Kvizovi', \App\Models\Quiz::whereTranslationLike('title', $q)->limit(self::LIMIT)->get()
                ->map(fn ($x) => ['title' => $x->t('title'), 'meta' => $x->is_published ? 'Objavljen' : 'Nacrt', 'url' => route('admin.quizzes.edit', $x)]));
        }
        if ($this->user->hasPermission('community.manage') && module_enabled('community')) {
            $add('Nalozi slušalaca', \App\Models\Listener::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->limit(self::LIMIT)->get()
                ->map(fn ($x) => ['title' => $x->name, 'meta' => $x->email.($x->is_banned ? ' · blokiran' : ''), 'url' => route('admin.listeners.edit', $x)]));
        }
        if ($this->user->hasPermission('automation.manage') && module_enabled('automation')) {
            $add('Radio Automation', collect()
                ->merge(\App\Models\RotationCategory::where('name', 'like', $like)->limit(3)->get()->map(fn ($x) => ['title' => $x->name, 'meta' => 'Kategorija rotacije', 'url' => route('admin.rotation-categories.edit', $x)]))
                ->merge(\App\Models\RotationClock::where('name', 'like', $like)->limit(3)->get()->map(fn ($x) => ['title' => $x->name, 'meta' => 'Satni šablon', 'url' => route('admin.rotation-clocks.edit', $x)])));
        }
        if ($this->user->hasPermission('articles.manage') || $this->user->hasPermission('articles.manage_own')) {
            $add('Članci', Article::whereTranslationLike('title', $q)
                ->when(! $this->user->hasPermission('articles.manage'), fn ($w) => $w->where('author_id', $this->user->id))
                ->latest('updated_at')->limit(self::LIMIT)->get()
                ->map(fn ($a) => ['title' => $a->t('title'), 'meta' => config('exyu.content_statuses')[$a->status] ?? $a->status, 'url' => route('admin.articles.edit', $a)]));
        }
        if ($this->user->hasPermission('pages.manage')) {
            $add('Stranice sajta', Page::whereTranslationLike('title', $q)->limit(self::LIMIT)->get()
                ->map(fn ($p) => ['title' => $p->t('title'), 'meta' => config('exyu.content_statuses')[$p->status] ?? $p->status, 'url' => route('admin.pages.edit', $p)]));
        }
        if ($this->user->hasPermission('users.manage')) {
            $add('Korisnici', User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->limit(self::LIMIT)->get()
                ->map(fn ($u) => ['title' => $u->name, 'meta' => $u->email, 'url' => route('admin.users.edit', $u), 'badge' => $u->is_active ? null : 'Neaktivan']));
        }
        if ($this->user->hasPermission('messages.moderate')) {
            $add('Poruke slušalaca', ListenerMessage::where(fn ($w) => $w->where('message', 'like', $like)->orWhere('name', 'like', $like))->latest('id')->limit(self::LIMIT)->get()
                ->map(fn ($m) => ['title' => Str::limit($m->message, 70), 'meta' => $m->name, 'url' => route('admin.moderation.index', ['type' => 'messages', 'q' => $q, 'status' => '']), 'badge' => ListenerMessage::STATUSES[$m->status] ?? $m->status]));
        }
        if ($this->user->hasPermission('requests.moderate') && module_enabled('requests')) {
            $add('Muzičke želje', MusicRequest::where(fn ($w) => $w->where('artist_name', 'like', $like)->orWhere('track_title', 'like', $like)->orWhere('name', 'like', $like))->latest('id')->limit(self::LIMIT)->get()
                ->map(fn ($m) => ['title' => $m->artist_name.' – '.$m->track_title, 'meta' => $m->name, 'url' => route('admin.moderation.index', ['type' => 'requests', 'q' => $q, 'status' => '']), 'badge' => ListenerMessage::STATUSES[$m->status] ?? $m->status]));
        }
        if ($this->user->hasPermission('ads.manage') && module_enabled('advertising')) {
            $add('Reklame i kampanje', Advertisement::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('campaign', 'like', $like))->limit(self::LIMIT)->get()
                ->map(fn ($a) => ['title' => $a->name, 'meta' => $a->campaign, 'url' => route('admin.advertisements.edit', $a)]));
            $add('Oglašivači', Advertiser::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('company', 'like', $like))->limit(self::LIMIT)->get()
                ->map(fn ($a) => ['title' => $a->name, 'meta' => $a->company, 'url' => route('admin.advertisers.edit', $a)]));
        }
        if ($this->user->hasPermission('settings.manage')) {
            $hits = [];
            foreach (config('exyu_settings') as $group => $def) {
                foreach ($def['fields'] as $key => $field) {
                    if (str_contains(mb_strtolower(($field['label'] ?? '').' '.$key), $needle)) {
                        $hits[] = ['title' => $field['label'] ?? $key, 'meta' => $def['label'] ?? $group, 'url' => route('admin.settings.edit', $group)];
                    }
                }
            }
            $add('Podešavanja', array_slice($hits, 0, 8));
        }

        return $groups;
    }
}

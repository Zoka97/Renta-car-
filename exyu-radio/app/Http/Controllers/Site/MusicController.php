<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Track;
use App\Services\SeoManager;
use Illuminate\Http\Request;

class MusicController extends Controller
{
    public function index(Request $request, SeoManager $seo)
    {
        $seo->title(__('Muzička arhiva'))->description(__('Pretražite ExYu izvođače, albume i pesme: godine izdanja, trajanje i istorija emitovanja.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('archive', [], $l)])->all());

        $q = trim((string) $request->query('q', ''));
        $genre = $request->query('genre');
        $decade = $request->integer('decade') ?: null;
        $in = in_array($request->query('in'), ['tracks', 'artists', 'albums'], true) ? $request->query('in') : 'tracks';

        $tracks = Track::with(['artist', 'album.cover', 'cover', 'genre'])
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%$q%")
                ->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$q%"))
                ->orWhereHas('album', fn ($a) => $a->where('title', 'like', "%$q%"))))
            ->when($genre, fn ($w) => $w->whereHas('genre', fn ($g) => $g->where('slug', $genre)))
            ->when($decade, fn ($w) => $w->whereBetween('release_year', [$decade, $decade + 9]))
            ->orderBy('title')->paginate(30, ['*'], 'tp')->withQueryString();

        $artists = Artist::withCount('tracks')->when($q, fn ($w) => $w->where('name', 'like', "%$q%"))->orderBy('name')->paginate(24, ['*'], 'ap')->withQueryString();
        $albums = Album::with('artist', 'cover')->when($q, fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$q%")))
            ->when($decade, fn ($w) => $w->whereBetween('release_year', [$decade, $decade + 9]))
            ->orderByDesc('release_year')->paginate(24, ['*'], 'lp')->withQueryString();

        return view('site.archive', [
            'q' => $q, 'in' => $in, 'genre' => $genre, 'decade' => $decade,
            'tracks' => $tracks, 'artists' => $artists, 'albums' => $albums,
            'genres' => Genre::orderBy('slug')->get(),
        ]);
    }

    public function artist(string $slug, SeoManager $seo)
    {
        $artist = Artist::where('slug', $slug)->with(['albums.cover', 'albums.recordLabel', 'tracks.album', 'image', 'seo'])->firstOrFail();
        if (module_enabled('encyclopedia')) {
            $artist->load(['originPlace', 'members.member', 'memberships.band', 'performances.edition.festival', 'performances.track', 'events', 'sources', 'videos', 'articles.categories', 'articles.cover']);
        }
        if (module_enabled('retro_features')) {
            $artist->load(['archiveItems.media']);
        }
        $seo->fromModel($artist, $artist->name, $artist->t('bio') ?: __('Pesme i albumi izvođača :name u ExYu Radio muzičkoj arhivi.', ['name' => $artist->name]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'), lroute('archive'))->breadcrumb($artist->name)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $artist->url($l)])->all());
        if ($artist->image) {
            $seo->image($artist->image->url());
        }
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'MusicGroup', 'name' => $artist->name, 'url' => $artist->url(),
            'image' => $artist->image?->url(), 'foundingDate' => $artist->active_from ? (string) $artist->active_from : null]));

        return view('site.artist', compact('artist'));
    }

    public function album(string $slug, SeoManager $seo)
    {
        $album = Album::where('slug', $slug)->with(['artist', 'tracks', 'cover', 'genre', 'recordLabel'])->firstOrFail();
        $seo->title($album->title.' – '.$album->artist->name)->description($album->t('description') ?: __('Album :title (:year) – :artist.', ['title' => $album->title, 'year' => $album->release_year, 'artist' => $album->artist->name]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'), lroute('archive'))->breadcrumb($album->artist->name, $album->artist->url())->breadcrumb($album->title)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $album->url($l)])->all());
        if ($album->cover) {
            $seo->image($album->cover->url());
        }
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'MusicAlbum', 'name' => $album->title, 'byArtist' => ['@type' => 'MusicGroup', 'name' => $album->artist->name],
            'datePublished' => $album->release_year ? (string) $album->release_year : null, 'recordLabel' => $album->labelName() ? ['@type' => 'Organization', 'name' => $album->labelName()] : null, 'numTracks' => $album->tracks->count(), 'image' => $album->cover?->url()]));

        return view('site.album', compact('album'));
    }
}

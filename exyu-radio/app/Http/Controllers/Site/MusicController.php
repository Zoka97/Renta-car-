<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Track;
use App\Services\ArchiveSearch;
use App\Services\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MusicController extends Controller
{
    public const DECADES = [1950, 1960, 1970, 1980, 1990, 2000, 2010, 2020];

    public function index(Request $request, SeoManager $seo, ArchiveSearch $search)
    {
        $seo->title(__('Muzička arhiva'))->description(__('Pretražite ExYu izvođače, albume i pesme: godine izdanja, trajanje i istorija emitovanja.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('archive', [], $l)])->all());

        if (collect($request->query())->except('tp', 'ap', 'lp')->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty()) {
            $seo->noindex(); // search and filter results are not indexed (duplicate, endless combinations)
        }
        $q = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $decade = in_array($request->integer('decade'), self::DECADES, true) ? $request->integer('decade') : null;
        $in = in_array($request->query('in'), ['tracks', 'artists', 'albums'], true) ? $request->query('in') : null;
        $f = [
            'genre' => $request->query('genre') ? (string) $request->query('genre') : null,
            'decade' => $decade,
            'country' => $request->query('country') ? Str::limit((string) $request->query('country'), 80, '') : null,
            'kind' => $request->query('kind'), 'role' => $request->query('role'),
            'letter' => preg_match('/^[a-z0-9]$/', (string) $request->query('letter')) ? $request->query('letter') : null,
            'played' => $request->boolean('played'),
            'sort' => array_key_exists((string) $request->query('sort'), ArchiveSearch::SORTS) ? $request->query('sort') : 'relevance',
        ];
        $tracks = $search->tracks($q, $f)->paginate(30, ['*'], 'tp')->withQueryString();
        $artists = $search->artists($q, $f)->paginate(24, ['*'], 'ap')->withQueryString();
        $albums = $search->albums($q, $f)->paginate(24, ['*'], 'lp')->withQueryString();
        $counts = ['tracks' => $tracks->total(), 'artists' => $artists->total(), 'albums' => $albums->total()];
        // Without a chosen tab: songs, unless the search is clearly about an artist or an album.
        $in ??= $counts['tracks'] === 0 ? ($counts['artists'] > 0 ? 'artists' : ($counts['albums'] > 0 ? 'albums' : 'tracks')) : 'tracks';
        $top = $q !== '' && $f['letter'] === null ? $artists->getCollection()->first(fn ($a) => str_contains((string) $a->search_key, ' '.ArchiveSearch::norm($q).' ')) : null;

        return view('site.archive', [
            'q' => $q, 'in' => $in, 'f' => $f, 'genre' => $f['genre'], 'decade' => $decade, 'counts' => $counts, 'top' => $top,
            'tracks' => $tracks, 'artists' => $artists, 'albums' => $albums,
            'genres' => Genre::orderBy('slug')->get(),
            'countries' => Artist::whereNotNull('country')->where('country', '!=', '')->selectRaw('country, count(*) as n')->groupBy('country')->orderByDesc('n')->limit(12)->pluck('country'),
            'totals' => Cache::remember('archive.totals', 600, fn () => ['tracks' => Track::count(), 'artists' => Artist::count(), 'albums' => Album::count()]),
        ]);
    }

    /** Suggestions while typing (JSON). */
    public function suggest(Request $request, ArchiveSearch $search)
    {
        return response()->json($search->suggest(Str::limit((string) $request->query('q', ''), 100, '')))
            ->header('Cache-Control', 'public, max-age=60');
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
        $d = app(\App\Services\Archive\SongDetails::class)->album($album);
        $seo->title($album->title.' – '.$album->artist->name)->description($album->t('description') ?: __('Album :title (:year) – :artist.', ['title' => $album->title, 'year' => $album->release_year, 'artist' => $album->artist->name]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'), lroute('archive'))->breadcrumb($album->artist->name, $album->artist->url())->breadcrumb($album->title)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $album->url($l)])->all());
        if ($album->cover) {
            $seo->image($album->cover->url());
        }
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'MusicAlbum', 'name' => $album->title, 'byArtist' => ['@type' => 'MusicGroup', 'name' => $album->artist->name],
            'datePublished' => $album->release_year ? (string) $album->release_year : null, 'recordLabel' => $album->labelName() ? ['@type' => 'Organization', 'name' => $album->labelName()] : null, 'numTracks' => $d['songs']->count(), 'image' => $album->cover?->url()]));

        return view('site.album', $d);
    }

    /** 2.7.5: the page of a song – all details, releases (also compilations) and facts with sources. */
    public function song(string $slug, SeoManager $seo, \App\Services\Archive\SongDetails $details)
    {
        $track = Track::where('slug', $slug)->with('artist')->firstOrFail();
        abort_unless($track->artist, 404);
        $d = $details->track($track);
        $year = $track->release_year ?? $d['original']?->release_year;
        $seo->title($track->title.' – '.$track->artist->name)
            ->description(__('Pesma „:title“ (:artist:year) – autori, album, izdanja i zanimljivosti u ExYu Radio muzičkoj arhivi.', ['title' => $track->title, 'artist' => $track->artist->name, 'year' => $year ? ', '.$year : '']))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzička arhiva'), lroute('archive'))->breadcrumb($track->artist->name, $track->artist->url())->breadcrumb($track->title)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $track->url($l)])->all());
        if ($img = $d['original']?->cover ?? $track->cover ?? $track->artist->image) {
            $seo->image($img->url());
        }
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'MusicRecording', 'name' => $track->title, 'url' => $track->url(),
            'byArtist' => ['@type' => 'MusicGroup', 'name' => $track->artist->name], 'inAlbum' => $d['original'] ? ['@type' => 'MusicAlbum', 'name' => $d['original']->title] : null,
            'duration' => $track->duration_seconds ? 'PT'.intdiv($track->duration_seconds, 60).'M'.($track->duration_seconds % 60).'S' : null, 'datePublished' => $year ? (string) $year : null]));

        return view('site.song', $d);
    }

    /** Quick panel (HTML fragment) opened when a listener clicks a song anywhere on the site. */
    public function songPanel(Track $track, \App\Services\Archive\SongDetails $details)
    {
        abort_unless($track->artist, 404);

        return response()->view('site.partials.song-panel', $details->track($track))->header('X-Robots-Tag', 'noindex');
    }

    public function albumPanel(Album $album, \App\Services\Archive\SongDetails $details)
    {
        abort_unless($album->artist, 404);

        return response()->view('site.partials.album-panel', $details->album($album))->header('X-Robots-Tag', 'noindex');
    }
}

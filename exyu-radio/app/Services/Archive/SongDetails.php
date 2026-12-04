<?php

namespace App\Services\Archive;

use App\Models\Album;
use App\Models\ArtistMember;
use App\Models\ChartSnapshotEntry;
use App\Models\EncyclopediaImportItem;
use App\Models\SongOfDay;
use App\Models\Track;
use App\Models\TrackHistory;
use Illuminate\Support\Collection;

/**
 * Everything a listener sees about a song or an album (2.7.5): data from the archive and the encyclopedia,
 * the releases (also compilations), radio statistics and facts – each fact with its source.
 * Nothing here is generated: missing data is simply not shown.
 */
class SongDetails
{
    public function track(Track $track): array
    {
        $track->load(['artist.image', 'album.cover', 'album.recordLabel', 'genre', 'cover',
            'releases' => fn ($q) => $q->with(['cover', 'artist', 'recordLabel']),
            'facts' => fn ($q) => $q->active(),
            'performances.edition.festival',
            'articles' => fn ($q) => $q->visibleIn()->with('cover')->latest('published_at')->limit(3)]);
        $original = $track->album;
        $others = $track->releases->reject(fn (Album $a) => $original && $a->id === $original->id)->values();
        if (! $original && $others->isNotEmpty()) {
            $original = $others->first(fn (Album $a) => ! in_array($a->type, ['compilation', 'live'], true)) ?? null;
            $others = $others->reject(fn (Album $a) => $original && $a->id === $original->id)->values();
        }
        $chart = ChartSnapshotEntry::where('track_id', $track->id)->selectRaw('min(position) as best, count(*) as weeks')->first();
        $this->requestFacts($track);

        return [
            'track' => $track,
            'original' => $original,
            'compilations' => $others,
            'lineup' => $this->lineup($track->artist_id, $track->release_year ?? $original?->release_year),
            'facts' => $track->facts,
            'performances' => $track->performances->filter(fn ($p) => $p->edition)->sortBy(fn ($p) => $p->edition->year)->values(),
            'articles' => $track->articles->merge($original ? $original->articles()->visibleIn()->with('cover')->latest('published_at')->limit(2)->get() : collect())->unique('id')->take(3),
            'stats' => [
                'plays' => (int) $track->play_count,
                'last_played' => $track->last_played_at ?? TrackHistory::where('track_id', $track->id)->max('played_at'),
                'chart_best' => $chart?->weeks ? (int) $chart->best : null,
                'chart_weeks' => (int) ($chart?->weeks ?? 0),
                'song_of_day' => SongOfDay::where('track_id', $track->id)->orderByDesc('day')->value('day'),
            ],
            'requestable' => \App\Models\RequestQueueItem::trackIsBroadcastable($track),
        ];
    }

    public function album(Album $album): array
    {
        $album->load(['artist.image', 'cover', 'recordLabel', 'genre', 'tracks', 'tracklist.artist',
            'facts' => fn ($q) => $q->active(),
            'articles' => fn ($q) => $q->visibleIn()->with('cover')->latest('published_at')->limit(3)]);
        $songs = $album->songs();
        $ids = $songs->pluck('id');
        $alsoOn = $ids->isEmpty() ? collect() : Album::with(['cover', 'artist'])->whereKeyNot($album->id)
            ->whereIn('id', \DB::table('album_track')->whereIn('track_id', $ids)->select('album_id'))
            ->orderByRaw('release_year IS NULL')->orderBy('release_year')->limit(12)->get();
        $more = Album::with('cover')->where('artist_id', $album->artist_id)->whereKeyNot($album->id)
            ->where(fn ($q) => $q->whereNull('type')->orWhereNotIn('type', ['compilation']))
            ->orderByRaw('release_year IS NULL')->orderBy('release_year')->limit(12)->get();
        if ($album->musicbrainz_id && ! EncyclopediaImportItem::where('type', 'album_facts')->where('external_id', $album->musicbrainz_id)->exists()) {
            app(\App\Services\Encyclopedia\MusicBrainzImporter::class)->enqueue('album_facts', $album->musicbrainz_id, $album->title, 5);
        }

        return [
            'album' => $album,
            'songs' => $songs,
            'total' => (int) $songs->sum('duration_seconds'),
            'various' => $songs->pluck('artist_id')->unique()->count() > 1,
            'lineup' => $album->artist?->kind === 'band' ? $this->lineup($album->artist_id, $album->release_year) : collect(),
            'facts' => $album->facts,
            'alsoOn' => $alsoOn,
            'more' => $more,
            'articles' => $album->articles,
        ];
    }

    /** Band members in the year of the recording (only when the membership years are known or open). */
    public function lineup(?int $bandId, ?int $year): Collection
    {
        if (! $bandId || ! $year) {
            return collect();
        }

        return ArtistMember::with('member')->where('band_id', $bandId)
            ->where(fn ($q) => $q->whereNull('from_year')->orWhere('from_year', '<=', $year))
            ->where(fn ($q) => $q->whereNull('to_year')->orWhere('to_year', '>=', $year))
            ->where(fn ($q) => $q->whereNotNull('from_year')->orWhereNotNull('to_year'))
            ->orderBy('sort_order')->get()->filter(fn ($m) => $m->member)->values();
    }

    /** The first time a listener opens a song from MusicBrainz, its facts are looked up (first in the queue). */
    private function requestFacts(Track $track): void
    {
        if ($track->musicbrainz_id && ! EncyclopediaImportItem::where('type', 'song_facts')->where('external_id', $track->musicbrainz_id)->exists()) {
            app(\App\Services\Encyclopedia\MusicBrainzImporter::class)->enqueue('song_facts', $track->musicbrainz_id, $track->title, 5);
        }
    }
}

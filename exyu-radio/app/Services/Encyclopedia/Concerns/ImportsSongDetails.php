<?php

namespace App\Services\Encyclopedia\Concerns;

use App\Models\Album;
use App\Models\Artist;
use App\Models\EncyclopediaFact;
use App\Models\EncyclopediaImportItem;
use App\Models\Track;
use App\Services\Encyclopedia\MusicBrainzException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 2.7.5 – details of songs and albums for listeners, part of the MusicBrainz import.
 *
 *  - appearances:  on which other releases (compilations, singles, festival records) the archive's songs appear;
 *  - song_facts:   the composition (MusicBrainz "work"), other artists who recorded it, and awards / festivals
 *                  from Wikidata;
 *  - album_facts:  number of editions of an album, and awards, studio and producer from Wikidata.
 *
 * Facts are short sentences built from structured data, each with a link to its record. Nothing is written by AI.
 */
trait ImportsSongDetails
{
    /** MusicBrainz "Various Artists" – the artist of compilations by several performers. */
    public const VARIOUS_ARTISTS = '89ad4ac3-39f7-470e-963a-56509c546377';

    /** Release-group type → albums.type. */
    public static function albumType(array $g): ?string
    {
        $secondary = array_map('strtolower', (array) ($g['secondary-types'] ?? []));
        foreach (['compilation', 'soundtrack', 'live'] as $t) {
            if (in_array($t, $secondary, true)) {
                return $t;
            }
        }

        return match (strtolower((string) ($g['primary-type'] ?? ''))) {
            'album' => 'album', 'ep' => 'ep', 'single' => 'single', default => null,
        };
    }

    /** Release order of the songs of a release (album_track). */
    private function linkTracklist(Album $album, array $rows): void
    {
        $now = now();
        foreach ($rows as $r) {
            DB::table('album_track')->updateOrInsert(['album_id' => $album->id, 'track_id' => $r['track_id']],
                ['position' => $r['position'], 'disc' => $r['disc'], 'updated_at' => $now, 'created_at' => $now]);
        }
    }

    /** Releases of an artist (own and those of other performers / various artists) on which archive songs appear. */
    public function importAppearances(string $mbid): array
    {
        $artist = Artist::where('musicbrainz_id', $mbid)->first();
        if (! $artist) {
            return ['skipped' => true, 'note' => 'Izvođač nije uvezen.'];
        }
        $map = Track::where('artist_id', $artist->id)->whereNotNull('musicbrainz_id')->pluck('id', 'musicbrainz_id')->all();
        if (! $map) {
            return ['skipped' => true, 'note' => 'Izvođač nema pesama povezanih sa MusicBrainz-om.'];
        }
        $groups = [];
        foreach (['artist', 'track_artist'] as $by) {
            for ($offset = 0, $page = 0; $page < 8; $page++, $offset += 25) {
                try {
                    $data = $this->get('release', [$by => $mbid, 'inc' => 'release-groups+recordings+artist-credits', 'status' => 'official', 'limit' => 25, 'offset' => $offset]);
                } catch (MusicBrainzException $e) {
                    if ($by === 'track_artist') {
                        break; // releases of other performers are optional
                    }
                    throw $e;
                }
                $list = (array) ($data['releases'] ?? []);
                foreach ($list as $rel) {
                    $g = (array) ($rel['release-group'] ?? []);
                    if (empty($g['id'])) {
                        continue;
                    }
                    $rows = [];
                    foreach ((array) ($rel['media'] ?? []) as $mi => $medium) {
                        foreach ((array) ($medium['tracks'] ?? []) as $ti => $t) {
                            $rid = $t['recording']['id'] ?? null;
                            if ($rid && isset($map[$rid])) {
                                $rows[$map[$rid]] = ['track_id' => $map[$rid], 'position' => (int) ($t['position'] ?? $ti + 1) ?: null, 'disc' => count((array) $rel['media']) > 1 ? (int) ($medium['position'] ?? $mi + 1) : null];
                            }
                        }
                    }
                    if (! $rows) {
                        continue;
                    }
                    $date = (string) ($rel['date'] ?? '');
                    // one release per release group – the earliest one with a known date
                    if (! isset($groups[$g['id']]) || ($date !== '' && ($groups[$g['id']]['date'] === '' || $date < $groups[$g['id']]['date']))) {
                        $groups[$g['id']] = ['group' => $g, 'credit' => (array) ($rel['artist-credit'] ?? []), 'rows' => array_values($rows), 'date' => $date, 'release' => $rel['id'] ?? null];
                    }
                }
                if (count($list) < 25 || $offset + 25 >= (int) ($data['release-count'] ?? 0)) {
                    break;
                }
            }
        }

        $linked = 0;
        $created = 0;
        $cfg = self::config();
        foreach ($groups as $rgid => $x) {
            $g = $x['group'];
            $album = Album::where('musicbrainz_id', $rgid)->first();
            if (! $album) {
                $owner = $this->releaseArtist($x['credit'], $artist);
                $title = Str::limit(trim((string) ($g['title'] ?? '')), 200, '');
                if (! $owner || $title === '') {
                    continue;
                }
                $album = Album::create(['artist_id' => $owner->id, 'title' => $title, 'slug' => $this->slug(Album::class, $owner->name.' '.$title, 220),
                    'release_year' => $this->year($g['first-release-date'] ?? null) ?? $this->year($x['date']), 'musicbrainz_id' => $rgid, 'type' => self::albumType($g)]);
                $this->source($album, 'https://musicbrainz.org/release-group/'.$rgid, 'MusicBrainz – '.$title);
                $created++;
                $this->stats['releases'] = ($this->stats['releases'] ?? 0) + 1;
                if ($cfg['images_covers']) {
                    $this->enqueue('cover', $rgid, $title.' – '.$owner->name, 65);
                }
            } elseif (! $album->type && ($type = self::albumType($g))) {
                $album->forceFill(['type' => $type])->saveQuietly();
            }
            $before = DB::table('album_track')->where('album_id', $album->id)->count();
            $this->linkTracklist($album, $x['rows']);
            $linked += DB::table('album_track')->where('album_id', $album->id)->count() - $before;
        }

        return ['releases' => count($groups), 'albums_created' => $created, 'links' => $linked];
    }

    /** The artist of a release: this artist, "Razni izvođači" (various artists) or another artist already in the encyclopedia. */
    private function releaseArtist(array $credit, Artist $self): ?Artist
    {
        $id = $credit[0]['artist']['id'] ?? null;
        if (! $id || $id === $self->musicbrainz_id) {
            return $self;
        }
        if ($id === self::VARIOUS_ARTISTS) {
            return Artist::firstOrCreate(['musicbrainz_id' => self::VARIOUS_ARTISTS], ['name' => 'Razni izvođači', 'slug' => $this->slug(Artist::class, 'razni-izvodjaci', 170), 'kind' => 'band']);
        }

        return Artist::where('musicbrainz_id', $id)->first();
    }

    /** Facts about a song: other recordings (covers) and awards / festivals of the composition. */
    public function importSongFacts(string $rid): array
    {
        $track = Track::with('artist')->where('musicbrainz_id', $rid)->first();
        if (! $track || ! $track->artist) {
            return ['skipped' => true, 'note' => 'Pesma nije u arhivi.'];
        }
        try {
            $rec = $this->get('recording/'.$rid, ['inc' => 'work-rels+url-rels']);
        } catch (MusicBrainzException $e) {
            if ($e->getCode() === 404) {
                return ['skipped' => true, 'note' => 'Snimak više ne postoji u MusicBrainz-u (spojen ili obrisan).'];
            }
            throw $e;
        }
        $work = collect((array) ($rec['relations'] ?? []))->first(fn ($r) => ($r['type'] ?? '') === 'performance' && ! empty($r['work']['id']));
        $wid = $work['work']['id'] ?? null;
        $facts = 0;
        if ($wid && $track->work_mbid !== $wid) {
            $track->forceFill(['work_mbid' => $wid])->saveQuietly();
        }
        $wikidata = $this->wikidataLink((array) ($rec['relations'] ?? []));
        if ($wid) {
            try {
                $w = $this->get('work/'.$wid, ['inc' => 'url-rels']);
                $wikidata ??= $this->wikidataLink((array) ($w['relations'] ?? []));
            } catch (MusicBrainzException $e) {
                if ($e->getCode() !== 404) {
                    throw $e;
                }
            }
            $facts += $this->coverFact($track, $wid);
        }
        if ($wikidata) {
            $facts += $this->wikidataFacts($track, $wikidata, ['P166' => 'award', 'P1411' => 'nomination', 'P1344' => 'festival']);
        }
        $this->stats['facts'] = ($this->stats['facts'] ?? 0) + $facts;

        return ['work' => $wid, 'wikidata' => $wikidata, 'facts' => $facts];
    }

    /** Facts about an album: number of editions; awards, studio and producer from Wikidata. */
    public function importAlbumFacts(string $rgid): array
    {
        $album = Album::where('musicbrainz_id', $rgid)->first();
        if (! $album) {
            return ['skipped' => true, 'note' => 'Album nije u enciklopediji.'];
        }
        $facts = 0;
        $list = collect((array) ($this->get('release', ['release-group' => $rgid, 'limit' => 100])['releases'] ?? []))->filter(fn ($r) => ($r['status'] ?? 'Official') === 'Official');
        $years = $list->map(fn ($r) => $this->year($r['date'] ?? null))->filter()->sort()->values();
        if ($list->count() >= 2) {
            $range = $years->count() ? ($years->first() === $years->last() ? ' ('.$years->first().'.)' : ' ('.$years->first().'–'.$years->last().')') : '';
            EncyclopediaFact::remember($album, 'releases', 'count', [
                'sr' => 'Album je objavljen u '.$list->count().' '.(in_array($list->count() % 10, [2, 3, 4], true) && ! in_array($list->count() % 100, [12, 13, 14], true) ? 'različita' : 'različitih').' izdanja'.$range.'.',
                'en' => 'The album was released in '.$list->count().' different editions'.$range.'.',
            ], 'https://musicbrainz.org/release-group/'.$rgid, 'MusicBrainz', 'musicbrainz', 50);
            $facts++;
        }
        try {
            $g = $this->get('release-group/'.$rgid, ['inc' => 'url-rels']);
        } catch (MusicBrainzException $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }
            $g = [];
        }
        if (! $album->type && ($type = self::albumType($g))) {
            $album->forceFill(['type' => $type])->saveQuietly();
        }
        if ($wd = $this->wikidataLink((array) ($g['relations'] ?? []))) {
            $facts += $this->wikidataFacts($album, $wd, ['P166' => 'award', 'P1411' => 'nomination', 'P483' => 'recorded_at', 'P162' => 'producer']);
        }
        $this->stats['facts'] = ($this->stats['facts'] ?? 0) + $facts;

        return ['facts' => $facts];
    }

    /** "Other artists who recorded the song" – recordings of the same composition by other performers. */
    private function coverFact(Track $track, string $wid): int
    {
        try {
            $data = $this->get('recording', ['work' => $wid, 'inc' => 'artist-credits', 'limit' => 100]);
        } catch (MusicBrainzException $e) {
            return 0; // the composition has no other recordings listed (or the browse is not available)
        }
        $own = $track->artist->musicbrainz_id;
        $names = collect((array) ($data['recordings'] ?? []))
            ->map(fn ($r) => (array) ($r['artist-credit'] ?? []))
            ->reject(fn ($c) => ! $c || collect($c)->contains(fn ($x) => ($x['artist']['id'] ?? null) === $own || ($x['artist']['id'] ?? null) === null))
            ->map(fn ($c) => trim(collect($c)->map(fn ($x) => ($x['name'] ?? $x['artist']['name'] ?? '').($x['joinphrase'] ?? ''))->implode('')))
            ->filter()->unique(fn ($n) => Str::lower(Str::ascii($n)))->values();
        if ($names->isEmpty()) {
            return 0;
        }
        $shown = $names->take(8)->implode(', ');
        $more = $names->count() > 8 ? $names->count() - 8 : 0;
        EncyclopediaFact::remember($track, 'covers', 'work', [
            'sr' => 'Pesmu su snimili i drugi izvođači: '.$shown.($more ? ' i još '.$more : '').'.',
            'en' => 'Other artists who recorded the song: '.$shown.($more ? ' and '.$more.' more' : '').'.',
        ], 'https://musicbrainz.org/work/'.$wid, 'MusicBrainz', 'musicbrainz', 10);

        return 1;
    }

    private function wikidataLink(array $relations): ?string
    {
        foreach ($relations as $r) {
            if (($r['type'] ?? '') === 'wikidata' && preg_match('~(Q\d+)~', (string) ($r['url']['resource'] ?? ''), $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /** Facts from Wikidata statements (item values with their year / ranking), with the Wikidata page as source. */
    private function wikidataFacts(\Illuminate\Database\Eloquent\Model $subject, string $q, array $props): int
    {
        $entity = data_get($this->fetchJson('https://www.wikidata.org/wiki/Special:EntityData/'.$q.'.json'), 'entities.'.$q);
        if (! $entity) {
            return 0;
        }
        $rows = [];
        foreach ($props as $p => $kind) {
            foreach (array_slice((array) data_get($entity, 'claims.'.$p, []), 0, 6) as $c) {
                $id = data_get($c, 'mainsnak.datavalue.value.id');
                if (! $id || ($c['rank'] ?? 'normal') === 'deprecated') {
                    continue;
                }
                $time = (string) (data_get($c, 'qualifiers.P585.0.datavalue.value.time') ?? data_get($c, 'qualifiers.P580.0.datavalue.value.time') ?? '');
                $rows[] = ['kind' => $kind, 'id' => $id, 'year' => preg_match('/^\+?(\d{4})/', $time, $m) ? (int) $m[1] : null,
                    'rank' => ($r = data_get($c, 'qualifiers.P1352.0.datavalue.value.amount')) ? (int) ltrim((string) $r, '+') : null];
            }
        }
        if (! $rows) {
            return 0;
        }
        $labels = $this->wikidataLabels(array_unique(array_column($rows, 'id')));
        $url = 'https://www.wikidata.org/wiki/'.$q;
        $n = 0;
        foreach ($rows as $i => $r) {
            $l = $labels[$r['id']] ?? null;
            if (! $l) {
                continue;
            }
            $y = $r['year'] ? ' ('.$r['year'].')' : '';
            [$sr, $en] = match ($r['kind']) {
                'award' => ['Nagrada: '.$l['sr'].$y.'.', 'Award: '.$l['en'].$y.'.'],
                'nomination' => ['Nominacija: '.$l['sr'].$y.'.', 'Nomination: '.$l['en'].$y.'.'],
                'festival' => ['Učešće: '.$l['sr'].$y.($r['rank'] ? ', '.$r['rank'].'. mesto' : '').'.', 'Took part in: '.$l['en'].$y.($r['rank'] ? ', place '.$r['rank'] : '').'.'],
                'recorded_at' => ['Snimano u: '.$l['sr'].'.', 'Recorded at: '.$l['en'].'.'],
                'producer' => ['Producent: '.$l['sr'].'.', 'Producer: '.$l['en'].'.'],
            };
            EncyclopediaFact::remember($subject, $r['kind'], $r['id'].':'.$r['year'], ['sr' => $sr, 'en' => $en], $url, 'Wikidata', 'wikidata', 20 + $i);
            $n++;
        }

        return $n;
    }

    /** Labels of Wikidata items: Serbian Latin (or Serbo-Croatian / Croatian / Bosnian, or Serbian Cyrillic transliterated), English. */
    private function wikidataLabels(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 40) as $chunk) {
            $data = $this->fetchJson('https://www.wikidata.org/w/api.php', ['action' => 'wbgetentities', 'ids' => implode('|', $chunk), 'props' => 'labels',
                'languages' => 'sr-el|sh|hr|bs|sr|en', 'format' => 'json']);
            foreach ((array) ($data['entities'] ?? []) as $id => $e) {
                $l = (array) ($e['labels'] ?? []);
                $local = $l['sr-el']['value'] ?? $l['sh']['value'] ?? $l['hr']['value'] ?? $l['bs']['value'] ?? (isset($l['sr']['value']) ? self::latin($l['sr']['value']) : null);
                $en = $l['en']['value'] ?? null;
                if ($local || $en) {
                    $out[$id] = ['sr' => Str::limit($local ?? $en, 150, ''), 'en' => Str::limit($en ?? $local, 150, '')];
                }
            }
        }

        return $out;
    }

    /** Serbian Cyrillic → Latin. */
    public static function latin(string $s): string
    {
        $map = ['Љ' => 'Lj', 'Њ' => 'Nj', 'Џ' => 'Dž', 'љ' => 'lj', 'њ' => 'nj', 'џ' => 'dž', 'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Ђ' => 'Đ', 'Е' => 'E', 'Ж' => 'Ž', 'З' => 'Z', 'И' => 'I',
            'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'Ћ' => 'Ć', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C', 'Ч' => 'Č', 'Ш' => 'Š',
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž', 'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p',
            'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'č', 'ш' => 'š'];

        return strtr($s, $map);
    }

    /**
     * Brings what was imported before 2.7.5 up to date: album types and song order, compilations and other releases,
     * facts about albums and about the radio's own songs. Runs as a normal import job (progress bar + notification).
     */
    public function seedUpgrade(): int
    {
        $n = 0;
        $queue = function (string $type, string $id, ?string $label, int $prio) use (&$n) {
            $item = EncyclopediaImportItem::firstOrCreate(['source' => 'musicbrainz', 'type' => $type, 'external_id' => mb_substr($id, 0, 191)], ['label' => $label ? Str::limit($label, 250, '') : null, 'priority' => $prio]);
            if ($item->wasRecentlyCreated) {
                $n++;
            } elseif ($item->status !== 'pending' && in_array($type, ['albums', 'release_group'], true)) {
                $item->forceFill(['status' => 'pending', 'attempts' => 0, 'error' => null, 'priority' => $prio])->save();
                $n++;
            }
        };
        $tracks = self::config()['tracks'];
        Artist::whereNotNull('musicbrainz_id')->where('musicbrainz_id', '!=', self::VARIOUS_ARTISTS)->select(['id', 'name', 'musicbrainz_id'])
            ->chunkById(500, fn ($rows) => $rows->each(function ($a) use ($queue) {
                $queue('albums', $a->musicbrainz_id, $a->name, 70);
                $queue('appearances', $a->musicbrainz_id, $a->name, 75);
            }));
        Album::whereNotNull('musicbrainz_id')->select(['id', 'title', 'musicbrainz_id'])->chunkById(500, fn ($rows) => $rows->each(function ($al) use ($queue, $tracks) {
            if ($tracks && ! DB::table('album_track')->where('album_id', $al->id)->exists()) {
                $queue('release_group', $al->musicbrainz_id, $al->title, 72);
            }
            $queue('album_facts', $al->musicbrainz_id, $al->title, 78);
        }));
        Track::library()->whereNotNull('musicbrainz_id')->select(['id', 'title', 'musicbrainz_id'])
            ->chunkById(500, fn ($rows) => $rows->each(fn ($t) => $queue('song_facts', $t->musicbrainz_id, $t->title, 80)));

        return $n;
    }

    /** Once after the update to 2.7.5: when MusicBrainz data was already imported, the archive is brought up to date by itself. */
    public function upgradeIfNeeded(): ?int
    {
        if (setting('encyclopedia.details_version') === '2.7.5') {
            return null;
        }
        app(\App\Support\Settings::class)->set('encyclopedia.details_version', '2.7.5', 'encyclopedia');
        if (! Artist::whereNotNull('musicbrainz_id')->exists()) {
            return null;
        }
        $n = $this->seedUpgrade();
        if ($n && ! self::job()) {
            $this->start(null);
        }

        return $n;
    }
}

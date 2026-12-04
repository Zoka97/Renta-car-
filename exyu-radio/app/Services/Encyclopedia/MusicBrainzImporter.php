<?php

namespace App\Services\Encyclopedia;

use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\EncyclopediaImportItem;
use App\Models\EncyclopediaSource;
use App\Models\Label;
use App\Models\Media;
use App\Models\Track;
use App\Services\Ai\EncyclopediaCurator;
use App\Services\MediaService;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Import of the ExYu music encyclopedia from MusicBrainz (2.7.1).
 *
 * MusicBrainz is an open music database (core data CC0, free to reuse). Nothing here is written by AI or invented:
 * every value comes from a MusicBrainz record, and every imported entry gets a link to that record as its source.
 *
 * Rules:
 *  - only EMPTY fields are filled; existing data and fields an editor confirmed are never changed;
 *  - entries are matched by MusicBrainz ID, then by normalised name, so nothing is created twice;
 *  - catalogue songs (no audio) are marked origin=musicbrainz, broadcast rights "unknown" and not requestable,
 *    so the radio automation and listener requests never use them;
 *  - the public MusicBrainz API allows 1 request per second: the importer waits between requests, retries on 503
 *    and runs as one process at a time (cache lock), in short batches from the scheduler.
 *
 * Work is a queue (encyclopedia_import_items): match existing artists → search by country → artist details and
 * members → discography (albums, EPs) → for each album the earliest official release with label, format,
 * catalogue number and tracklist (with composer, lyricist and arranger when MusicBrainz has them).
 */
class MusicBrainzImporter
{
    use Concerns\ImportsSongDetails;

    public const API = 'https://musicbrainz.org/ws/2/';

    /** MusicBrainz country codes of the ex-Yu scene => country name in the encyclopedia. */
    public const COUNTRIES = ['YU' => 'Jugoslavija', 'RS' => 'Srbija', 'HR' => 'Hrvatska', 'BA' => 'Bosna i Hercegovina', 'SI' => 'Slovenija',
        'ME' => 'Crna Gora', 'MK' => 'Severna Makedonija', 'CS' => 'Srbija i Crna Gora', 'XK' => 'Kosovo'];

    public const DEFAULTS = ['enabled' => false, 'countries' => ['YU', 'RS', 'HR', 'BA', 'SI', 'ME', 'MK', 'CS'], 'year_from' => 1950, 'year_to' => 2000,
        'members' => true, 'tracks' => true, 'compilations' => false, 'live' => true, 'minutes' => 9,
        'images_covers' => true, 'images_artists' => true, 'images_mode' => 'auto',
        'appearances' => true, 'facts' => true];

    /** 2.7.4: how downloaded pictures are used. */
    public const IMAGE_MODES = ['auto' => 'Odmah na sajt', 'review' => 'Prvo ih odobravam ja'];

    public const IMAGE_FOLDER = 'enciklopedija';

    /** Seconds between requests (MusicBrainz allows 1 per second); 0 in tests. */
    public float $minInterval = 1.1;

    private float $lastRequest = 0;

    /** @var array<string,int>|null name key => artist id */
    private ?array $artistKeys = null;

    private array $stats = [];

    public function __construct(private EncyclopediaCurator $curator) {}

    public static function config(): array
    {
        $c = setting('encyclopedia.import');
        $c = is_array($c) ? $c : (is_string($c) && $c !== '' ? (json_decode($c, true) ?: []) : []);

        return array_merge(self::DEFAULTS, $c);
    }

    public static function saveConfig(array $c): void
    {
        app(Settings::class)->set('encyclopedia.import', array_merge(self::config(), $c), 'encyclopedia');
    }

    // ================================================================== queue

    /** Puts the starting steps in the queue: existing artists without a MusicBrainz ID, then one search per country. */
    public function seed(): int
    {
        $cfg = self::config();
        $n = 0;
        Artist::whereNull('musicbrainz_id')->orderBy('id')->select(['id', 'name'])->chunkById(500, function ($rows) use (&$n) {
            foreach ($rows as $a) {
                $n += (int) $this->enqueue('match', 'local:'.$a->id, $a->name, 10);
            }
        });
        foreach ((array) $cfg['countries'] as $cc) {
            if (isset(self::COUNTRIES[$cc])) {
                $n += (int) $this->enqueue('search', $this->searchKey($cc, 0), 'Pretraga: '.self::COUNTRIES[$cc], 90);
            }
        }

        return $n;
    }

    public function enqueue(string $type, string $externalId, ?string $label, int $priority): bool
    {
        $item = EncyclopediaImportItem::firstOrCreate(['source' => 'musicbrainz', 'type' => $type, 'external_id' => mb_substr($externalId, 0, 191)],
            ['label' => $label ? Str::limit($label, 250, '') : null, 'priority' => $priority]);

        return $item->wasRecentlyCreated;
    }

    private function searchKey(string $cc, int $offset): string
    {
        $cfg = self::config();
        $years = $cfg['year_from'] && $cfg['year_to'] ? (int) $cfg['year_from'].'-'.(int) $cfg['year_to'] : 'all';

        return $cc.'|'.$years.'|'.$offset;
    }

    /**
     * Works through the queue for at most $seconds. Returns a summary. One process at a time.
     */
    public function run(int $seconds = 540, ?int $maxItems = null): array
    {
        $lock = Cache::lock('encyclopedia-musicbrainz-import', $seconds + 120);
        if (! $lock->get()) {
            return ['skipped' => 'Uvoz već radi u drugom procesu.'];
        }
        $this->stats = ['items' => 0, 'errors' => 0, 'artists' => 0, 'albums' => 0, 'tracks' => 0, 'members' => 0, 'labels' => 0, 'filled' => 0, 'covers' => 0, 'photos' => 0, 'releases' => 0, 'facts' => 0];
        $until = microtime(true) + $seconds;
        Cache::put('encyclopedia.import.running', now()->toIso8601String(), $seconds + 120);
        try {
            if (! EncyclopediaImportItem::where('status', 'pending')->exists()) {
                $this->seed();
            }
            while (microtime(true) < $until && ($maxItems === null || $this->stats['items'] < $maxItems)) {
                if (Cache::pull('encyclopedia.import.stop')) {
                    break;
                }
                $item = EncyclopediaImportItem::where('status', 'pending')->orderBy('priority')->orderBy('id')->first();
                if (! $item) {
                    break;
                }
                $this->process($item);
            }
        } finally {
            $lock->release();
            Cache::forget('encyclopedia.import.running');
            Cache::forget('encyclopedia.report');
            Cache::forever('encyclopedia.import.last', ['at' => now()->toIso8601String()] + $this->stats);
        }
        // Queue empty after real work (or an active job) → the import is finished: notify once.
        if (! EncyclopediaImportItem::where('status', 'pending')->exists() && ($this->stats['items'] > 0 || self::job())) {
            $this->finish();
        }
        if ($this->stats['artists'] + $this->stats['albums'] + $this->stats['tracks'] > 0) {
            Audit::log('encyclopedia_import', null, sr_text('MusicBrainz uvoz: :a izvođača, :b albuma, :t pesama, :f dopunjenih polja', ['a' => $this->stats['artists'], 'b' => $this->stats['albums'], 't' => $this->stats['tracks'], 'f' => $this->stats['filled']]));
        }

        return $this->stats;
    }

    /** A few facts lookups for songs and albums listeners opened (when the import itself is not running). */
    public function runOnDemand(int $max = 20): int
    {
        $lock = Cache::lock('encyclopedia-musicbrainz-import', 300);
        if (! $lock->get()) {
            return 0;
        }
        $this->stats = ['items' => 0, 'errors' => 0, 'facts' => 0];
        try {
            foreach (EncyclopediaImportItem::where('status', 'pending')->where('priority', '<', 10)->whereIn('type', ['song_facts', 'album_facts'])->orderBy('priority')->orderBy('id')->limit($max)->get() as $item) {
                $this->process($item);
            }
        } finally {
            $lock->release();
        }

        return $this->stats['items'];
    }

    public function process(EncyclopediaImportItem $item): void
    {
        $this->stats['items'] = ($this->stats['items'] ?? 0) + 1;
        try {
            $result = match ($item->type) {
                'match' => $this->matchArtist($item),
                'search' => $this->searchCountry($item),
                'artist' => $this->importArtist($item->external_id),
                'albums' => $this->importDiscography($item->external_id),
                'release_group' => $this->importReleaseGroup($item->external_id),
                'cover' => $this->importCover($item->external_id),
                'artist_image' => $this->importArtistImage($item->external_id),
                'appearances' => $this->importAppearances($item->external_id),
                'song_facts' => $this->importSongFacts($item->external_id),
                'album_facts' => $this->importAlbumFacts($item->external_id),
                default => ['note' => 'unknown type'],
            };
            $item->forceFill(['status' => ($result['skipped'] ?? false) ? 'skipped' : 'done', 'result' => $result, 'error' => null, 'done_at' => now()])->save();
        } catch (\Throwable $e) {
            $this->stats['errors'] = ($this->stats['errors'] ?? 0) + 1;
            $attempts = $item->attempts + 1;
            $item->forceFill(['attempts' => $attempts, 'status' => $attempts >= 3 ? 'error' : 'pending', 'priority' => min(99, $item->priority + 5), 'error' => Str::limit($e->getMessage(), 490, '')])->save();
            if (! $e instanceof MusicBrainzException) {
                report($e);
            }
        }
    }

    // ================================================================== HTTP

    public function get(string $path, array $query = []): array
    {
        for ($try = 0; $try < 3; $try++) {
            $wait = $this->minInterval - (microtime(true) - $this->lastRequest);
            if ($wait > 0) {
                usleep((int) ($wait * 1_000_000));
            }
            $this->lastRequest = microtime(true);
            try {
                $res = Http::timeout(30)->acceptJson()
                    ->withHeaders(['User-Agent' => 'ExYuRadio-CMS/'.config('exyu.version').' ( '.rtrim((string) config('app.url'), '/').' )'])
                    ->get(self::API.$path, $query + ['fmt' => 'json']);
            } catch (\Throwable $e) {
                if ($try === 2) {
                    throw new MusicBrainzException('MusicBrainz nije dostupan: '.Str::limit($e->getMessage(), 200));
                }
                usleep((int) ($this->minInterval * 2_700_000));

                continue;
            }
            if ($res->status() === 503 || $res->status() === 429) {
                usleep((int) ($this->minInterval * 2_700_000 * ($try + 1)));

                continue;
            }
            if ($res->status() === 404) {
                throw new MusicBrainzException('MusicBrainz: zapis ne postoji ('.$path.').', 404);
            }
            if (! $res->successful()) {
                throw new MusicBrainzException('MusicBrainz HTTP '.$res->status().' ('.$path.').');
            }

            return (array) $res->json();
        }
        throw new MusicBrainzException('MusicBrainz je preopterećen (503) – pokušaj kasnije.');
    }

    // ================================================================== steps

    /** Finds an existing encyclopedia artist in MusicBrainz (same normalised name and an ex-Yu country). */
    private function matchArtist(EncyclopediaImportItem $item): array
    {
        $artist = Artist::find((int) Str::after($item->external_id, 'local:'));
        if (! $artist) {
            return ['skipped' => true, 'note' => 'Izvođač je obrisan.'];
        }
        if ($artist->musicbrainz_id) {
            $this->enqueue('artist', $artist->musicbrainz_id, $artist->name, 20);

            return ['mbid' => $artist->musicbrainz_id];
        }
        $countries = implode(' OR ', array_map(fn ($c) => 'country:'.$c, array_keys(self::COUNTRIES)));
        $data = $this->get('artist', ['query' => 'artist:"'.str_replace('"', '', $artist->name).'" AND ('.$countries.')', 'limit' => 10]);
        $key = EncyclopediaCurator::nameKey($artist->name);
        $candidates = collect((array) ($data['artists'] ?? []))->filter(function ($a) use ($key) {
            $names = array_merge([(string) ($a['name'] ?? '')], array_map(fn ($x) => (string) ($x['name'] ?? ''), (array) ($a['aliases'] ?? [])));

            return isset(self::COUNTRIES[$a['country'] ?? '']) && collect($names)->contains(fn ($n) => EncyclopediaCurator::nameKey($n) === $key);
        })->values();
        if ($candidates->count() !== 1 || Artist::where('musicbrainz_id', $candidates[0]['id'])->exists()) {
            return ['skipped' => true, 'note' => $candidates->count() ? 'Više mogućih izvođača sa istim imenom – nije povezano (proverava urednik).' : 'Nije pronađen u MusicBrainz-u.'];
        }
        $artist->forceFill(['musicbrainz_id' => $candidates[0]['id']])->saveQuietly();
        $this->enqueue('artist', $candidates[0]['id'], $artist->name, 20);

        return ['mbid' => $candidates[0]['id']];
    }

    /** One page (100) of artists of a country; queues each artist and the next page. */
    private function searchCountry(EncyclopediaImportItem $item): array
    {
        [$cc, $years, $offset] = array_pad(explode('|', $item->external_id), 3, '0');
        $q = 'country:'.$cc;
        if ($years !== 'all' && preg_match('/^(\d{4})-(\d{4})$/', $years, $m)) {
            $q .= ' AND begin:['.$m[1].' TO '.$m[2].']';
        }
        $data = $this->get('artist', ['query' => $q, 'limit' => 100, 'offset' => (int) $offset]);
        $queued = 0;
        foreach ((array) ($data['artists'] ?? []) as $a) {
            if (! empty($a['id']) && in_array($a['type'] ?? 'Group', ['Group', 'Person', 'Orchestra', 'Choir', null], true)) {
                $queued += (int) $this->enqueue('artist', $a['id'], (string) ($a['name'] ?? ''), 30);
            }
        }
        $total = (int) ($data['count'] ?? 0);
        if ((int) $offset + 100 < $total) {
            $this->enqueue('search', $cc.'|'.$years.'|'.((int) $offset + 100), 'Pretraga: '.(self::COUNTRIES[$cc] ?? $cc).' ('.((int) $offset + 100).'/'.$total.')', 90);
        }

        return ['found' => count((array) ($data['artists'] ?? [])), 'queued' => $queued, 'total' => $total];
    }

    /** Artist details: kind, country, place, years, dates, aliases, website, members; queues the discography. */
    public function importArtist(string $mbid): array
    {
        $cfg = self::config();
        $a = $this->get('artist/'.$mbid, ['inc' => 'aliases+artist-rels+url-rels']);
        $name = Str::limit(trim((string) ($a['name'] ?? '')), 150, '');
        if ($name === '') {
            return ['skipped' => true];
        }
        $artist = $this->upsertArtist($a);
        $filled = $this->fillArtist($artist, $a);

        $members = 0;
        if ($artist->kind === 'band' && $cfg['members']) {
            foreach ((array) ($a['relations'] ?? []) as $r) {
                if (($r['type'] ?? '') !== 'member of band' || ($r['direction'] ?? '') !== 'backward' || empty($r['artist']['id'])) {
                    continue;
                }
                $person = $this->upsertArtist(['id' => $r['artist']['id'], 'name' => $r['artist']['name'] ?? '', 'type' => 'Person']);
                $roles = $this->rolesFrom((array) ($r['attributes'] ?? []), null);
                if ($roles && ! $person->roles) {
                    $person->forceFill(['roles' => implode(',', $roles)])->saveQuietly();
                }
                $link = ArtistMember::firstOrCreate(['band_id' => $artist->id, 'member_id' => $person->id], [
                    'role' => Str::limit(implode(', ', array_diff((array) ($r['attributes'] ?? []), ['original', 'founder', 'additional', 'guest'])), 110, '') ?: null,
                    'from_year' => $this->year($r['begin'] ?? null), 'to_year' => $this->year($r['end'] ?? null),
                    'sort_order' => (int) ArtistMember::where('band_id', $artist->id)->max('sort_order') + 1,
                ]);
                if ($link->wasRecentlyCreated) {
                    $members++;
                    $this->stats['members'] = ($this->stats['members'] ?? 0) + 1;
                }
                $this->enqueue('artist', $r['artist']['id'], (string) ($r['artist']['name'] ?? ''), 35);
            }
        }
        $this->source($artist, 'https://musicbrainz.org/artist/'.$mbid, 'MusicBrainz – '.$name);
        foreach ((array) ($a['relations'] ?? []) as $r) {
            if (($r['type'] ?? '') === 'wikidata' && ! empty($r['url']['resource'])) {
                $this->source($artist, (string) $r['url']['resource'], 'Wikidata – '.$name);
            }
        }
        $this->enqueue('albums', $mbid, $name, 40);
        if ($cfg['images_artists'] && ! $artist->image_media_id) {
            $this->enqueue('artist_image', $mbid, $name, 45);
        }
        $artist->forceFill(['completeness' => $this->curator->score($artist->fresh())])->saveQuietly();

        return ['artist_id' => $artist->id, 'filled' => $filled, 'members' => $members];
    }

    /** Albums and EPs of an artist (release groups). */
    public function importDiscography(string $mbid): array
    {
        $cfg = self::config();
        $artist = Artist::where('musicbrainz_id', $mbid)->first();
        if (! $artist) {
            return ['skipped' => true, 'note' => 'Izvođač nije uvezen.'];
        }
        $created = 0;
        $offset = 0;
        do {
            $data = $this->get('release-group', ['artist' => $mbid, 'type' => 'album|ep', 'limit' => 100, 'offset' => $offset]);
            $groups = (array) ($data['release-groups'] ?? []);
            foreach ($groups as $g) {
                $secondary = array_map('strtolower', (array) ($g['secondary-types'] ?? []));
                $allowed = array_merge($cfg['live'] ? ['live'] : [], $cfg['compilations'] ? ['compilation'] : []);
                if (array_diff($secondary, $allowed) || empty($g['id']) || trim((string) ($g['title'] ?? '')) === '') {
                    continue;
                }
                $title = Str::limit(trim((string) $g['title']), 200, '');
                $album = Album::where('musicbrainz_id', $g['id'])->first() ?? $this->curator->findByName('album', $title, $artist->id);
                $year = $this->year($g['first-release-date'] ?? null);
                if (! $album) {
                    $album = Album::create(['artist_id' => $artist->id, 'title' => $title, 'slug' => $this->slug(Album::class, $artist->name.' '.$title, 220),
                        'release_year' => $year, 'musicbrainz_id' => $g['id'], 'type' => self::albumType($g)]);
                    $created++;
                    $this->stats['albums'] = ($this->stats['albums'] ?? 0) + 1;
                } else {
                    $fill = array_filter(['musicbrainz_id' => $album->musicbrainz_id ? null : $g['id'], 'release_year' => $album->release_year ? null : $year,
                        'type' => $album->type || ($album->musicbrainz_id && $album->musicbrainz_id !== $g['id']) ? null : self::albumType($g)]);
                    if ($fill) {
                        $album->forceFill($fill)->saveQuietly();
                    }
                }
                $this->source($album, 'https://musicbrainz.org/release-group/'.$g['id'], 'MusicBrainz – '.$title);
                if ($cfg['tracks']) {
                    $this->enqueue('release_group', $g['id'], $artist->name.' – '.$title, 45);
                }
                if ($cfg['images_covers'] && ! $album->cover_media_id && $album->musicbrainz_id) {
                    $this->enqueue('cover', $album->musicbrainz_id, $album->title.' – '.$artist->name, 50);
                }
            }
            $offset += 100;
        } while (count($groups) === 100 && $offset < (int) ($data['release-group-count'] ?? 0) && $offset < 500);
        if ($cfg['appearances']) {
            $this->enqueue('appearances', $mbid, $artist->name, 60); // after the albums and songs of the artist
        }

        return ['albums_created' => $created];
    }

    /** The earliest official release of an album: label, catalogue number, format and the tracklist with credits. */
    public function importReleaseGroup(string $rgid): array
    {
        $album = Album::with('artist')->where('musicbrainz_id', $rgid)->first();
        if (! $album || ! $album->artist) {
            return ['skipped' => true, 'note' => 'Album nije uvezen.'];
        }
        $list = (array) ($this->get('release', ['release-group' => $rgid, 'limit' => 100])['releases'] ?? []);
        $pick = collect($list)->filter(fn ($r) => ($r['status'] ?? 'Official') === 'Official' && ! empty($r['id']))
            ->sortBy(fn ($r) => ($r['date'] ?? '') !== '' ? $r['date'] : '9999')->first() ?? ($list[0] ?? null);
        if (! $pick) {
            return ['skipped' => true, 'note' => 'Nema izdanja.'];
        }
        $rel = $this->get('release/'.$pick['id'], ['inc' => 'labels+recordings+recording-level-rels+work-rels+work-level-rels+artist-rels']);

        $filled = 0;
        $li = collect((array) ($rel['label-info'] ?? []))->first(fn ($x) => ! empty($x['label']['name']));
        if ($li && ! $album->label_id && ! $album->label) {
            $label = $this->upsertLabel($li['label']);
            $album->label_id = $label->id;
            $filled++;
        }
        if ($li && ! $album->catalog_no && ! empty($li['catalog-number']) && $li['catalog-number'] !== '[none]') {
            $album->catalog_no = Str::limit((string) $li['catalog-number'], 60, '');
            $filled++;
        }
        $format = collect((array) ($rel['media'] ?? []))->pluck('format')->filter()->first();
        if ($format && ! $album->format) {
            $album->format = Str::limit(str_replace('"', '″', (string) $format), 30, '');
            $filled++;
        }
        if (! $album->release_year && ($y = $this->year($rel['date'] ?? null))) {
            $album->release_year = $y;
            $filled++;
        }
        if ($album->isDirty()) {
            $album->save();
        }
        $this->stats['filled'] = ($this->stats['filled'] ?? 0) + $filled;

        $existing = Track::where('artist_id', $album->artist_id)->get(['id', 'title', 'album_id', 'release_year', 'duration_seconds', 'composer', 'lyricist', 'arranger', 'musicbrainz_id'])
            ->keyBy(fn ($t) => EncyclopediaCurator::nameKey($t->title));
        $created = 0;
        $order = [];
        $discs = count((array) ($rel['media'] ?? []));
        foreach ((array) ($rel['media'] ?? []) as $mi => $medium) {
            foreach ((array) ($medium['tracks'] ?? []) as $ti => $t) {
                $title = Str::limit(trim((string) ($t['title'] ?? $t['recording']['title'] ?? '')), 200, '');
                $key = EncyclopediaCurator::nameKey($title);
                if ($key === '') {
                    continue;
                }
                $credits = $this->credits((array) ($t['recording'] ?? []));
                $seconds = ! empty($t['length']) ? (int) round($t['length'] / 1000) : (! empty($t['recording']['length']) ? (int) round($t['recording']['length'] / 1000) : null);
                $track = $existing[$key] ?? null;
                if (! $track) {
                    $track = Track::create(['artist_id' => $album->artist_id, 'album_id' => $album->id, 'title' => $title, 'slug' => $this->slug(Track::class, $album->artist->name.' '.$title, 220),
                        'release_year' => $album->release_year, 'duration_seconds' => $seconds ?: null, 'musicbrainz_id' => $t['recording']['id'] ?? null, 'origin' => 'musicbrainz',
                        'broadcast_rights' => 'unknown', 'is_requestable' => false] + $credits);
                    $existing[$key] = $track;
                    $created++;
                    $this->stats['tracks'] = ($this->stats['tracks'] ?? 0) + 1;
                } else {
                    $fill = [];
                    foreach (['album_id' => $album->id, 'release_year' => $album->release_year, 'duration_seconds' => $seconds, 'musicbrainz_id' => $t['recording']['id'] ?? null] + $credits as $f => $v) {
                        if ($v && empty($track->{$f})) {
                            $fill[$f] = $v;
                        }
                    }
                    if ($fill) {
                        $track->forceFill($fill)->save();
                        $this->stats['filled'] = ($this->stats['filled'] ?? 0) + count($fill);
                    }
                    // songs of the radio's own library get their facts looked up
                    if (! $track->origin && $track->musicbrainz_id && self::config()['facts']) {
                        $this->enqueue('song_facts', $track->musicbrainz_id, $track->title, 55);
                    }
                }
                $order[$track->id] = ['track_id' => $track->id, 'position' => (int) ($t['position'] ?? $ti + 1) ?: null, 'disc' => $discs > 1 ? (int) ($medium['position'] ?? $mi + 1) : null];
            }
        }
        $this->source($album, 'https://musicbrainz.org/release/'.$pick['id'], 'MusicBrainz – '.$album->title.' ('.($rel['date'] ?? '').')');
        $album->forceFill(['completeness' => $this->curator->score($album->fresh())])->saveQuietly();
        $this->linkTracklist($album, array_values($order));
        if (self::config()['facts']) {
            $this->enqueue('album_facts', $rgid, $album->title, 55);
        }

        return ['release' => $pick['id'], 'tracks_created' => $created, 'filled' => $filled];
    }

    // ================================================================== helpers

    private function upsertArtist(array $a): Artist
    {
        $mbid = (string) $a['id'];
        $name = Str::limit(trim((string) ($a['name'] ?? '')), 150, '');
        if ($found = Artist::where('musicbrainz_id', $mbid)->first()) {
            return $found;
        }
        $key = EncyclopediaCurator::nameKey($name);
        $id = $this->artistKeys()[$key] ?? null;
        $found = $id ? Artist::whereNull('musicbrainz_id')->find($id) : null;
        // Same name, but only when the countries do not contradict (namesakes from abroad stay separate).
        if ($found && ($found->country === null || $found->country === '' || ! isset($a['country']) || $this->countryName($a['country']) === $found->country
            || $this->curator->normalizeCountry((string) $found->country) === $this->countryName($a['country']))) {
            $found->forceFill(['musicbrainz_id' => $mbid])->saveQuietly();

            return $found;
        }
        $artist = Artist::create(['name' => $name, 'slug' => $this->slug(Artist::class, $name, 170), 'kind' => ($a['type'] ?? '') === 'Person' ? 'solo' : 'band', 'musicbrainz_id' => $mbid]);
        $this->artistKeys[$key] ??= $artist->id;
        $this->stats['artists'] = ($this->stats['artists'] ?? 0) + 1;

        return $artist;
    }

    private function artistKeys(): array
    {
        if ($this->artistKeys === null) {
            $this->artistKeys = [];
            foreach (Artist::query()->select(['id', 'name'])->cursor() as $a) {
                $this->artistKeys[EncyclopediaCurator::nameKey($a->name)] ??= $a->id;
            }
        }

        return $this->artistKeys;
    }

    /** Fills empty fields only; returns the filled field names. */
    private function fillArtist(Artist $artist, array $a): array
    {
        $person = ($a['type'] ?? '') === 'Person';
        $span = (array) ($a['life-span'] ?? []);
        $begin = (string) ($span['begin'] ?? '');
        $end = (string) ($span['end'] ?? '');
        $site = collect((array) ($a['relations'] ?? []))->first(fn ($r) => ($r['type'] ?? '') === 'official homepage' && ! empty($r['url']['resource']));
        $roles = $person ? $this->rolesFrom([], $a) : [];
        $values = [
            'kind' => $person ? 'solo' : 'band',
            'country' => isset($a['country']) ? $this->countryName($a['country']) : null,
            'city' => ! $person ? ($a['begin-area']['name'] ?? null) : null,
            'birth_place' => $person ? ($a['begin-area']['name'] ?? null) : null,
            'active_from' => ! $person ? $this->year($begin) : null,
            'active_to' => ! $person && ! empty($span['ended']) ? $this->year($end) : null,
            'birth_year' => $person ? $this->year($begin) : null,
            'birth_date' => $person && preg_match('/^\d{4}-\d{2}-\d{2}$/', $begin) ? $begin : null,
            'death_year' => $person ? $this->year($end) : null,
            'death_date' => $person && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) ? $end : null,
            'website' => $site ? Str::limit((string) $site['url']['resource'], 250, '') : null,
            'roles' => $roles ? implode(',', $roles) : null,
        ];
        $verified = (array) ($artist->verified_fields ?? []);
        $filled = [];
        foreach ($values as $f => $v) {
            if ($v === null || $v === '' || in_array($f, $verified, true)) {
                continue;
            }
            $cur = $artist->getAttribute($f);
            if ($cur === null || $cur === '' || ($f === 'kind' && $artist->wasRecentlyCreated)) {
                $artist->setAttribute($f, is_string($v) ? Str::limit($v, $f === 'website' ? 250 : 150, '') : $v);
                $filled[] = $f;
            }
        }
        $aliases = collect((array) ($a['aliases'] ?? []))->pluck('name')->filter()->map(fn ($x) => trim((string) $x))
            ->reject(fn ($x) => EncyclopediaCurator::nameKey($x) === EncyclopediaCurator::nameKey($artist->name))->unique()->take(10);
        if ($aliases->isNotEmpty() && ! in_array('aliases', $verified, true)) {
            $merged = collect(preg_split('/\R/', (string) $artist->aliases))->filter()->merge($aliases)->unique(fn ($x) => EncyclopediaCurator::nameKey($x))->implode("\n");
            if ($merged !== (string) $artist->aliases) {
                $artist->aliases = Str::limit($merged, 2000, '');
                $filled[] = 'aliases';
            }
        }
        if ($artist->isDirty()) {
            $artist->save();
        }
        $this->stats['filled'] = ($this->stats['filled'] ?? 0) + count($filled);

        return $filled;
    }

    /** Encyclopedia roles from MusicBrainz member attributes (instruments, vocals) and the gender of a person. */
    private function rolesFrom(array $attributes, ?array $person): array
    {
        $roles = [];
        foreach ($attributes as $attr) {
            $t = Str::lower((string) $attr);
            $role = match (true) {
                str_contains($t, 'bass') => 'bassist',
                str_contains($t, 'guitar') => 'guitarist',
                str_contains($t, 'drum') || str_contains($t, 'percussion') => 'drummer',
                str_contains($t, 'keyboard') || str_contains($t, 'piano') || str_contains($t, 'synthesizer') || str_contains($t, 'organ') => 'keyboardist',
                str_contains($t, 'vocal') => 'singer',
                default => null,
            };
            if ($role) {
                $roles[$role] = true;
            }
        }
        if ($person && ($person['gender'] ?? '') === 'Female' && isset($roles['singer'])) {
            unset($roles['singer']);
            $roles['female_singer'] = true;
        }

        return array_keys($roles);
    }

    /** Composer, lyricist and arranger of a recording (from its work), only when MusicBrainz has them. */
    private function credits(array $recording): array
    {
        $names = ['composer' => [], 'lyricist' => [], 'arranger' => []];
        $collect = function (array $rels) use (&$names) {
            foreach ($rels as $r) {
                $type = $r['type'] ?? '';
                $n = trim((string) ($r['artist']['name'] ?? ''));
                if ($n === '') {
                    continue;
                }
                if ($type === 'composer' || $type === 'writer') {
                    $names['composer'][] = $n;
                }
                if ($type === 'lyricist' || $type === 'writer') {
                    $names['lyricist'][] = $n;
                }
                if (in_array($type, ['arranger', 'instrument arranger', 'vocal arranger', 'orchestrator'], true)) {
                    $names['arranger'][] = $n;
                }
            }
        };
        $collect((array) ($recording['relations'] ?? []));
        foreach ((array) ($recording['relations'] ?? []) as $r) {
            if (($r['type'] ?? '') === 'performance' && ! empty($r['work']['relations'])) {
                $collect((array) $r['work']['relations']);
            }
        }

        return array_filter(array_map(fn ($l) => $l ? Str::limit(implode(', ', array_unique($l)), 150, '') : null, $names));
    }

    private function upsertLabel(array $l): Label
    {
        $name = Str::limit(trim((string) $l['name']), 150, '');
        $label = (! empty($l['id']) ? Label::where('musicbrainz_id', $l['id'])->first() : null) ?? $this->curator->findByName('label', $name);
        if (! $label) {
            $label = Label::create(['name' => $name, 'slug' => $this->slug(Label::class, $name, 170), 'musicbrainz_id' => $l['id'] ?? null]);
            $this->stats['labels'] = ($this->stats['labels'] ?? 0) + 1;
            if (! empty($l['id'])) {
                $this->source($label, 'https://musicbrainz.org/label/'.$l['id'], 'MusicBrainz – '.$name);
            }
        } elseif (! $label->musicbrainz_id && ! empty($l['id'])) {
            $label->forceFill(['musicbrainz_id' => $l['id']])->saveQuietly();
        }

        return $label;
    }

    private function countryName(string $code): string
    {
        return self::COUNTRIES[$code] ?? Str::limit($code, 80, '');
    }

    private function year(?string $date): ?int
    {
        return $date && preg_match('/^(1[89]\d\d|20\d\d)/', $date, $m) && (int) $m[1] <= (int) date('Y') ? (int) $m[1] : null;
    }

    private function source(Model $m, string $url, string $title): void
    {
        EncyclopediaSource::firstOrCreate(
            ['subject_type' => $m->getMorphClass(), 'subject_id' => $m->getKey(), 'field' => null, 'url' => Str::limit($url, 500, '')],
            ['title' => Str::limit($title, 250, ''), 'domain' => EncyclopediaSource::domainOf($url), 'reliability' => $this->curator->reliability($url), 'origin' => 'musicbrainz'],
        );
    }

    private function slug(string $class, string $name, int $max): string
    {
        $base = Str::limit(Str::slug($name) ?: 'odrednica', $max - 12, '');
        $slug = $base;
        for ($i = 2; $class::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    // ================================================================== pictures (2.7.4)

    /**
     * Album cover from the Cover Art Archive (the cover archive of MusicBrainz), found by the album's MusicBrainz ID –
     * the picture of exactly this release group, nothing is guessed. Rights to a cover stay with the record label:
     * the file is marked as "release cover" and shown only with its album, with the source.
     */
    public function importCover(string $rgid): array
    {
        $album = Album::with('artist')->where('musicbrainz_id', $rgid)->first();
        if (! $album) {
            return ['skipped' => true, 'note' => 'Album nije u enciklopediji.'];
        }
        if ($album->cover_media_id) {
            return ['skipped' => true, 'note' => 'Album već ima omot.'];
        }
        $data = $this->fetchJson('https://coverartarchive.org/release-group/'.$rgid);
        if ($data === null) {
            return ['skipped' => true, 'note' => 'Cover Art Archive nema omot za ovaj album.'];
        }
        $img = collect((array) ($data['images'] ?? []))->first(fn ($i) => ! empty($i['front']) || in_array('Front', (array) ($i['types'] ?? []), true));
        $url = $img ? (string) ($img['thumbnails']['1200'] ?? $img['thumbnails']['large'] ?? $img['image'] ?? '') : '';
        if ($url === '') {
            return ['skipped' => true, 'note' => 'Cover Art Archive nema prednju stranu omota.'];
        }
        $release = preg_match('~/release/([0-9a-f-]{36})~', (string) ($data['release'] ?? ''), $m) ? $m[1] : null;
        $page = $release ? 'https://musicbrainz.org/release/'.$release.'/cover-art' : 'https://musicbrainz.org/release-group/'.$rgid;
        $name = $album->title.' – '.($album->artist->name ?? '');
        $media = $this->storeImage($url, $page, Str::slug(Str::limit($name, 50, '')).'-omot', [
            'license' => 'cover', 'rights_confirmed' => false, 'credit' => 'Cover Art Archive',
            'title' => ['sr' => Str::limit($name.' (omot)', 200, ''), 'en' => Str::limit($name.' (cover)', 200, '')],
            'alt' => ['sr' => Str::limit('Omot albuma „'.$album->title.'“ – '.($album->artist->name ?? ''), 200, ''), 'en' => Str::limit('Cover of the album "'.$album->title.'" by '.($album->artist->name ?? ''), 200, '')],
        ]);

        return $this->useImage($album, 'cover_media_id', $media, 'covers');
    }

    /**
     * Artist photo: the photo Wikidata lists for this artist (property P18 "image" – chosen by Wikidata editors for exactly
     * this person or band), taken from Wikimedia Commons only when its license allows use on a commercial site
     * (CC0, public domain, CC BY, CC BY-SA). The author and license are stored and shown under the photo.
     */
    public function importArtistImage(string $mbid): array
    {
        $artist = Artist::where('musicbrainz_id', $mbid)->first();
        if (! $artist) {
            return ['skipped' => true, 'note' => 'Izvođač nije u enciklopediji.'];
        }
        if ($artist->image_media_id) {
            return ['skipped' => true, 'note' => 'Izvođač već ima fotografiju.'];
        }
        $wd = EncyclopediaSource::where('subject_type', $artist->getMorphClass())->where('subject_id', $artist->id)->where('url', 'like', '%wikidata.org/wiki/Q%')->value('url');
        if (! $wd) {
            foreach ((array) ($this->get('artist/'.$mbid, ['inc' => 'url-rels'])['relations'] ?? []) as $r) {
                if (($r['type'] ?? '') === 'wikidata' && ! empty($r['url']['resource'])) {
                    $wd = (string) $r['url']['resource'];
                    $this->source($artist, $wd, 'Wikidata – '.$artist->name);
                }
            }
        }
        if (! $wd || ! preg_match('~(Q\d+)~', $wd, $q)) {
            return ['skipped' => true, 'note' => 'Izvođač nema zapis na Wikidata.'];
        }
        $entity = $this->fetchJson('https://www.wikidata.org/wiki/Special:EntityData/'.$q[1].'.json');
        $file = (string) data_get($entity, 'entities.'.$q[1].'.claims.P18.0.mainsnak.datavalue.value', '');
        if ($file === '') {
            return ['skipped' => true, 'note' => 'Wikidata nema fotografiju ovog izvođača.'];
        }
        $info = $this->fetchJson('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'titles' => 'File:'.$file, 'prop' => 'imageinfo',
            'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1200, 'iiextmetadatafilter' => 'LicenseShortName|Artist',
        ]);
        $ii = data_get($info, 'query.pages.0.imageinfo.0');
        if (! $ii || ! in_array($ii['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['skipped' => true, 'note' => 'Fotografija na Wikimedia Commons nije dostupna.'];
        }
        $licName = (string) data_get($ii, 'extmetadata.LicenseShortName.value', '');
        $lic = \App\Services\Ai\PhotoFinder::license($licName);
        if (! $lic) {
            return ['skipped' => true, 'note' => 'Licenca fotografije ne dozvoljava korišćenje ('.Str::limit($licName ?: 'nije navedena', 60, '').').'];
        }
        $author = trim(html_entity_decode(strip_tags((string) data_get($ii, 'extmetadata.Artist.value', '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $author = Str::limit(preg_replace('/\s+/u', ' ', $author) ?: 'Wikimedia Commons', 120, '');
        $media = $this->storeImage((string) ($ii['thumburl'] ?? $ii['url']), (string) ($ii['descriptionurl'] ?? 'https://commons.wikimedia.org/wiki/File:'.rawurlencode($file)), Str::slug(Str::limit($artist->name, 50, '')).'-foto', [
            'license' => $lic['key'], 'rights_confirmed' => true, 'credit' => Str::limit($author.', '.$lic['label'].' (Wikimedia Commons)', 255, ''),
            'title' => ['sr' => Str::limit($artist->name, 200, ''), 'en' => Str::limit($artist->name, 200, '')],
            'alt' => ['sr' => Str::limit($artist->name.' – fotografija', 200, ''), 'en' => Str::limit($artist->name.' – photo', 200, '')],
        ]);

        return $this->useImage($artist, 'image_media_id', $media, 'photos');
    }

    /** Queues pictures for every imported artist and album that has none yet (button "Preuzmi slike"). */
    public function seedImages(): int
    {
        $cfg = self::config();
        $n = 0;
        $queue = function (string $type, string $id, string $label, int $prio) use (&$n) {
            $item = EncyclopediaImportItem::firstOrCreate(['source' => 'musicbrainz', 'type' => $type, 'external_id' => $id], ['label' => Str::limit($label, 250, ''), 'priority' => $prio]);
            if ($item->wasRecentlyCreated) {
                $n++;
            } elseif (in_array($item->status, ['skipped', 'error'], true) || ($item->status === 'done' && ($item->result['state'] ?? null) === 'rejected')) {
                // a cover or photo may have been added to the archive in the meantime
                $item->forceFill(['status' => 'pending', 'attempts' => 0, 'error' => null, 'priority' => $prio])->save();
                $n++;
            }
        };
        if ($cfg['images_covers']) {
            Album::with('artist:id,name')->whereNotNull('musicbrainz_id')->whereNull('cover_media_id')->select(['id', 'title', 'artist_id', 'musicbrainz_id'])
                ->chunkById(500, fn ($rows) => $rows->each(fn ($a) => $queue('cover', $a->musicbrainz_id, $a->title.' – '.($a->artist->name ?? ''), 50)));
        }
        if ($cfg['images_artists']) {
            Artist::whereNotNull('musicbrainz_id')->whereNull('image_media_id')->select(['id', 'name', 'musicbrainz_id'])
                ->chunkById(500, fn ($rows) => $rows->each(fn ($a) => $queue('artist_image', $a->musicbrainz_id, $a->name, 45)));
        }

        return $n;
    }

    /** Review mode: the editor approves a downloaded picture – it is set on the artist or album. */
    public function approveImage(EncyclopediaImportItem $item): bool
    {
        $media = Media::find($item->result['media_id'] ?? 0);
        $target = $this->imageTarget($item);
        if (! $media || ! $target || ($item->result['state'] ?? null) !== 'review') {
            return false;
        }
        [$model, $field] = $target;
        if (! $model->{$field}) {
            $model->forceFill([$field => $media->id])->saveQuietly();
        }
        $item->forceFill(['result' => ['state' => 'approved'] + $item->result])->save();

        return true;
    }

    /** Review mode: a rejected picture is deleted (unless something else uses it). */
    public function rejectImage(EncyclopediaImportItem $item): void
    {
        $media = Media::find($item->result['media_id'] ?? 0);
        if ($media && ! Artist::where('image_media_id', $media->id)->exists() && ! Album::where('cover_media_id', $media->id)->exists()
            && ! Track::where('cover_media_id', $media->id)->exists() && ! \App\Models\Article::where('cover_media_id', $media->id)->exists()) {
            app(MediaService::class)->delete($media);
        }
        $item->forceFill(['result' => ['state' => 'rejected'] + (array) $item->result])->save();
    }

    /** [model, field] the picture of an image step belongs to. */
    public function imageTarget(EncyclopediaImportItem $item): ?array
    {
        return match ($item->type) {
            'cover' => ($a = Album::with('artist')->where('musicbrainz_id', $item->external_id)->first()) ? [$a, 'cover_media_id'] : null,
            'artist_image' => ($a = Artist::where('musicbrainz_id', $item->external_id)->first()) ? [$a, 'image_media_id'] : null,
            default => null,
        };
    }

    private function useImage(Model $model, string $field, Media $media, string $stat): array
    {
        if (self::config()['images_mode'] === 'review') {
            return ['state' => 'review', 'media_id' => $media->id];
        }
        $model->forceFill([$field => $media->id])->saveQuietly();
        $this->stats[$stat] = ($this->stats[$stat] ?? 0) + 1;

        return ['state' => 'applied', 'media_id' => $media->id];
    }

    /** Downloads a picture and stores it like an upload (type check, GD re-encode, WebP sizes) with source and credit. */
    private function storeImage(string $url, string $page, string $name, array $meta): Media
    {
        if ($existing = Media::where('source_url', Str::limit($page, 500, ''))->where('folder', self::IMAGE_FOLDER)->first()) {
            return $existing;
        }
        $this->throttle();
        try {
            $res = Http::timeout(60)->withHeaders(['User-Agent' => $this->userAgent()])->get($url);
        } catch (\Throwable $e) {
            throw new MusicBrainzException('Preuzimanje slike nije uspelo: '.Str::limit($e->getMessage(), 150));
        }
        if (! $res->successful() || strlen($res->body()) < 200 || strlen($res->body()) > (int) config('exyu.upload.max_kb', 8192) * 1024) {
            throw new MusicBrainzException('Preuzimanje slike nije uspelo (HTTP '.$res->status().').');
        }
        $media = app(MediaService::class)->storeFromString($res->body(), $name ?: 'slika', self::IMAGE_FOLDER);
        $media->forceFill($meta + ['source_url' => Str::limit($page, 500, '')])->save();

        return $media;
    }

    /** JSON from Cover Art Archive, Wikidata or Wikimedia Commons; null when the record does not exist (404). */
    private function fetchJson(string $url, array $query = []): ?array
    {
        for ($try = 0; $try < 3; $try++) {
            $this->throttle();
            try {
                $res = Http::timeout(30)->acceptJson()->withHeaders(['User-Agent' => $this->userAgent()])->get($url, $query);
            } catch (\Throwable $e) {
                if ($try === 2) {
                    throw new MusicBrainzException('Izvor slika nije dostupan: '.Str::limit($e->getMessage(), 200));
                }

                continue;
            }
            if ($res->status() === 404) {
                return null;
            }
            if (in_array($res->status(), [429, 502, 503], true)) {
                usleep((int) ($this->minInterval * 2_700_000 * ($try + 1)));

                continue;
            }
            if (! $res->successful()) {
                throw new MusicBrainzException('Izvor slika: HTTP '.$res->status().'.');
            }

            return (array) $res->json();
        }
        throw new MusicBrainzException('Izvor slika je preopterećen – pokušaj kasnije.');
    }

    private function throttle(): void
    {
        $wait = $this->minInterval - (microtime(true) - $this->lastRequest);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
        $this->lastRequest = microtime(true);
    }

    private function userAgent(): string
    {
        return 'ExYuRadio-CMS/'.config('exyu.version').' ( '.rtrim((string) config('app.url'), '/').' )';
    }

    // ================================================================== job (button "Pokreni sada")

    /** The running import job started from the admin, or null. Kept in settings so it survives cache clears and restarts. */
    public static function job(): ?array
    {
        $j = setting('encyclopedia.import_job');
        $j = is_array($j) ? $j : (is_string($j) && $j !== '' ? json_decode($j, true) : null);

        return ! empty($j['active']) ? $j : null;
    }

    /** Starts a job: the scheduler continues it every minute until the queue is empty, also after the admin page is closed. */
    public function start(?\App\Models\User $by = null): array
    {
        Cache::forget('encyclopedia.import.stop');
        $job = ['active' => true, 'started_at' => now()->toIso8601String(), 'by' => $by?->id, 'baseline' => $this->counts()];
        app(Settings::class)->set('encyclopedia.import_job', $job, 'encyclopedia');

        return $job;
    }

    /** Stops the job and the automatic schedule; the current batch ends after the step in progress. */
    public function stop(): void
    {
        Cache::put('encyclopedia.import.stop', 1, 900);
        app(Settings::class)->set('encyclopedia.import_job', ['active' => false], 'encyclopedia');
        self::saveConfig(['enabled' => false]);
    }

    /** Queue empty: notification in Admin → Obaveštenja with what was added since the start. */
    private function finish(): void
    {
        $job = self::job();
        $now = $this->counts();
        $base = (array) ($job['baseline'] ?? []);
        $d = fn ($k) => max(0, ($now[$k] ?? 0) - ($base[$k] ?? 0));
        $errors = EncyclopediaImportItem::where('status', 'error')->count();
        $text = $job
            ? sr_text('Dodato: :a izvođača, :b albuma i izdanja, :t pesama, :l izdavačkih kuća, :m članstava u bendovima, :c omota, :p fotografija izvođača, :k veza pesama sa izdanjima (i kompilacijama) i :f zanimljivosti. Neuspelih koraka: :e.', ['a' => $d('artists'), 'b' => $d('albums'), 't' => $d('tracks'), 'l' => $d('labels'), 'm' => $d('members'), 'c' => $d('covers'), 'p' => $d('photos'), 'k' => $d('links'), 'f' => $d('facts'), 'e' => $errors])
            : sr_text('Red za uvoz je prazan. Ukupno u enciklopediji iz MusicBrainz-a: :a izvođača, :b albuma, :t pesama. Neuspelih koraka: :e.', ['a' => $now['artists'], 'b' => $now['albums'], 't' => $now['tracks'], 'e' => $errors]);
        if ($review = EncyclopediaImportItem::imagesForReview()->count()) {
            $text .= ' '.sr_text('Slika koje čekaju vaše odobrenje: :r.', ['r' => $review]);
        }
        app(Settings::class)->set('encyclopedia.import_job', ['active' => false, 'finished_at' => now()->toIso8601String(), 'summary' => $text], 'encyclopedia');
        \App\Services\NotificationCenter::send('encyclopedia_import_done', sr_text('Uvoz enciklopedije iz MusicBrainz-a je završen'), $text, route('admin.encyclopedia-import.index'));
        Audit::log('encyclopedia_import_finished', null, sr_text('Uvoz iz MusicBrainz-a završen: :t', ['t' => $text]));
    }

    private function counts(): array
    {
        return [
            'artists' => Artist::whereNotNull('musicbrainz_id')->count(), 'albums' => Album::whereNotNull('musicbrainz_id')->count(),
            'tracks' => Track::where('origin', 'musicbrainz')->count(), 'labels' => Label::whereNotNull('musicbrainz_id')->count(), 'members' => ArtistMember::count(),
            'covers' => Album::whereNotNull('musicbrainz_id')->whereNotNull('cover_media_id')->count(),
            'photos' => Artist::whereNotNull('musicbrainz_id')->whereNotNull('image_media_id')->count(),
            'links' => \Illuminate\Support\Facades\DB::table('album_track')->count(),
            'facts' => \App\Models\EncyclopediaFact::where('origin', '!=', 'editor')->count(),
        ];
    }

    /**
     * Progress for the admin bar. The total grows while the import finds new artists and albums,
     * so the percentage can briefly go down – the number of remaining steps is the honest measure.
     */
    public function progress(): array
    {
        $by = EncyclopediaImportItem::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $pending = (int) ($by['pending'] ?? 0);
        $processed = (int) ($by['done'] ?? 0) + (int) ($by['skipped'] ?? 0) + (int) ($by['error'] ?? 0);
        $total = $processed + $pending;
        $recent = EncyclopediaImportItem::whereIn('status', ['done', 'skipped'])->where('done_at', '>=', now()->subMinutes(15))->count();
        $perMinute = $recent > 0 ? $recent / 15 : 40.0; // about 1.5 s per step when there is no history yet
        $job = setting('encyclopedia.import_job');
        $job = is_array($job) ? $job : (is_string($job) && $job !== '' ? (json_decode($job, true) ?: []) : []);

        return [
            'percent' => $total ? (int) floor($processed / $total * 100) : 0,
            'remaining_percent' => $total ? 100 - (int) floor($processed / $total * 100) : 0,
            'processed' => $processed, 'pending' => $pending, 'total' => $total, 'errors' => (int) ($by['error'] ?? 0),
            'eta_minutes' => $pending ? (int) ceil($pending / $perMinute) : 0,
            'running' => Cache::has('encyclopedia.import.running'),
            'active' => ! empty($job['active']),
            'started_at' => $job['started_at'] ?? null, 'finished_at' => $job['finished_at'] ?? null, 'summary' => $job['summary'] ?? null,
            'imported' => $this->counts(),
        ];
    }

    /** Queue and result counters for the admin page. */
    public function status(): array
    {
        $byType = EncyclopediaImportItem::selectRaw('type, status, count(*) as n')->groupBy('type', 'status')->get()
            ->groupBy('type')->map(fn ($g) => $g->pluck('n', 'status')->all())->all();

        return [
            'queue' => $byType,
            'pending' => EncyclopediaImportItem::where('status', 'pending')->count(),
            'imported' => [
                'artists' => Artist::whereNotNull('musicbrainz_id')->count(),
                'albums' => Album::whereNotNull('musicbrainz_id')->count(),
                'tracks' => Track::where('origin', 'musicbrainz')->count(),
                'tracks_linked' => Track::whereNull('origin')->whereNotNull('musicbrainz_id')->count(),
                'labels' => Label::whereNotNull('musicbrainz_id')->count(),
                'members' => ArtistMember::count(),
                'covers' => Album::whereNotNull('musicbrainz_id')->whereNotNull('cover_media_id')->count(),
                'photos' => Artist::whereNotNull('musicbrainz_id')->whereNotNull('image_media_id')->count(),
                'links' => \Illuminate\Support\Facades\DB::table('album_track')->count(),
                'facts' => \App\Models\EncyclopediaFact::count(),
            ],
            'last' => Cache::get('encyclopedia.import.last'),
            'running' => Cache::has('encyclopedia.import.running'),
            'errors' => EncyclopediaImportItem::where('status', 'error')->latest('updated_at')->limit(10)->get(),
        ];
    }
}

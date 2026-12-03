<?php

namespace App\Services\Automation;

use App\Models\Jingle;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RotationCategory;
use App\Models\RotationClock;
use App\Models\RotationSchedule;
use App\Models\Track;
use App\Models\TrackHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds a broadcast schedule (generated playlist) from the weekly clock schedule.
 *
 * - Each hour uses the clock assigned to its weekday/hour; its category slots are played in order and repeated until the hour is full.
 * - Only tracks with cleared, non-expired broadcast rights are used (see RotationCategory::tracks()).
 * - Separation: a track, artist or album is not repeated within the configured minutes – checked against the real
 *   broadcast history and everything already scheduled in this run.
 * - When no track satisfies the rules, the slot stays empty and is reported. The generator never relaxes the rules or invents tracks.
 */
class PlaylistGenerator
{
    public static function separation(): array
    {
        return [
            'track' => max(0, (int) setting('automation.sep_track_minutes', 180)),
            'artist' => max(0, (int) setting('automation.sep_artist_minutes', 45)),
            'album' => max(0, (int) setting('automation.sep_album_minutes', 60)),
        ];
    }

    public static function defaultDuration(): int
    {
        return max(60, (int) setting('automation.default_duration_seconds', 210));
    }

    /** Generated playlists overlapping the period. */
    public function overlapping(Carbon $from, Carbon $to)
    {
        return Playlist::generated()->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get();
    }

    public function generate(Carbon $from, int $hours, ?int $userId = null, bool $replace = false): Playlist
    {
        $from = $from->copy()->startOfHour();
        $to = $from->copy()->addHours(max(1, min(168, $hours)));
        $overlap = $this->overlapping($from, $to);
        if ($overlap->isNotEmpty()) {
            if (! $replace) {
                throw new \RuntimeException('Za ovaj period već postoji generisani raspored ('.$overlap->pluck('name')->implode(', ').').');
            }
            $overlap->each->delete();
        }

        $sep = self::separation();
        $default = self::defaultDuration();
        $lookback = $from->copy()->subMinutes(max($sep) ?: 0);

        // Real history (and earlier generated schedule) before the period seeds the separation memory.
        $lastTrack = $lastArtist = $lastAlbum = [];
        $remember = function (int $trackId, ?int $artistId, ?int $albumId, Carbon $at) use (&$lastTrack, &$lastArtist, &$lastAlbum) {
            $lastTrack[$trackId] = $at;
            if ($artistId) {
                $lastArtist[$artistId] = $at;
            }
            if ($albumId) {
                $lastAlbum[$albumId] = $at;
            }
        };
        TrackHistory::whereNotNull('track_id')->whereBetween('played_at', [$lookback, $from])->with('track:id,artist_id,album_id')->orderBy('played_at')->get()
            ->each(fn ($h) => $h->track && $remember($h->track->id, $h->track->artist_id, $h->track->album_id, $h->played_at));
        PlaylistTrack::whereNotNull('scheduled_at')->whereBetween('scheduled_at', [$lookback, $from])
            ->whereIn('playlist_id', Playlist::generated()->select('id'))->with('track:id,artist_id,album_id')->get()
            ->each(fn ($i) => $i->track && $remember($i->track->id, $i->track->artist_id, $i->track->album_id, $i->scheduled_at));

        // By reference: the memory grows while the schedule is being built (an arrow fn would capture a frozen copy).
        $ok = function (array $t, Carbon $at) use (&$lastTrack, &$lastArtist, &$lastAlbum, $sep) {
            return (! isset($lastTrack[$t['id']]) || $lastTrack[$t['id']]->diffInMinutes($at, true) >= $sep['track'])
                && (! $t['artist_id'] || ! isset($lastArtist[$t['artist_id']]) || $lastArtist[$t['artist_id']]->diffInMinutes($at, true) >= $sep['artist'])
                && (! $t['album_id'] || ! isset($lastAlbum[$t['album_id']]) || $lastAlbum[$t['album_id']]->diffInMinutes($at, true) >= $sep['album']);
        };

        $schedule = RotationSchedule::all()->keyBy(fn ($r) => $r->weekday.'-'.$r->hour);
        $clocks = RotationClock::all()->keyBy('id');
        $pool = [];
        $poolFor = function (RotationCategory $c) use (&$pool) {
            return $pool[$c->id] ??= $c->tracks()->get(['id', 'artist_id', 'album_id', 'duration_seconds'])->map(fn ($t) => $t->only(['id', 'artist_id', 'album_id', 'duration_seconds']))->all();
        };

        $items = [];
        $report = ['hours' => 0, 'tracks' => 0, 'jingles' => 0, 'missing_jingles' => [], 'estimated' => 0, 'no_clock' => [], 'empty_slots' => [], 'unfilled_hours' => []];
        // Jingles/station IDs: only real entries with an audio file or playout ID; when none exist the position is reported, never invented.
        $jinglePool = ['jingle' => Jingle::usable('jingle')->get(['id', 'duration_seconds'])->all(), 'station_id' => Jingle::usable('station_id')->get(['id', 'duration_seconds'])->all()];
        $addJingle = function (string $type, Carbon $at) use (&$items, &$report, $jinglePool): int {
            if (! $jinglePool[$type]) {
                $report['missing_jingles'][$type] = ($report['missing_jingles'][$type] ?? 0) + 1;

                return 0;
            }
            $j = $jinglePool[$type][random_int(0, count($jinglePool[$type]) - 1)];
            $items[] = ['track_id' => null, 'jingle_id' => $j->id, 'scheduled_at' => $at->copy(), 'rotation_category_id' => null, 'duration_estimated' => ! $j->duration_seconds];
            $report['jingles']++;

            return $j->duration_seconds ?: 10;
        };
        for ($h = $from->copy(); $h->lt($to); $h->addHour()) {
            $entry = $schedule[$h->isoWeekday().'-'.$h->hour] ?? null;
            $clock = $entry ? ($clocks[$entry->rotation_clock_id] ?? null) : null;
            $cats = $clock ? $clock->categories()->filter->is_enabled->values() : collect();
            if ($cats->isEmpty()) {
                $report['no_clock'][] = $h->format('Y-m-d H:00');

                continue;
            }
            $report['hours']++;
            $end = $h->copy()->addHour();
            $t = $h->copy();
            $failsInRow = 0;
            $slot = 0;
            $songs = 0;
            if ($clock->station_id_at_top) {
                $t->addSeconds($addJingle('station_id', $t));
            }
            while ($t->lt($end)) {
                $cat = $cats[$slot % $cats->count()];
                $slot++;
                $candidates = array_values(array_filter($poolFor($cat), fn ($x) => $ok($x, $t)));
                if (! $candidates) {
                    $report['empty_slots'][] = ['at' => $t->format('Y-m-d H:i'), 'category' => $cat->name];
                    if (++$failsInRow >= $cats->count()) {
                        $report['unfilled_hours'][] = $t->format('Y-m-d H:i');
                        break;
                    }

                    continue;
                }
                $failsInRow = 0;
                $pick = $candidates[random_int(0, count($candidates) - 1)];
                $estimated = ! $pick['duration_seconds'];
                $items[] = ['track_id' => $pick['id'], 'jingle_id' => null, 'scheduled_at' => $t->copy(), 'rotation_category_id' => $cat->id, 'duration_estimated' => $estimated];
                $remember($pick['id'], $pick['artist_id'], $pick['album_id'], $t->copy());
                $report['estimated'] += $estimated ? 1 : 0;
                $t->addSeconds($pick['duration_seconds'] ?: $default);
                if ($clock->jingle_every && ++$songs % $clock->jingle_every === 0 && $t->lt($end)) {
                    $t->addSeconds($addJingle('jingle', $t));
                }
            }
        }
        $report['tracks'] = count(array_filter($items, fn ($i) => $i['track_id']));
        $report['empty_slots'] = array_slice($report['empty_slots'], 0, 200);

        return DB::transaction(function () use ($from, $to, $items, $report, $userId) {
            $p = Playlist::create([
                'name' => 'Raspored '.$from->format('d.m.Y H:i').' – '.$to->format('d.m.Y H:i'),
                'type' => 'generated', 'generated_by' => 'generator', 'starts_at' => $from, 'ends_at' => $to, 'report' => $report + ['user_id' => $userId],
                'description' => 'Automatski generisan iz satnih šablona i pravila rotacije.',
            ]);
            foreach (array_chunk($items, 500) as $chunk) {
                $pos = PlaylistTrack::where('playlist_id', $p->id)->count();
                PlaylistTrack::insert(array_map(function ($i) use ($p, &$pos) {
                    return ['playlist_id' => $p->id, 'track_id' => $i['track_id'], 'jingle_id' => $i['jingle_id'], 'position' => ++$pos, 'scheduled_at' => $i['scheduled_at'],
                        'rotation_category_id' => $i['rotation_category_id'], 'duration_estimated' => $i['duration_estimated'], 'created_at' => now(), 'updated_at' => now()];
                }, $chunk));
            }

            return $p;
        });
    }

    /** Items for the automation API: scheduled items in the window, or the fallback playlist when nothing is scheduled. */
    public function upcoming(Carbon $from, int $limit = 20): array
    {
        $items = PlaylistTrack::with('track.artist', 'track.album', 'category', 'jingle')
            ->whereIn('playlist_id', Playlist::generated()->where('ends_at', '>', $from)->select('id'))
            ->where('scheduled_at', '>=', $from->copy()->subMinutes(10))->orderBy('scheduled_at')->limit($limit)->get();
        if ($items->isNotEmpty()) {
            return ['source' => 'schedule', 'items' => $items->map(fn ($i) => $this->itemArray($i))->all()];
        }
        $fallback = Playlist::where('is_fallback', true)->orderBy('id')->first();
        if (! $fallback) {
            return ['source' => 'none', 'items' => []];
        }

        return ['source' => 'fallback', 'playlist' => $fallback->name,
            'items' => $fallback->items()->with('track.artist', 'track.album')->limit($limit)->get()->filter(fn ($i) => $i->track)->map(fn ($i) => $this->itemArray($i))->values()->all()];
    }

    private function itemArray(PlaylistTrack $i): array
    {
        $t = $i->track;
        if ($i->jingle) {
            return array_filter(['id' => $i->id, 'scheduled_at' => $i->scheduled_at?->toIso8601String(), 'type' => $i->jingle->type, 'jingle_id' => $i->jingle->id,
                'title' => $i->jingle->name, 'external_id' => $i->jingle->external_id, 'audio_path' => $i->jingle->audio_path, 'duration' => $i->jingle->duration_seconds], fn ($v) => $v !== null);
        }

        return array_filter([
            'type' => 'track', 'code' => $t?->code, 'audio_path' => $t?->audio_path,
            'id' => $i->id, 'scheduled_at' => $i->scheduled_at?->toIso8601String(), 'track_id' => $t?->id, 'external_id' => $t?->external_id,
            'artist' => $t?->artist?->name, 'title' => $t?->title, 'album' => $t?->album?->title, 'duration' => $t?->duration_seconds,
            'duration_estimated' => $i->duration_estimated ?: null, 'category' => $i->category?->name,
        ], fn ($v) => $v !== null);
    }

    /** Real separation check on the broadcast history (what was actually played). */
    public function violations(int $days = 7): array
    {
        $sep = self::separation();
        $plays = TrackHistory::where('played_at', '>=', now()->subDays($days))->orderBy('played_at')
            ->get(['id', 'track_id', 'artist_name', 'track_title', 'played_at']);
        $lastTrack = $lastArtist = [];
        $out = ['track' => [], 'artist' => []];
        foreach ($plays as $p) {
            $tKey = $p->track_id ? 't'.$p->track_id : 'r'.mb_strtolower($p->artist_name.'|'.$p->track_title);
            $aKey = mb_strtolower((string) $p->artist_name);
            if (isset($lastTrack[$tKey]) && $sep['track'] && $lastTrack[$tKey]->diffInMinutes($p->played_at, true) < $sep['track']) {
                $out['track'][] = ['at' => $p->played_at, 'label' => trim($p->artist_name.' – '.$p->track_title, ' –'), 'gap' => (int) $lastTrack[$tKey]->diffInMinutes($p->played_at, true)];
            }
            if ($aKey !== '' && isset($lastArtist[$aKey]) && $sep['artist'] && $lastArtist[$aKey]->diffInMinutes($p->played_at, true) < $sep['artist']) {
                $out['artist'][] = ['at' => $p->played_at, 'label' => $p->artist_name, 'gap' => (int) $lastArtist[$aKey]->diffInMinutes($p->played_at, true)];
            }
            $lastTrack[$tKey] = $p->played_at;
            if ($aKey !== '') {
                $lastArtist[$aKey] = $p->played_at;
            }
        }

        return ['plays' => $plays->count(), 'track' => array_reverse($out['track']), 'artist' => array_reverse($out['artist'])];
    }
}

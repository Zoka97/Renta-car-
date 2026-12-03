<?php

namespace App\Services;

use App\Models\ChartSnapshot;
use App\Models\Track;
use App\Models\Vote;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChartService
{
    public static function weekKey(?CarbonInterface $d = null): string
    {
        $d ??= now();

        return $d->format('o-\WW');
    }

    public static function monthKey(?CarbonInterface $d = null): string
    {
        return ($d ?? now())->format('Y-m');
    }

    /** A stable voter fingerprint: salted hash of IP + user agent + browser cookie. */
    public function voterHash(Request $request): string
    {
        return hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.$request->cookie('exyu_voter', ''), (string) config('app.key'));
    }

    /** @return array{ok:bool,message:string} */
    public function vote(Track $track, Request $request, ?\App\Models\Listener $listener = null): array
    {
        if (! $track->is_votable) {
            return ['ok' => false, 'message' => __('Za ovu pesmu trenutno nije moguće glasati.')];
        }
        $listener = $listener && $listener->hasVerifiedEmail() && ! $listener->is_banned && module_enabled('community') ? $listener : null;
        if (! $listener && module_enabled('community') && setting('community.votes_require_account', false)) {
            return ['ok' => false, 'message' => __('Glasanje je dostupno prijavljenim slušaocima sa potvrđenim emailom.')];
        }
        $week = self::weekKey();
        $voter = $listener ? 'listener:'.$listener->id : $this->voterHash($request);
        $ipHash = ip_hash($request->ip(), 'vote');
        $max = (int) setting('chart.votes_per_week', 5);

        if ($listener) {
            // Account votes: limits per account, so listeners behind a shared IP (family, office) can each vote.
            if (Vote::where('track_id', $track->id)->where('period_week', $week)->where('listener_id', $listener->id)->exists()) {
                return ['ok' => false, 'message' => __('Već ste glasali za ovu pesmu ove nedelje.')];
            }
            if (Vote::where('period_week', $week)->where('listener_id', $listener->id)->count() >= $max) {
                return ['ok' => false, 'message' => __('Iskoristili ste sve glasove za ovu nedelju (:max).', ['max' => $max])];
            }
        } else {
            if (Vote::where('track_id', $track->id)->where('period_week', $week)->whereNull('listener_id')->where(fn ($q) => $q->where('voter_hash', $voter)->orWhere('ip_hash', $ipHash))->exists()) {
                return ['ok' => false, 'message' => __('Već ste glasali za ovu pesmu ove nedelje.')];
            }
            if (Vote::where('period_week', $week)->whereNull('listener_id')->where('ip_hash', $ipHash)->count() >= $max) {
                return ['ok' => false, 'message' => __('Iskoristili ste sve glasove za ovu nedelju (:max).', ['max' => $max])];
            }
        }

        Vote::create([
            'track_id' => $track->id, 'listener_id' => $listener?->id, 'voter_hash' => $voter, 'ip_hash' => $ipHash,
            'period_week' => $week, 'period_month' => self::monthKey(), 'created_at' => now(),
        ]);

        return ['ok' => true, 'message' => __('Hvala! Vaš glas je zabeležen.')];
    }

    /** Live ranking for a period. */
    public function ranking(string $type = 'weekly', ?string $key = null, int $limit = 20): Collection
    {
        $col = $type === 'monthly' ? 'period_month' : 'period_week';
        $key ??= $type === 'monthly' ? self::monthKey() : self::weekKey();

        $rows = Vote::select('track_id', DB::raw('COUNT(*) as votes'), DB::raw('MAX(created_at) as last_vote'))
            ->where($col, $key)->groupBy('track_id')
            ->orderByDesc('votes')->orderBy('last_vote')->limit($limit)->get();

        $tracks = Track::with('artist', 'album.cover', 'cover')->whereIn('id', $rows->pluck('track_id'))->get()->keyBy('id');
        $prev = $this->previousPositions($type, $key);

        return $rows->values()->map(fn ($r, $i) => (object) [
            'position' => $i + 1,
            'track' => $tracks[$r->track_id] ?? null,
            'votes' => (int) $r->votes,
            'previous' => $prev[$r->track_id] ?? null,
        ])->filter(fn ($r) => $r->track);
    }

    private function previousPositions(string $type, string $key): array
    {
        $snap = ChartSnapshot::where('period_type', $type)->where('period_key', '<', $key)->orderByDesc('period_key')->first();

        return $snap ? $snap->entries()->pluck('position', 'track_id')->all() : [];
    }

    /** Freezes the results of a finished period into history. */
    public function snapshot(string $type, string $key): ChartSnapshot
    {
        $ranking = $this->ranking($type, $key, (int) setting('chart.size', 20));

        return DB::transaction(function () use ($type, $key, $ranking) {
            $snap = ChartSnapshot::updateOrCreate(['period_type' => $type, 'period_key' => $key], ['total_votes' => $ranking->sum('votes')]);
            $snap->entries()->delete();
            foreach ($ranking as $r) {
                $snap->entries()->create([
                    'track_id' => $r->track->id, 'label' => mb_substr($r->track->label(), 0, 300),
                    'position' => $r->position, 'votes' => $r->votes, 'previous_position' => $r->previous,
                ]);
            }

            return $snap;
        });
    }

    /** Called by the scheduler: snapshots last week / last month if not done yet. */
    public function snapshotFinishedPeriods(): void
    {
        $lastWeek = self::weekKey(now()->subWeek());
        if (! ChartSnapshot::where('period_type', 'weekly')->where('period_key', $lastWeek)->exists()) {
            $this->snapshot('weekly', $lastWeek);
        }
        $lastMonth = self::monthKey(now()->subMonthNoOverflow());
        if (! ChartSnapshot::where('period_type', 'monthly')->where('period_key', $lastMonth)->exists()) {
            $this->snapshot('monthly', $lastMonth);
        }
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Hour template ("clock"): ordered category slots repeated until the hour is filled. */
class RotationClock extends Model
{
    use Auditable;

    public const MODES = ['slots' => 'Ručni redosled kategorija', 'percent' => 'Po procentualnom udelu kategorija'];

    protected $fillable = ['name', 'mode', 'slots', 'jingle_every', 'station_id_at_top'];

    protected $casts = ['slots' => 'array', 'station_id_at_top' => 'boolean'];

    /**
     * Category ids in the order the generator plays them (repeated until the hour is full).
     * Percent mode: smooth weighted round-robin over the active categories' shares, so 25/25/50 gives an even A-C-B-C pattern
     * and every full cycle matches the percentages exactly.
     */
    public function sequence(): array
    {
        if ($this->mode !== 'percent') {
            return array_map('intval', (array) $this->slots);
        }
        $cats = RotationCategory::where('is_enabled', true)->where('share_percent', '>', 0)->orderBy('id')->pluck('share_percent', 'id')->map(fn ($v) => (int) $v)->all();
        if (! $cats) {
            return [];
        }
        $g = array_reduce($cats, fn ($c, $v) => $c ? self::gcd($c, $v) : $v, 0);
        $weights = array_map(fn ($v) => intdiv($v, $g), $cats);
        $total = array_sum($weights);
        $current = array_fill_keys(array_keys($weights), 0);
        $out = [];
        for ($i = 0; $i < $total; $i++) {
            foreach ($weights as $id => $w) {
                $current[$id] += $w;
            }
            $best = array_search(max($current), $current, true);
            $current[$best] -= $total;
            $out[] = (int) $best;
        }

        return $out;
    }

    private static function gcd(int $a, int $b): int
    {
        return $b === 0 ? $a : self::gcd($b, $a % $b);
    }

    public function categories(): Collection
    {
        $seq = $this->sequence();
        $cats = RotationCategory::whereIn('id', $seq)->get()->keyBy('id');

        return collect($seq)->map(fn ($id) => $cats[$id] ?? null)->filter()->values();
    }
}

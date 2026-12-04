<?php

namespace App\Livewire;

use App\Models\Track;
use App\Services\ChartService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/** Voting list: all votable tracks + live weekly ranking. Protected by captcha-free throttling + fingerprint rules. */
class ChartVote extends Component
{
    public string $period = 'weekly';

    public int $limit = 20;

    public bool $compact = false;

    public string $search = '';

    public ?string $flash = null;

    public bool $flashOk = true;

    public string $website = '';

    public function vote(int $trackId, ChartService $chart): void
    {
        if ($this->website !== '') {
            return;
        }
        $key = 'vote:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->flash = __('Previše pokušaja. Sačekajte malo pa pokušajte ponovo.');
            $this->flashOk = false;

            return;
        }
        RateLimiter::hit($key, 60);
        $track = Track::find($trackId);
        if (! $track) {
            return;
        }
        if (! request()->cookie('exyu_voter')) {
            cookie()->queue(cookie('exyu_voter', bin2hex(random_bytes(16)), 60 * 24 * 365));
        }
        $res = $chart->vote($track, request(), auth('listener')->user());
        $this->flash = $res['message'];
        $this->flashOk = $res['ok'];
    }

    public function mount(?int $limit = null): void
    {
        $this->limit = $limit ?: max(10, min(50, (int) setting('chart.size', 20)));
    }

    public function setSize(int $size): void
    {
        $this->limit = in_array($size, [10, 20, 50], true) ? $size : 20;
    }

    public function render(ChartService $chart)
    {
        $ranking = $chart->ranking($this->period, null, $this->limit);
        $candidates = $this->compact ? collect() : Track::with('artist', 'album.cover', 'cover')->where('is_votable', true)
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$this->search.'%')->orWhereHas('artist', fn ($a) => $a->where('name', 'like', '%'.$this->search.'%'))))
            ->orderBy('title')->limit(60)->get();

        return view('livewire.chart-vote', ['ranking' => $ranking, 'candidates' => $candidates]);
    }
}

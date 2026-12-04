<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\MusicRequest;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Services\Requests\RequestScheduler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Radio Control (live overview of the broadcast chain) and the Music Library overview. */
class RadioController extends Controller
{
    public function radio(Request $request, RequestScheduler $scheduler)
    {
        $s = StreamSetting::current()->load('activePlaylist');
        $u = $request->user();

        return view('admin.radio.control', [
            's' => $s, 'np' => Cache::get('exyu.nowplaying'),
            'history' => TrackHistory::with('track.artist')->latest('played_at')->limit(12)->get(),
            'pendingRequests' => $u->hasPermission('requests.moderate') ? MusicRequest::pending()->count() : null,
            'queue' => RequestQueueItem::with('track.artist')->open()->orderByDesc('priority')->oldest('id')->limit(8)->get(),
            'driver' => $scheduler->driver(),
        ]);
    }

    public function library()
    {
        $rights = Track::library()->selectRaw('broadcast_rights, count(*) as c')->groupBy('broadcast_rights')->pluck('c', 'broadcast_rights');

        return view('admin.radio.library', [
            'counts' => ['tracks' => Track::library()->count(), 'artists' => Artist::count(), 'albums' => Album::count(), 'genres' => Genre::count()],
            'rights' => $rights,
            'quality' => [
                ['Bez albuma', Track::library()->whereNull('album_id')->count(), null],
                ['Bez žanra', Track::library()->whereNull('genre_id')->count(), null],
                ['Bez godine izdanja', Track::library()->whereNull('release_year')->count(), null],
                ['Bez trajanja', Track::library()->whereNull('duration_seconds')->count(), null],
                ['Nije dostupno za želje', Track::library()->where('is_requestable', false)->count(), null],
                ['Prava ističu za 30 dana', Track::whereNotNull('rights_expires_at')->whereBetween('rights_expires_at', [now(), now()->addDays(30)])->count(), null],
                ['Prava su istekla', Track::whereNotNull('rights_expires_at')->where('rights_expires_at', '<', now())->count(), null],
            ],
            'decades' => Track::whereNotNull('release_year')->selectRaw('(release_year - (release_year % 10)) as decade, count(*) as c')->groupBy('decade')->orderBy('decade')->pluck('c', 'decade'),
            'mostPlayed' => Track::with('artist')->where('play_count', '>', 0)->orderByDesc('play_count')->limit(8)->get(),
            'recent' => Track::with('artist')->latest('id')->limit(6)->get(),
        ]);
    }
}

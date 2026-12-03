<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MusicRequest;
use App\Models\TrackHistory;
use App\Services\SeoManager;

class ListenerController extends Controller
{
    public function requests(SeoManager $seo)
    {
        $seo->title(__('Muzičke želje'))->description(__('Poželite omiljenu ExYu pesmu i posvetite je nekome. ExYu Radio pušta vaše želje.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Muzičke želje'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('requests', [], $l)])->all());
        $fulfilled = setting('requests.show_fulfilled', true)
            ? MusicRequest::approved()->where('is_fulfilled', true)->latest('fulfilled_at')->take(10)->get() : collect();

        return view('site.requests', compact('fulfilled'));
    }

    /** Private status page for one request (unguessable token shown to the listener after sending). */
    public function requestStatus(SeoManager $seo, string $token)
    {
        $req = MusicRequest::with('track.artist')->where('public_token', $token)->firstOrFail();
        $seo->title(__('Status muzičke želje'))->noindex();

        return view('site.request-status', ['req' => $req]);
    }

    public function messages(SeoManager $seo)
    {
        $seo->title(__('Poruke slušalaca'))->description(__('Pozdravi, poruke i posvete slušalaca ExYu Radija – uživo.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Poruke'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('messages', [], $l)])->all());

        return view('site.messages');
    }

    /** "Slušaj uživo": the player page. LIVE, the song and listeners come only from the stream (radio store), never invented. */
    public function live(SeoManager $seo)
    {
        $seo->title(__('Slušaj uživo'))->description(__('Slušajte ExYu Radio uživo – pop, rok i zabavna muzika sa prostora bivše Jugoslavije.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Slušaj uživo'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('live', [], $l)])->all());

        return view('site.live', ['section' => new \App\Models\HomeSection(['type' => 'player', 'settings' => []])]);
    }

    /** "Trenutno se emituje": current and next song plus the recent broadcast history. */
    public function nowPlaying(SeoManager $seo)
    {
        $seo->title(__('Trenutno se emituje'))->description(__('Koja pesma je trenutno na ExYu Radiju, šta sledi i šta je upravo emitovano.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Trenutno se emituje'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('now_playing', [], $l)])->all());

        return view('site.now-playing', ['section' => new \App\Models\HomeSection(['type' => 'now_playing', 'settings' => ['show_current' => true, 'show_next' => true, 'show_history' => true, 'skip_current' => true]])]);
    }

    public function history(SeoManager $seo)
    {
        $seo->title(__('Istorija emitovanja'))->description(__('Pesme koje su nedavno emitovane na ExYu Radiju.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Istorija emitovanja'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('history', [], $l)])->all());
        $items = TrackHistory::with('track.artist', 'track.album.cover', 'track.cover')->latest('played_at')->latest('id')->paginate(50);

        return view('site.history', compact('items'));
    }
}

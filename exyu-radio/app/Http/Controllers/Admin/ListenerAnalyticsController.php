<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListenerSnapshot;
use App\Models\StreamSetting;
use App\Services\ListenerAnalytics\ListenerSampler;
use App\Services\ListenerAnalytics\ListenerStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class ListenerAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $days = in_array($request->integer('days'), [1, 7, 30, 90, 365], true) ? $request->integer('days') : 7;
        $stats = new ListenerStats($days);
        $s = StreamSetting::current();

        return view('admin.analytics.listeners', [
            'days' => $days, 'stream' => $s, 'summary' => $stats->summary(), 'series' => $stats->series(), 'heatmap' => $stats->heatmap(),
            'topTracks' => $stats->topTracks(), 'topArtists' => $stats->topArtists(), 'bestAudience' => $stats->bestAudience(),
            'countries' => $stats->countries(), 'cities' => $stats->cities(),
            'lastSample' => ListenerSnapshot::latest('sampled_at')->first(),
            'geoDb' => ListenerSampler::geoDbAvailable(), 'geoStatus' => Cache::get('exyu.geo_status'),
            'cronOk' => ($c = Cache::get('exyu:schedule_last_run')) && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($c), true) <= 10,
            'canSettings' => $request->user()->hasPermission('stream.manage'),
        ]);
    }

    public function saveIcecast(Request $request)
    {
        abort_unless($request->user()->hasPermission('stream.manage'), 403);
        $data = $request->validate([
            'icecast_admin_url' => 'nullable|url:http,https|max:255', 'icecast_admin_user' => 'nullable|string|max:100',
            'icecast_admin_password' => 'nullable|string|max:200', 'icecast_mount' => 'nullable|string|max:100|regex:/^\/?[A-Za-z0-9._\-\/]+$/',
        ]);
        $s = StreamSetting::current();
        $s->fill(collect($data)->except('icecast_admin_password')->all());
        if (filled($data['icecast_admin_password'] ?? null)) {
            $s->icecast_admin_password = Crypt::encryptString($data['icecast_admin_password']);
        }
        if ($request->boolean('clear_password')) {
            $s->icecast_admin_password = null;
        }
        $s->save();

        return back()->with('success', __('Podešavanja Icecast admin API-ja su sačuvana.'));
    }

    public function testIcecast(Request $request, ListenerSampler $sampler)
    {
        abort_unless($request->user()->hasPermission('stream.manage'), 403);
        $s = StreamSetting::current();
        if (! $s->hasIcecastAdmin()) {
            return back()->with('error', __('Unesite adresu, korisnika, lozinku i mount.'));
        }
        try {
            $list = $sampler->fetchListClients($s);
        } catch (\Throwable $e) {
            return back()->with('error', __('Veza nije uspela: :e', ['e' => mb_substr($e->getMessage(), 0, 200)]));
        }

        return back()->with('success', __('Veza radi. Trenutno povezanih slušalaca: :list.:value', ['list' => count($list), 'value' => (ListenerSampler::geoDbAvailable() ? '' : __(' GeoIP baza nije pronađena – države i gradovi se neće beležiti.'))]));
    }
}

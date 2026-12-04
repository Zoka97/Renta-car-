<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EncyclopediaImportItem;
use App\Services\Encyclopedia\MusicBrainzImporter;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Muzička enciklopedija → Uvoz (MusicBrainz) (2.7.1). */
class EncyclopediaImportController extends Controller
{
    public function index(Request $request, MusicBrainzImporter $importer)
    {
        $status = $request->input('status');

        return view('admin.encyclopedia.import', [
            'cfg' => MusicBrainzImporter::config(),
            'st' => $importer->status(),
            'items' => EncyclopediaImportItem::query()
                ->when($status && in_array($status, ['pending', 'done', 'error', 'skipped'], true), fn ($q) => $q->where('status', $status))
                ->latest('updated_at')->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'countries' => 'nullable|array', 'countries.*' => [Rule::in(array_keys(MusicBrainzImporter::COUNTRIES))],
            'year_from' => 'nullable|integer|min:1900|max:2100', 'year_to' => 'nullable|integer|min:1900|max:2100|gte:year_from',
        ]);
        MusicBrainzImporter::saveConfig([
            'enabled' => $request->boolean('enabled'), 'countries' => array_values($data['countries'] ?? []),
            'year_from' => $data['year_from'] ?? null, 'year_to' => $data['year_to'] ?? null,
            'members' => $request->boolean('members'), 'tracks' => $request->boolean('tracks'), 'live' => $request->boolean('live'), 'compilations' => $request->boolean('compilations'),
        ]);
        Audit::log('settings_updated', null, sr_text('Uvoz iz MusicBrainz-a: :s', ['s' => $request->boolean('enabled') ? 'uključen' : 'isključen']));

        return back()->with('success', __('Podešavanja uvoza su sačuvana.'));
    }

    /** Starts a short batch now (about 2 minutes, in the background after the response). */
    public function run(Request $request)
    {
        Audit::log('encyclopedia_import_started', null, sr_text('Uvoz iz MusicBrainz-a ručno pokrenut'));
        dispatch(function () {
            @set_time_limit(400);
            app(MusicBrainzImporter::class)->run(120);
        })->afterResponse();

        return back()->with('success', __('Uvoz je pokrenut (oko 2 minuta). Osvežite stranicu da vidite napredak.'));
    }

    /** Queues one MusicBrainz artist (by link or ID) first. */
    public function artist(Request $request, MusicBrainzImporter $importer)
    {
        $data = $request->validate(['mbid' => 'required|string|max:200']);
        if (! preg_match('/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i', $data['mbid'], $m)) {
            return back()->with('error', __('Unesite link ili ID izvođača sa musicbrainz.org.'));
        }
        $importer->enqueue('artist', strtolower($m[1]), null, 1);

        return back()->with('success', __('Izvođač je stavljen na početak reda za uvoz.'));
    }

    /** Puts failed steps back into the queue. */
    public function retry()
    {
        $n = EncyclopediaImportItem::where('status', 'error')->update(['status' => 'pending', 'attempts' => 0, 'error' => null]);

        return back()->with('success', __('Ponovo u redu: :n koraka.', ['n' => $n]));
    }
}

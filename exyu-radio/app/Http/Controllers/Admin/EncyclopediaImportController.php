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
            'st' => $importer->status(), 'progress' => $importer->progress(),
            'items' => EncyclopediaImportItem::query()
                ->when($status && in_array($status, ['pending', 'done', 'error', 'skipped'], true), fn ($q) => $q->where('status', $status))
                ->latest('updated_at')->paginate(30)->withQueryString(),
            'status' => $status,
            'review' => $review = EncyclopediaImportItem::imagesForReview()->orderBy('id')->limit(24)->get(),
            'reviewCount' => $review->isNotEmpty() ? EncyclopediaImportItem::imagesForReview()->count() : 0,
            'reviewMedia' => \App\Models\Media::whereIn('id', $review->map(fn ($i) => $i->result['media_id'] ?? 0))->get()->keyBy('id'),
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'countries' => 'nullable|array', 'countries.*' => [Rule::in(array_keys(MusicBrainzImporter::COUNTRIES))],
            'year_from' => 'nullable|integer|min:1900|max:2100', 'year_to' => 'nullable|integer|min:1900|max:2100|gte:year_from',
            'images_mode' => ['nullable', Rule::in(array_keys(MusicBrainzImporter::IMAGE_MODES))],
        ]);
        MusicBrainzImporter::saveConfig([
            'enabled' => $request->boolean('enabled'), 'countries' => array_values($data['countries'] ?? []),
            'year_from' => $data['year_from'] ?? null, 'year_to' => $data['year_to'] ?? null,
            'members' => $request->boolean('members'), 'tracks' => $request->boolean('tracks'), 'live' => $request->boolean('live'), 'compilations' => $request->boolean('compilations'),
            'images_covers' => $request->boolean('images_covers'), 'images_artists' => $request->boolean('images_artists'),
            'images_mode' => $data['images_mode'] ?? MusicBrainzImporter::config()['images_mode'],
            'appearances' => $request->boolean('appearances'), 'facts' => $request->boolean('facts'),
        ]);
        Audit::log('settings_updated', null, sr_text('Uvoz iz MusicBrainz-a: :s', ['s' => $request->boolean('enabled') ? 'uključen' : 'isključen']));

        return back()->with('success', __('Podešavanja uvoza su sačuvana.'));
    }

    /**
     * Starts the import job: the first batch begins right after the response, then the scheduler continues it
     * every minute until the queue is empty – also when this page is closed. At the end a notification is sent.
     */
    public function run(Request $request, MusicBrainzImporter $importer)
    {
        $importer->start($request->user());
        Audit::log('encyclopedia_import_started', null, sr_text('Uvoz iz MusicBrainz-a ručno pokrenut'));
        dispatch(function () {
            @set_time_limit(400);
            app(MusicBrainzImporter::class)->run(240);
        })->afterResponse();

        return back()->with('success', __('Uvoz je pokrenut i radi u pozadini dok se ne završi – možete da napustite ovu stranicu. Kada se završi, stići će obaveštenje.'));
    }

    /** 2.7.4: queues covers and artist photos for everything already imported and starts the job (progress bar + notification). */
    public function images(Request $request, MusicBrainzImporter $importer)
    {
        $cfg = MusicBrainzImporter::config();
        if (! $cfg['images_covers'] && ! $cfg['images_artists']) {
            return back()->with('error', __('Uključite omote albuma ili fotografije izvođača u podešavanjima uvoza.'));
        }
        $n = $importer->seedImages();
        if (! $n && ! EncyclopediaImportItem::where('status', 'pending')->exists()) {
            return back()->with('success', __('Svi uvezeni izvođači i albumi već imaju sliku ili su već provereni.'));
        }
        if (! MusicBrainzImporter::job()) {
            $importer->start($request->user());
        }
        Audit::log('encyclopedia_images_started', null, sr_text('Preuzimanje slika za enciklopediju pokrenuto (:n koraka)', ['n' => $n]));
        dispatch(function () {
            @set_time_limit(400);
            app(MusicBrainzImporter::class)->run(240);
        })->afterResponse();

        return back()->with('success', __('Preuzimanje slika je pokrenuto (:n koraka) i radi u pozadini – kada se završi, stići će obaveštenje.', ['n' => $n]));
    }

    /** 2.7.5: brings the already imported archive up to date (album types, song order, compilations, facts). */
    public function upgrade(Request $request, MusicBrainzImporter $importer)
    {
        $n = $importer->seedUpgrade();
        if (! $n && ! EncyclopediaImportItem::where('status', 'pending')->exists()) {
            return back()->with('success', __('Uvezena arhiva je već ažurna.'));
        }
        if (! MusicBrainzImporter::job()) {
            $importer->start($request->user());
        }
        Audit::log('encyclopedia_upgrade_started', null, sr_text('Ažuriranje uvezene arhive pokrenuto (:n koraka)', ['n' => $n]));
        dispatch(function () {
            @set_time_limit(400);
            app(MusicBrainzImporter::class)->run(240);
        })->afterResponse();

        return back()->with('success', __('Ažuriranje uvezene arhive je pokrenuto (:n koraka) i radi u pozadini – kada se završi, stići će obaveštenje.', ['n' => $n]));
    }

    public function approveImage(EncyclopediaImportItem $item, MusicBrainzImporter $importer)
    {
        $ok = $importer->approveImage($item);

        return back()->with($ok ? 'success' : 'error', $ok ? __('Slika je odobrena i prikazuje se na sajtu.') : __('Slika ne može da se odobri (obrađena je ili je odrednica obrisana).'));
    }

    public function approveImages(Request $request, MusicBrainzImporter $importer)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $n = 0;
        foreach (EncyclopediaImportItem::imagesForReview()->whereIn('id', array_slice($ids, 0, 100))->get() as $item) {
            $n += (int) $importer->approveImage($item);
        }
        Audit::log('encyclopedia_images_approved', null, sr_text('Enciklopedija: odobreno :n slika', ['n' => $n]));

        return back()->with('success', __('Odobreno slika: :n.', ['n' => $n]));
    }

    public function rejectImage(EncyclopediaImportItem $item, MusicBrainzImporter $importer)
    {
        if (($item->result['state'] ?? null) === 'review') {
            $importer->rejectImage($item);
        }

        return back()->with('success', __('Slika je odbijena i obrisana.'));
    }

    public function stop(MusicBrainzImporter $importer)
    {
        $importer->stop();
        Audit::log('encyclopedia_import_stopped', null, sr_text('Uvoz iz MusicBrainz-a zaustavljen'));

        return back()->with('success', __('Uvoz je zaustavljen. Već uvezeni podaci ostaju; „Pokreni sada“ nastavlja od mesta gde je stao.'));
    }

    /** JSON for the progress bar (polled every few seconds). */
    public function progress(MusicBrainzImporter $importer)
    {
        return response()->json($importer->progress());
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

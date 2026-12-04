<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\EncyclopediaFact;
use App\Models\Track;
use App\Services\ArchiveSearch;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin → Muzička enciklopedija → Zanimljivosti o pesmama (2.7.5).
 * Facts from MusicBrainz / Wikidata (each with its source) and facts written by editors; any fact can be hidden.
 */
class EncyclopediaFactController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $facts = EncyclopediaFact::with('subject')
            ->when($request->input('origin'), fn ($x, $o) => $x->where('origin', $o))
            ->when($request->input('kind'), fn ($x, $k) => $x->where('kind', $k))
            ->when($request->input('state') === 'hidden', fn ($x) => $x->where('is_active', false))
            ->when($q !== '', function ($x) use ($q) {
                $words = ArchiveSearch::words($q);
                $x->where(function ($w) use ($words) {
                    $w->where(function ($t) use ($words) {
                        $t->where('subject_type', (new Track)->getMorphClass())->whereIn('subject_id', Track::select('id')->where(function ($tt) use ($words) {
                            foreach ($words as $word) {
                                $tt->where('match_key', 'like', '%'.$word.'%');
                            }
                        }));
                    })->orWhere(function ($a) use ($words) {
                        $a->where('subject_type', (new Album)->getMorphClass())->whereIn('subject_id', Album::select('id')->where(function ($aa) use ($words) {
                            foreach ($words as $word) {
                                $aa->where('search_key', 'like', '%'.$word.'%');
                            }
                        }));
                    });
                });
            })
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.encyclopedia.facts', [
            'facts' => $facts,
            'counts' => EncyclopediaFact::selectRaw('origin, count(*) as n')->groupBy('origin')->pluck('n', 'origin'),
            'filters' => $request->only(['q', 'origin', 'kind', 'state']),
        ]);
    }

    /** Songs and albums for the "add a fact" field (autocomplete). */
    public function subjects(Request $request, ArchiveSearch $search)
    {
        $q = (string) $request->query('q', '');
        if (mb_strlen(trim($q)) < 2) {
            return response()->json([]);
        }
        $tracks = $search->tracks($q)->limit(8)->get()->map(fn (Track $t) => ['id' => 'track:'.$t->id, 'name' => $t->title.' – '.($t->artist?->name ?? ''), 'kind' => __('Pesma')]);
        $albums = $search->albums($q)->limit(5)->get()->map(fn (Album $a) => ['id' => 'album:'.$a->id, 'name' => $a->title.' – '.($a->artist?->name ?? '').($a->release_year ? ' ('.$a->release_year.')' : ''), 'kind' => __('Album')]);

        return response()->json($tracks->concat($albums)->values());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'regex:/^(track|album):\d+$/'],
            'body_sr' => 'required|string|max:600', 'body_en' => 'nullable|string|max:600',
            'source_url' => 'nullable|url|max:500', 'source_title' => 'nullable|string|max:255',
        ]);
        [$type, $id] = explode(':', $data['subject']);
        $subject = $type === 'track' ? Track::findOrFail($id) : Album::findOrFail($id);
        $fact = EncyclopediaFact::create(['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->id, 'kind' => 'editor', 'origin' => 'editor',
            'body' => array_filter(['sr' => trim($data['body_sr']), 'en' => trim((string) ($data['body_en'] ?? ''))]), 'source_url' => $data['source_url'] ?? null,
            'source_title' => $data['source_title'] ?? null, 'created_by' => $request->user()->id, 'sort_order' => 1]);
        Audit::log('encyclopedia_fact_created', $fact, sr_text('Zanimljivost dodata: :t', ['t' => \Illuminate\Support\Str::limit($data['body_sr'], 80)]));

        return back()->with('success', __('Zanimljivost je dodata i prikazuje se slušaocima.'));
    }

    public function update(Request $request, EncyclopediaFact $fact)
    {
        if ($request->has('is_active')) {
            $fact->update(['is_active' => $request->boolean('is_active')]);
            Audit::log('encyclopedia_fact_toggled', $fact, sr_text('Zanimljivost #:id: :s', ['id' => $fact->id, 's' => $fact->is_active ? 'prikazana' : 'sakrivena']));

            return back()->with('success', $fact->is_active ? __('Zanimljivost se ponovo prikazuje.') : __('Zanimljivost je sakrivena.'));
        }
        $data = $request->validate(['body_sr' => 'required|string|max:600', 'body_en' => 'nullable|string|max:600']);
        $fact->update(['body' => array_filter(['sr' => trim($data['body_sr']), 'en' => trim((string) ($data['body_en'] ?? ''))])]);

        return back()->with('success', __('Zanimljivost je sačuvana.'));
    }

    public function destroy(EncyclopediaFact $fact)
    {
        if ($fact->origin !== 'editor') {
            // facts from open sources would come back with the next import: they are hidden instead
            $fact->update(['is_active' => false]);

            return back()->with('success', __('Zanimljivost iz otvorenog izvora je sakrivena (ne briše se, da se ne bi vratila pri sledećem uvozu).'));
        }
        $fact->delete();

        return back()->with('success', __('Zanimljivost je obrisana.'));
    }
}

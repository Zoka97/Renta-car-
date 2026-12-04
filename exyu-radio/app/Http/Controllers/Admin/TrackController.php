<?php

namespace App\Http\Controllers\Admin;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Services\Library\TrackMerger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TrackController extends CrudController
{
    protected string $model = Track::class;

    protected string $route = 'tracks';

    protected string $title = 'Pesme (muzička arhiva)';

    protected string $singular = 'pesma';

    protected array $searchable = ['title'];

    protected ?array $slug = ['field' => 'slug', 'from' => 'title'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naziv pesme', 'required' => true, 'rules' => 'required|string|max:200'],
            ['name' => 'artist_id', 'label' => 'Izvođač', 'type' => 'select', 'required' => true, 'options' => Artist::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'required|exists:artists,id', 'span' => '',
                'help' => 'Nema izvođača na listi? Dodajte ga u Radio → Izvođači.'],
            ['name' => 'album_id', 'label' => 'Album', 'type' => 'select', 'options' => Album::with('artist')->orderBy('title')->get()->mapWithKeys(fn ($a) => [$a->id => $a->title.' – '.$a->artist?->name])->all(), 'rules' => 'nullable|exists:albums,id', 'span' => ''],
            ['name' => 'genre_id', 'label' => 'Žanr', 'type' => 'select', 'options' => Genre::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('name')])->all(), 'rules' => 'nullable|exists:genres,id', 'span' => ''],
            ['name' => 'release_year', 'label' => 'Godina izdanja', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'duration', 'label' => 'Trajanje (mm:ss)', 'virtual' => true, 'rules' => ['nullable', 'regex:/^\d{1,3}:[0-5]\d$/'], 'span' => '',
                'value' => $item?->duration_seconds ? sprintf('%d:%02d', intdiv($item->duration_seconds, 60), $item->duration_seconds % 60) : ''],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:220', 'span' => ''],
            ['name' => 'cover_media_id', 'label' => 'Omot (prazno = omot albuma)', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'is_votable', 'label' => 'Uključena u glasanje za top listu', 'type' => 'checkbox'],
            ['name' => 'broadcast_rights', 'label' => 'Prava za emitovanje', 'type' => 'select', 'required' => true, 'options' => Track::RIGHTS, 'rules' => 'required|in:'.implode(',', array_keys(Track::RIGHTS)), 'span' => '',
                'help' => 'Samo pesme sa statusom „odobreno“ mogu ući u red muzičkih želja (ručno ili preko AI agenta).'],
            ['name' => 'rights_expires_at', 'label' => 'Prava važe do (prazno = bez roka)', 'type' => 'date', 'rules' => 'nullable|date', 'span' => '',
                'value' => $item?->rights_expires_at?->format('Y-m-d')],
            ['name' => 'is_requestable', 'label' => 'Dostupna za muzičke želje slušalaca', 'type' => 'checkbox', 'default' => true],
            ['name' => 'external_id', 'label' => 'ID u streaming / playout sistemu (npr. AzuraCast request ID)', 'rules' => 'nullable|string|max:120', 'span' => ''],
            ['name' => 'audio_path', 'label' => 'Audio fajl na streaming serveru (putanja)', 'rules' => 'nullable|string|max:500', 'span' => '', 'placeholder' => 'npr. ExYu/Bijelo Dugme - Lipe cvatu.mp3',
                'help' => 'Status „Dostupan“ postavlja tek sinhronizacija sa provajderom (Streaming provajderi), ne ručni unos.'],
            ['name' => 'aliases', 'label' => 'Alternativni nazivi pesme (jedan po redu)', 'type' => 'textarea', 'rows' => 3, 'rules' => 'nullable|string|max:2000',
                'help' => 'Pomaže pri prepoznavanju želja: skraćeni nazivi, česte greške, ćirilica, naziv iz refrena…'],
        ];
    }

    protected function columns(): array
    {
        return ['code' => 'ID', 'title' => 'Pesma', 'artist' => 'Izvođač', 'album' => 'Album', 'release_year' => 'God.', 'dur' => 'Trajanje', 'play_count' => 'Emitovano', 'rights' => 'Prava', 'audio' => 'Audio', 'sync' => 'Sinhronizacija'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $q = Track::query()->with('artist', 'album');
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$t%")->orWhere('code', 'like', "%$t%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$t%"))->orWhereHas('album', fn ($a) => $a->where('title', 'like', "%$t%")));
        }

        return $q->when($request->query('votable') !== null && $request->query('votable') !== '', fn ($q) => $q->where('is_votable', $request->boolean('votable')))
            ->when($request->query('artist'), fn ($q, $a) => $q->where('artist_id', $a))
            ->when(array_key_exists((string) $request->query('rights'), Track::RIGHTS), fn ($q) => $q->where('broadcast_rights', $request->query('rights')))
            ->when(array_key_exists((string) $request->query('decade'), self::decades()), fn ($q) => $q->decade((int) $request->query('decade')))
            ->when($request->query('decade') === 'none', fn ($q) => $q->whereNull('release_year'))
            ->when(array_key_exists((string) $request->query('audio'), Track::AUDIO), fn ($q) => $q->where('audio_status', $request->query('audio')))
            ->when(array_key_exists((string) $request->query('sync'), Track::SYNC), fn ($q) => $q->where('sync_status', $request->query('sync')))
            ->when($request->query('origin') === 'library', fn ($q) => $q->library())
            ->when($request->query('origin') === 'catalog', fn ($q) => $q->where('origin', 'musicbrainz'))
            ->orderBy($request->query('sort') === 'plays' ? 'play_count' : 'id', 'desc');
    }

    protected function filters(Request $request): array
    {
        return [
            'votable' => ['label' => 'Glasanje', 'options' => ['1' => 'U glasanju', '0' => 'Nije u glasanju']],
            'rights' => ['label' => 'Prava', 'options' => Track::RIGHTS],
            'decade' => ['label' => 'Decenija', 'options' => self::decades() + ['none' => 'Bez godine izdanja']],
            'audio' => ['label' => 'Audio', 'options' => Track::AUDIO],
            'sync' => ['label' => 'Sinhronizacija', 'options' => Track::SYNC],
            'origin' => ['label' => 'Poreklo', 'options' => ['library' => 'Biblioteka radija', 'catalog' => 'Katalog enciklopedije (MusicBrainz, bez audio fajla)']],
            'sort' => ['label' => 'Sortiranje', 'options' => ['plays' => 'Najviše emitovane']],
        ];
    }

    /** 1950 => "50-e" … 2020 => "2020-e". */
    public static function decades(): array
    {
        $out = [];
        for ($d = 1950; $d <= 2020; $d += 10) {
            $short = $d < 2000 ? substr((string) $d, 2) : (string) $d;
            $out[$d] = app()->getLocale() === 'sr' ? $short.'-e' : $short.'s';
        }

        return $out;
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'code' => '<code class="whitespace-nowrap text-[11px] text-muted">'.e($item->code).'</code>',
            'audio' => '<span class="badge '.(['available' => 'badge-green', 'linked' => 'badge-brown', 'missing' => 'badge-red'][$item->audio_status] ?? 'badge-gray').'" title="'.e($item->audio_path).'">'.e(__(Track::AUDIO[$item->audio_status] ?? $item->audio_status)).'</span>',
            'sync' => '<span class="badge '.(['synced' => 'badge-green', 'changed' => 'badge-orange', 'error' => 'badge-red'][$item->sync_status] ?? 'badge-gray').'" title="'.e($item->sync_error ?: ($item->synced_at ? $item->synced_at->format('d.m.Y H:i') : '')).'">'.e(__(Track::SYNC[$item->sync_status] ?? $item->sync_status)).'</span>',
            'artist' => e($item->artist?->name),
            'album' => e($item->album?->title ?? '—'),
            'dur' => e($item->durationLabel() ?? '—'),
            'rights' => '<span class="badge '.(['cleared' => 'badge-green', 'restricted' => 'badge-red'][$item->broadcast_rights] ?? 'badge-gray').'">'.e(__(Track::RIGHTS[$item->broadcast_rights] ?? $item->broadcast_rights)).'</span>',
            default => parent::column($item, $key),
        };
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $d = $request->input('duration');
        $item->duration_seconds = $d ? ((int) explode(':', $d)[0] * 60 + (int) explode(':', $d)[1]) : null;
    }

    /**
     * Audit 2.5.0, BUG-16: deleting a track permanently deletes votes, playlist items, favourites, queue items and songs of the day.
     * When such data exists the deletion needs an explicit confirmation (form on the track page).
     */
    public function destroy(string $id)
    {
        $track = Track::findOrFail($id);
        $impact = $track->deletionImpact();
        if ($impact && ! request()->boolean('confirm_cascade')) {
            return redirect()->route('admin.tracks.edit', $track)->with('error', __('Pesma se koristi (:list). Brisanjem bi se trajno obrisali i ti podaci. Ako pesma samo ne treba da se pušta, isključite „Dostupna za muzičke želje slušalaca“ ili je uklonite iz plejlisti. Za trajno brisanje potvrdite u delu „Brisanje pesme“.', [
                'list' => collect($impact)->map(fn ($n, $label) => $n.' '.__($label))->join(', '),
            ]));
        }
        if ($impact) {
            \App\Support\Audit::log('track_deleted_with_data', $track, sr_text('Pesma „:title“ obrisana zajedno sa: :list', ['title' => $track->title, 'list' => collect($impact)->map(fn ($n, $l) => "$n $l")->join(', ')]));
        }

        return parent::destroy($id);
    }

    protected function viewData(?Model $item): array
    {
        return ['sidebar' => 'admin.tracks.sidebar', 'history' => $item ? TrackHistory::where('track_id', $item->id)->latest('played_at')->limit(10)->get() : collect(),
            'deletionImpact' => $item ? $item->deletionImpact() : []];
    }

    public function index(Request $request)
    {
        $view = parent::index($request);

        return $view->with('extraActions', view('admin.tracks.import', ['duplicates' => app(TrackMerger::class)->count()])->render());
    }

    /** Duplicates screen: tracks with the same normalised artist + title. */
    public function duplicates(TrackMerger $merger)
    {
        return view('admin.tracks.duplicates', ['groups' => $merger->groups(), 'total' => $merger->count()]);
    }

    public function merge(Request $request, TrackMerger $merger)
    {
        $data = $request->validate(['keep' => 'required|integer|exists:tracks,id', 'duplicate' => 'required|integer|different:keep|exists:tracks,id', 'confirm' => 'accepted']);
        $keep = Track::findOrFail($data['keep']);
        $dup = Track::findOrFail($data['duplicate']);
        $label = $dup->code.' '.$dup->label();
        $moved = $merger->merge($keep, $dup);
        \App\Support\Audit::log('track_merged', $keep, sr_text('Duplikat :dup spojen u :keep (premešteno zapisa: :n)', ['dup' => $label, 'keep' => $keep->code, 'n' => array_sum($moved)]));

        return back()->with('success', __('Duplikat je spojen u :keep. Premešteno zapisa: :n.', ['keep' => $keep->code.' '.$keep->label(), 'n' => array_sum($moved)]));
    }

    /** CSV import: artist;title;album;year;duration(mm:ss);genre;rights(cleared|restricted|unknown);external_id — creates missing artists/albums. */
    public function import(Request $request)
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt|max:5120']);
        $fh = fopen($request->file('csv')->getRealPath(), 'r');
        $first = fgets($fh);
        $delim = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($fh);
        $created = $skipped = 0;
        $line = 0;
        while (($row = fgetcsv($fh, 0, $delim)) !== false) {
            $line++;
            $row = array_map(fn ($v) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)), $row);
            if ($line === 1 && in_array(mb_strtolower($row[0] ?? ''), ['artist', 'izvođač', 'izvodjac', 'izvodjač'], true)) {
                continue;
            }
            [$artistName, $title] = [$row[0] ?? '', $row[1] ?? ''];
            if ($artistName === '' || $title === '' || $line > 20000) {
                $skipped++;

                continue;
            }
            $artist = Artist::firstOrCreate(['name' => mb_substr($artistName, 0, 191)], ['slug' => unique_slug(Artist::class, $artistName)]);
            if (Track::where('match_key', Track::makeMatchKey($artist->name, $title))->exists()) {
                $skipped++;

                continue;
            }
            $album = null;
            if (! empty($row[2])) {
                $album = Album::firstOrCreate(['artist_id' => $artist->id, 'title' => mb_substr($row[2], 0, 191)], ['slug' => unique_slug(Album::class, $artist->name.' '.$row[2]), 'release_year' => (int) ($row[3] ?? 0) ?: null]);
            }
            $genre = ! empty($row[5]) ? Genre::whereTranslation('name', $row[5], 'sr')->first() : null;
            $dur = null;
            if (! empty($row[4]) && preg_match('/^(\d+):(\d{2})$/', $row[4], $m)) {
                $dur = $m[1] * 60 + $m[2];
            }
            $t = new Track(['artist_id' => $artist->id, 'album_id' => $album?->id, 'genre_id' => $genre?->id, 'title' => mb_substr($title, 0, 200),
                'release_year' => (int) ($row[3] ?? 0) ?: null, 'duration_seconds' => $dur,
                'broadcast_rights' => array_key_exists(strtolower($row[6] ?? ''), Track::RIGHTS) ? strtolower($row[6]) : 'unknown',
                'external_id' => ! empty($row[7]) ? mb_substr($row[7], 0, 120) : null]);
            $t->slug = unique_slug(Track::class, $artist->name.' '.$title);
            $t->save();
            $created++;
        }
        fclose($fh);

        return back()->with('success', __('Uvoz završen: dodato :created pesama, preskočeno :skipped (duplikati ili prazni redovi).', ['created' => $created, 'skipped' => $skipped]));
    }

    /** JSON search for pickers (playlists, chart). */
    public function search(Request $request)
    {
        $t = trim((string) $request->query('q'));

        return response()->json(Track::with('artist')
            ->when($t, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%$t%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$t%"))))
            ->orderBy('title')->limit(20)->get()->map(fn ($tr) => ['id' => $tr->id, 'label' => $tr->label(), 'year' => $tr->release_year]));
    }

    public function history(Request $request)
    {
        $rows = TrackHistory::with('track.artist')
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where('raw_title', 'like', "%$t%"))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('played_at', $d))
            ->when($request->query('unmatched'), fn ($q) => $q->whereNull('track_id'))
            ->latest('played_at')->paginate(50)->withQueryString();

        return view('admin.tracks.history', ['rows' => $rows]);
    }
}

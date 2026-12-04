<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RotationCategory;
use App\Models\RotationClock;
use App\Models\RotationSchedule;
use App\Models\StreamSetting;
use App\Services\Automation\PlaylistGenerator;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Radio Automation: overview, weekly schedule grid, playlist generator, generated schedules, rotation report. */
class AutomationController extends Controller
{
    public function index(PlaylistGenerator $gen)
    {
        $categories = RotationCategory::orderBy('name')->get();
        $s = StreamSetting::current();

        return view('admin.automation.index', [
            'categories' => $categories->map(fn ($c) => ['c' => $c, 'eligible' => $c->tracks()->count()]),
            'clocks' => RotationClock::count(),
            'scheduledHours' => RotationSchedule::count(),
            'separation' => PlaylistGenerator::separation(),
            'upcoming' => $gen->upcoming(now(), 8),
            'generated' => Playlist::generated()->where('ends_at', '>', now()->subDay())->orderBy('starts_at')->get(),
            'fallback' => Playlist::where('is_fallback', true)->withCount('items')->get(),
            'stream' => $s,
            'auto' => (bool) setting('automation.auto_generate', false),
        ]);
    }

    public function schedule()
    {
        return view('admin.automation.schedule', [
            'clocks' => RotationClock::orderBy('name')->get(),
            'grid' => RotationSchedule::all()->mapWithKeys(fn ($r) => [$r->weekday.'-'.$r->hour => $r->rotation_clock_id])->all(),
        ]);
    }

    public function saveSchedule(Request $request)
    {
        $data = $request->validate(['grid' => 'array', 'grid.*' => 'array', 'grid.*.*' => 'nullable|integer|exists:rotation_clocks,id']);
        $rows = [];
        foreach ($data['grid'] ?? [] as $day => $hours) {
            foreach ((array) $hours as $hour => $clock) {
                if ($clock && (int) $day >= 1 && (int) $day <= 7 && (int) $hour >= 0 && (int) $hour <= 23) {
                    $rows[] = ['weekday' => (int) $day, 'hour' => (int) $hour, 'rotation_clock_id' => (int) $clock];
                }
            }
        }
        RotationSchedule::query()->delete();
        if ($rows) {
            RotationSchedule::insert($rows);
        }
        Audit::log('automation.schedule_saved', null, sr_text(':rows sati u nedeljnom rasporedu', ['rows' => count($rows)]));

        return back()->with('success', __('Nedeljni raspored je sačuvan (:rows od 168 sati ima šablon).', ['rows' => count($rows)]));
    }

    public function generate(Request $request, PlaylistGenerator $gen)
    {
        $data = $request->validate(['date' => 'required|date', 'hour' => 'required|integer|min:0|max:23', 'hours' => 'required|integer|min:1|max:168', 'replace' => 'nullable|boolean']);
        $from = Carbon::parse($data['date'])->setTime((int) $data['hour'], 0);
        if (RotationSchedule::count() === 0) {
            return back()->with('error', __('Nedeljni raspored nema nijedan šablon. Prvo napravite kategorije, šablone i raspored.'));
        }
        try {
            $p = $gen->generate($from, (int) $data['hours'], $request->user()->id, $request->boolean('replace'));
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', __(':getmessage Označite „Zameni postojeći“ da biste ga zamenili.', ['getmessage' => $e->getMessage()]));
        }
        Audit::log('automation.generated', $p, $p->name);
        $r = $p->report;
        $msg = 'Generisano: '.$r['tracks'].' pesama.';
        if ($r['empty_slots'] || $r['no_clock']) {
            return redirect()->route('admin.automation.playlists.show', $p)->with('error', __(':msg Raspored nije potpun – pogledajte izveštaj.', ['msg' => $msg]));
        }

        return redirect()->route('admin.automation.playlists.show', $p)->with('success', $msg);
    }

    public function playlists()
    {
        return view('admin.automation.playlists', ['playlists' => Playlist::generated()->withCount('items')->orderByDesc('starts_at')->paginate(30)]);
    }

    public function show(Playlist $playlist)
    {
        abort_unless($playlist->generated_by === 'generator', 404);
        $items = PlaylistTrack::where('playlist_id', $playlist->id)->with('track.artist', 'category', 'jingle')->orderBy('scheduled_at')->get();

        return view('admin.automation.show', ['playlist' => $playlist, 'items' => $items->groupBy(fn ($i) => $i->scheduled_at?->format('Y-m-d H:00'))]);
    }

    public function export(Playlist $playlist)
    {
        abort_unless($playlist->generated_by === 'generator', 404);
        $name = 'raspored-'.$playlist->starts_at->format('Y-m-d-H').'.csv';

        return response()->streamDownload(function () use ($playlist) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['scheduled_at', 'type', 'code', 'artist', 'title', 'album', 'duration_seconds', 'duration_estimated', 'external_id', 'audio_path', 'category']);
            PlaylistTrack::where('playlist_id', $playlist->id)->with('track.artist', 'track.album', 'category', 'jingle')->orderBy('scheduled_at')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $i) {
                    if ($i->jingle) {
                        fputcsv($out, [$i->scheduled_at?->format('Y-m-d H:i:s'), $i->jingle->type, '', '', $i->jingle->name, '', $i->jingle->duration_seconds, $i->duration_estimated ? 1 : 0, $i->jingle->external_id, $i->jingle->audio_path, '']);

                        continue;
                    }
                    fputcsv($out, [$i->scheduled_at?->format('Y-m-d H:i:s'), 'track', $i->track?->code, $i->track?->artist?->name, $i->track?->title, $i->track?->album?->title,
                        $i->track?->duration_seconds, $i->duration_estimated ? 1 : 0, $i->track?->external_id, $i->track?->audio_path, $i->category?->name]);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Playlist $playlist)
    {
        abort_unless($playlist->generated_by === 'generator', 404);
        $name = $playlist->name;
        $playlist->delete();

        return redirect()->route('admin.automation.playlists')->with('success', __('Raspored „:name“ je obrisan.', ['name' => $name]));
    }

    public function report(Request $request, PlaylistGenerator $gen)
    {
        $days = in_array($request->integer('days'), [1, 7, 30], true) ? $request->integer('days') : 7;

        return view('admin.automation.report', ['days' => $days, 'v' => $gen->violations($days), 'separation' => PlaylistGenerator::separation()]);
    }
}

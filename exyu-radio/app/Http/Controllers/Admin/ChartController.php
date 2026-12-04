<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartSnapshot;
use App\Models\Track;
use App\Models\Vote;
use App\Services\ChartService;
use Illuminate\Http\Request;

class ChartController extends Controller
{
    public function index(Request $request, ChartService $chart)
    {
        return view('admin.chart.index', [
            'weekly' => $chart->ranking('weekly', null, (int) setting('chart.size', 20)),
            'monthly' => $chart->ranking('monthly', null, (int) setting('chart.size', 20)),
            'weekKey' => ChartService::weekKey(),
            'monthKey' => ChartService::monthKey(),
            'votable' => Track::with('artist')->where('is_votable', true)->orderBy('title')->get(),
            'snapshots' => ChartSnapshot::orderByDesc('period_key')->paginate(20),
            'votesWeek' => Vote::where('period_week', ChartService::weekKey())->count(),
            'votersWeek' => Vote::where('period_week', ChartService::weekKey())->distinct()->count('voter_hash'),
        ]);
    }

    /** Replace the voting list (tracks marked as votable). */
    public function votable(Request $request)
    {
        $request->validate(['tracks' => 'nullable|array|max:500', 'tracks.*' => 'integer|exists:tracks,id']);
        $ids = array_map('intval', (array) $request->input('tracks', []));
        Track::where('is_votable', true)->whereNotIn('id', $ids ?: [0])->update(['is_votable' => false]);
        Track::whereIn('id', $ids)->update(['is_votable' => true]);

        return back()->with('success', __('Lista za glasanje je sačuvana (:ids pesama).', ['ids' => count($ids)]));
    }

    public function snapshot(Request $request, ChartService $chart)
    {
        $data = $request->validate(['type' => 'required|in:weekly,monthly', 'key' => ['required', 'string', 'max:10', 'regex:/^\d{4}-(W\d{2}|\d{2})$/']]);
        $snap = $chart->snapshot($data['type'], $data['key']);

        return redirect()->route('admin.chart.show', $snap)->with('success', __('Rezultati su arhivirani.'));
    }

    public function show(ChartSnapshot $snapshot)
    {
        return view('admin.chart.show', ['snap' => $snapshot->load('entries')]);
    }

    public function destroy(ChartSnapshot $snapshot)
    {
        $snapshot->delete();

        return redirect()->route('admin.chart.index')->with('success', __('Arhivirani rezultat je obrisan.'));
    }
}

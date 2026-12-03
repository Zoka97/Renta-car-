<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\ArchiveItem;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\Festival;
use App\Models\FestivalEdition;
use App\Models\FestivalPerformance;
use App\Models\HistoricalEvent;
use App\Models\Label;
use App\Models\Place;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SongOfDay;
use App\Services\Retro\SongOfDayPicker;
use Illuminate\Http\Request;

/** Overview of the Music Encyclopedia + Retro features (counts and gaps, all from the database). */
class EncyclopediaController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $enc = module_enabled('encyclopedia') && $u->hasPermission('encyclopedia.manage');
        $retro = module_enabled('retro_features') && $u->hasPermission('retro.manage');

        $data = ['enc' => $enc, 'retro' => $retro];
        if ($enc) {
            $data['counts'] = [
                'labels' => Label::count(), 'festivals' => Festival::count(), 'editions' => FestivalEdition::count(),
                'performances' => FestivalPerformance::count(), 'members' => ArtistMember::count(),
                'events' => HistoricalEvent::count(), 'places' => Place::count(),
            ];
            $data['gaps'] = [
                ['Izvođači bez mesta nastanka (ne vide se na mapi)', Artist::whereNull('origin_place_id')->count(), route('admin.artists.index')],
                ['Mesta bez koordinata', Place::whereNull('lat')->count(), route('admin.places.index')],
                ['Albumi bez izdavačke kuće', Album::whereNull('label_id')->whereNull('label')->count(), route('admin.albums.index')],
                ['Albumi bez godine izdanja (ne vide se na vremenskoj liniji)', Album::whereNull('release_year')->count(), route('admin.albums.index')],
                ['Bendovi bez unetih članova', Artist::where('kind', 'band')->doesntHave('members')->count(), route('admin.artist-members.index')],
                ['Događaji sa tačnim datumom (za „Na današnji dan“)', HistoricalEvent::whereNotNull('event_day')->count(), route('admin.historical-events.index'), true],
                ['Neobjavljeni događaji', HistoricalEvent::where('is_published', false)->count(), route('admin.historical-events.index')],
            ];
        }
        if ($retro) {
            $data['today'] = SongOfDay::today();
            $data['upcoming'] = SongOfDay::with('track.artist')->whereDate('day', '>', today())->orderBy('day')->limit(7)->get();
            $data['retroCounts'] = [
                'songs' => SongOfDay::count(), 'archive' => ArchiveItem::count(), 'quizzes' => Quiz::count(),
                'published_quizzes' => Quiz::where('is_published', true)->has('questions')->count(), 'attempts' => QuizAttempt::count(),
            ];
            $data['auto'] = (bool) setting('retro.song_of_day_auto', false);
        }

        return view('admin.encyclopedia.index', $data);
    }

    public function autoSong(SongOfDayPicker $picker)
    {
        $song = $picker->pick();
        if (! $song) {
            return back()->with('error', __('U biblioteci nema pesama sa potvrđenim pravom emitovanja (ili su sve bile pesma dana u poslednjih godinu dana).'));
        }

        return back()->with('success', __('Pesma dana za danas: :title – :name', ['title' => $song->track?->title, 'name' => $song->track?->artist?->name]));
    }
}

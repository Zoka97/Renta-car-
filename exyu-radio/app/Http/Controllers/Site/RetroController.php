<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\ArchiveItem;
use App\Models\Artist;
use App\Models\FestivalEdition;
use App\Models\HistoricalEvent;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SongOfDay;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Services\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Retro Music Features: song of the day, on this day, decades, quizzes and the retro archive. */
class RetroController extends Controller
{
    private function alternates(string $route, array $params = []): array
    {
        return collect(locales())->mapWithKeys(fn ($l) => [$l => lroute($route, $params, $l)])->all();
    }

    public function songOfDay(SeoManager $seo)
    {
        $seo->title(__('Pesma dana'))->description(__('Svakog dana jedna ExYu pesma i priča o njoj.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Pesma dana'))->alternates($this->alternates('song_of_day'));
        $today = SongOfDay::today();
        $past = SongOfDay::with('track.artist', 'track.album.cover', 'track.cover')->whereDate('day', '<', today())->orderByDesc('day')->paginate(20);

        return view('site.retro.song-of-day', compact('today', 'past'));
    }

    /** Parse ?d=MM-DD (defaults to today). */
    private function day(Request $request): Carbon
    {
        if (preg_match('/^(\d{2})-(\d{2})$/', (string) $request->query('d'), $m) && checkdate((int) $m[1], (int) $m[2], 2000)) {
            return Carbon::create(2000, (int) $m[1], (int) $m[2]); // leap year so 29 Feb is valid
        }

        return Carbon::create(2000, today()->month, today()->day);
    }

    public function onThisDay(Request $request, SeoManager $seo)
    {
        $day = $this->day($request);
        $label = $day->translatedFormat('j. F');
        $seo->title(__('Na današnji dan').' – '.$label)->description(__('Šta se dogodilo na današnji dan u istoriji ExYu muzike.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Na današnji dan'))->alternates($this->alternates('on_this_day'));
        if ($request->has('d')) {
            $seo->noindex();
        }

        $events = module_enabled('encyclopedia')
            ? HistoricalEvent::published()->onDay($day->month, $day->day)->with('artist', 'album', 'festival', 'media')->orderBy('event_year')->get()
            : collect();
        $festivals = module_enabled('encyclopedia')
            ? FestivalEdition::with('festival')->whereNotNull('starts_on')->get()->filter(fn ($e) => $e->starts_on->month === $day->month && $e->starts_on->day === $day->day)->sortBy('year')
            : collect();
        $songs = SongOfDay::with('track.artist')->whereDate('day', '<', today())->get()
            ->filter(fn ($s) => $s->day->month === $day->month && $s->day->day === $day->day)->sortByDesc('day');
        // What this station actually played on this date in previous years (from the broadcast history).
        $played = TrackHistory::whereNotNull('track_title')->where('played_at', '<', today()->startOfYear())
            ->get(['artist_name', 'track_title', 'played_at'])
            ->filter(fn ($h) => $h->played_at->month === $day->month && $h->played_at->day === $day->day)
            ->groupBy(fn ($h) => $h->played_at->year)->sortKeysDesc()->map(fn ($g) => $g->unique(fn ($h) => $h->artist_name.$h->track_title)->take(10));

        return view('site.retro.on-this-day', [
            'day' => $day, 'label' => $label, 'events' => $events, 'festivals' => $festivals, 'songs' => $songs, 'played' => $played,
            'prev' => $day->copy()->subDay()->format('m-d'), 'next' => $day->copy()->addDay()->format('m-d'),
        ]);
    }

    public function decade(int $decade, SeoManager $seo)
    {
        abort_unless($decade >= 1950 && $decade <= 2020 && $decade % 10 === 0, 404);
        $range = [$decade, $decade + 9];
        $title = __('ExYu muzika :decade-ih', ['decade' => $decade]);
        $seo->title($title)->description(__('Albumi, izvođači, festivali i događaji ExYu muzike :decade-ih godina.', ['decade' => $decade]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Decenije'))->breadcrumb($decade.'-e')
            ->alternates($this->alternates('decade', ['decade' => $decade]));

        $enc = module_enabled('encyclopedia');
        $data = [
            'decade' => $decade, 'title' => $title,
            'albums' => Album::with('artist', 'cover')->whereBetween('release_year', $range)->orderBy('release_year')->orderBy('title')->limit(48)->get(),
            'artists' => Artist::whereNotNull('active_from')->where('active_from', '<=', $range[1])->where(fn ($q) => $q->whereNull('active_to')->orWhere('active_to', '>=', $range[0]))->orderBy('name')->limit(60)->get(),
            'topTracks' => Track::with('artist')->whereBetween('release_year', $range)->where('play_count', '>', 0)->orderByDesc('play_count')->limit(10)->get(),
            'events' => $enc ? HistoricalEvent::published()->whereBetween('event_year', $range)->orderBy('event_year')->orderBy('event_month')->orderBy('event_day')->get() : collect(),
            'editions' => $enc ? FestivalEdition::with(['festival', 'performances' => fn ($q) => $q->where('placement', 1)->with('artist', 'track')])->whereBetween('year', $range)->orderBy('year')->get() : collect(),
            'archive' => ArchiveItem::where('is_published', true)->with('media')->whereBetween('year', $range)->orderBy('year')->limit(12)->get(),
            'quizzes' => Quiz::where('is_published', true)->where('decade', $decade)->has('questions')->get(),
            'decades' => collect(range(1960, 2000, 10)),
        ];
        $data['empty'] = $data['albums']->isEmpty() && $data['artists']->isEmpty() && $data['events']->isEmpty() && $data['editions']->isEmpty() && $data['archive']->isEmpty();
        if ($data['empty']) {
            $seo->noindex();
        }

        return view('site.retro.decade', $data);
    }

    public function quizzes(SeoManager $seo)
    {
        $seo->title(__('ExYu muzički kvizovi'))->description(__('Proverite koliko znate o ExYu muzici.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Kvizovi'))->alternates($this->alternates('quizzes'));
        $quizzes = Quiz::where('is_published', true)->has('questions')->withCount('questions', 'attempts')->latest()->get();

        return view('site.retro.quizzes', compact('quizzes'));
    }

    private function findQuiz(string $slug): Quiz
    {
        return Quiz::where('slug', $slug)->where('is_published', true)->has('questions')->with('questions')->firstOrFail();
    }

    public function quiz(string $slug, SeoManager $seo)
    {
        $quiz = $this->findQuiz($slug);
        $seo->title($quiz->t('title'))->description($quiz->t('description') ?: __('ExYu muzički kviz.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Kvizovi'), lroute('quizzes'))->breadcrumb($quiz->t('title'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $quiz->url($l)])->all());

        return view('site.retro.quiz', ['quiz' => $quiz, 'result' => null]);
    }

    public function submitQuiz(Request $request, string $slug, SeoManager $seo)
    {
        $quiz = $this->findQuiz($slug);
        $data = $request->validate(['answers' => 'array', 'answers.*' => 'nullable|integer|min:1|max:6']);
        $answers = $data['answers'] ?? [];
        $rows = [];
        $score = 0;
        foreach ($quiz->questions as $q) {
            $given = isset($answers[$q->id]) ? (int) $answers[$q->id] : null;
            $ok = $given === (int) $q->correct;
            $score += $ok ? 1 : 0;
            $rows[$q->id] = ['given' => $given, 'ok' => $ok];
        }
        QuizAttempt::create(['quiz_id' => $quiz->id, 'score' => $score, 'total' => $quiz->questions->count(),
            'ip_hash' => hash('sha256', $request->ip().'|'.config('app.key'))]);
        $stats = QuizAttempt::where('quiz_id', $quiz->id)->select(DB::raw('count(*) as n'), DB::raw('avg(score * 1.0 / total) as avg'))->first();
        $seo->title($quiz->t('title'))->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Kvizovi'), lroute('quizzes'))->breadcrumb($quiz->t('title'));
        $seo->noindex();

        return view('site.retro.quiz', ['quiz' => $quiz, 'result' => ['score' => $score, 'total' => $quiz->questions->count(), 'rows' => $rows,
            'plays' => (int) $stats->n, 'avg' => $stats->avg !== null ? round($stats->avg * 100) : null]]);
    }

    public function archive(Request $request, SeoManager $seo)
    {
        $types = ArchiveItem::TYPES;
        $type = $request->query('type');
        $type = $type === 'albums' || isset($types[$type]) ? $type : null;
        $decade = $request->integer('decade') ?: null;
        if ($decade && ($decade < 1950 || $decade > 2020 || $decade % 10)) {
            $decade = null;
        }
        $seo->title(__('Retro arhiva: omoti, plakati i fotografije'))->description(__('Arhiva omota ploča, koncertnih i festivalskih plakata i fotografija ExYu scene.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Retro arhiva'))->alternates($this->alternates('retro_archive'));
        if ($request->query()) {
            $seo->noindex();
        }

        if ($type === 'albums') {
            $items = Album::with('artist', 'cover')->whereNotNull('cover_media_id')
                ->when($decade, fn ($q) => $q->whereBetween('release_year', [$decade, $decade + 9]))
                ->orderBy('release_year')->paginate(30)->withQueryString();
        } else {
            $items = ArchiveItem::where('is_published', true)->with('media', 'artist', 'album', 'festival')
                ->when($type, fn ($q) => $q->where('type', $type))
                ->when($decade, fn ($q) => $q->whereBetween('year', [$decade, $decade + 9]))
                ->orderBy('year')->orderBy('id')->paginate(30)->withQueryString();
        }

        return view('site.retro.archive', compact('items', 'types', 'type', 'decade'));
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Festival;
use App\Models\FestivalEdition;
use App\Models\HistoricalEvent;
use App\Models\Label;
use App\Models\Place;
use App\Services\SeoManager;
use Illuminate\Http\Request;

/** Public ExYu Music Encyclopedia: index, labels, festivals, timeline, music map. Only stored data is shown. */
class EncyclopediaController extends Controller
{
    private function alternates(string $route, array $params = []): array
    {
        return collect(locales())->mapWithKeys(fn ($l) => [$l => lroute($route, $params, $l)])->all();
    }

    public function index(SeoManager $seo)
    {
        $seo->title(__('ExYu muzička enciklopedija'))->description(__('Izdavačke kuće, festivali, članovi bendova i istorijski događaji ExYu muzičke scene.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Enciklopedija'))->alternates($this->alternates('encyclopedia'));

        return view('site.encyclopedia.index', [
            'labels' => Label::withCount('albums')->orderBy('name')->get(),
            'festivals' => Festival::withCount('editions')->orderBy('name')->get(),
            'events' => HistoricalEvent::published()->with('artist')->orderByDesc('event_year')->orderByDesc('event_month')->orderByDesc('event_day')->limit(8)->get(),
            'counts' => ['artists' => Artist::count(), 'bands' => Artist::where('kind', 'band')->has('members')->count(), 'events' => HistoricalEvent::published()->count(), 'places' => Place::whereNotNull('lat')->count()],
            'decades' => $this->decadesWithData(),
        ]);
    }

    /** Decades for which there is at least one album, event or festival edition. */
    public static function decadesWithData(): array
    {
        $years = collect()
            ->merge(Album::whereNotNull('release_year')->distinct()->pluck('release_year'))
            ->merge(module_enabled('encyclopedia') ? HistoricalEvent::published()->distinct()->pluck('event_year') : [])
            ->merge(module_enabled('encyclopedia') ? FestivalEdition::distinct()->pluck('year') : []);

        return $years->map(fn ($y) => intdiv((int) $y, 10) * 10)->filter(fn ($d) => $d >= 1950 && $d <= 2020)->unique()->sort()->values()->all();
    }

    public function label(string $slug, SeoManager $seo)
    {
        $label = Label::where('slug', $slug)->with(['logo', 'albums.artist', 'albums.cover'])->firstOrFail();
        $seo->title($label->name)->description(strip_tags((string) $label->t('description')) ?: __('Izdanja izdavačke kuće :name u ExYu muzičkoj arhivi.', ['name' => $label->name]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Enciklopedija'), lroute('encyclopedia'))->breadcrumb($label->name)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $label->url($l)])->all());
        $seo->addSchema(array_filter(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $label->name, 'url' => $label->url(),
            'foundingDate' => $label->founded_year ? (string) $label->founded_year : null, 'sameAs' => $label->website ?: null]));

        return view('site.encyclopedia.label', compact('label'));
    }

    public function festival(string $slug, SeoManager $seo)
    {
        $festival = Festival::where('slug', $slug)->with(['logo', 'place', 'editions.poster', 'editions.performances.artist', 'editions.performances.track'])->firstOrFail();
        $seo->title($festival->name)->description(strip_tags((string) $festival->t('description')) ?: __('Istorija festivala :name: izdanja, izvođači i nagrade.', ['name' => $festival->name]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Enciklopedija'), lroute('encyclopedia'))->breadcrumb($festival->name)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $festival->url($l)])->all());
        $events = HistoricalEvent::published()->where('festival_id', $festival->id)->orderBy('event_year')->get();

        return view('site.encyclopedia.festival', compact('festival', 'events'));
    }

    public function timeline(Request $request, SeoManager $seo)
    {
        $decades = $this->decadesWithData();
        $decade = (int) $request->query('decade', $decades[0] ?? 1970);
        abort_unless($decade >= 1950 && $decade <= 2020 && $decade % 10 === 0, 404);
        $seo->title(__('Vremenska linija ExYu muzike').' – '.$decade.'-e')->description(__('Događaji, albumi i festivali ExYu muzike godinu po godinu.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Enciklopedija'), lroute('encyclopedia'))->breadcrumb(__('Vremenska linija'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('timeline', [], $l).'?decade='.$decade])->all());

        $range = [$decade, $decade + 9];
        $years = [];
        foreach (HistoricalEvent::published()->with('artist')->whereBetween('event_year', $range)->orderBy('event_month')->orderBy('event_day')->get() as $e) {
            $years[$e->event_year][] = ['kind' => 'event', 'item' => $e];
        }
        foreach (Album::with('artist', 'cover')->whereBetween('release_year', $range)->orderBy('title')->get() as $a) {
            $years[$a->release_year][] = ['kind' => 'album', 'item' => $a];
        }
        foreach (FestivalEdition::with(['festival', 'performances' => fn ($q) => $q->where('placement', 1)->with('artist', 'track')])->whereBetween('year', $range)->get() as $ed) {
            $years[$ed->year][] = ['kind' => 'festival', 'item' => $ed];
        }
        ksort($years);

        return view('site.encyclopedia.timeline', compact('decades', 'decade', 'years'));
    }

    public function map(SeoManager $seo)
    {
        $seo->title(__('Muzička mapa ExYu scene'))->description(__('Gradovi iz kojih su potekli ExYu izvođači i u kojima su se održavali festivali.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Enciklopedija'), lroute('encyclopedia'))->breadcrumb(__('Muzička mapa'))
            ->alternates($this->alternates('map'));
        $places = Place::with(['artists' => fn ($q) => $q->orderBy('name'), 'festivals'])->get()
            ->filter(fn ($p) => $p->artists->isNotEmpty() || $p->festivals->isNotEmpty())->sortBy('name')->values();
        $points = $places->filter->hasCoordinates()->map(fn ($p) => [
            'name' => $p->label(), 'lat' => $p->lat, 'lng' => $p->lng,
            'artists' => $p->artists->map(fn ($a) => ['name' => $a->name, 'url' => $a->url()])->values(),
            'festivals' => $p->festivals->map(fn ($f) => ['name' => $f->name, 'url' => $f->url()])->values(),
        ])->values();

        return view('site.encyclopedia.map', [
            'places' => $places->groupBy(fn ($p) => $p->country ?: __('Ostalo')),
            'points' => $points,
            'tileUrl' => (string) setting('map.tile_url', ''),
            'attribution' => (string) setting('map.attribution', ''),
        ]);
    }
}

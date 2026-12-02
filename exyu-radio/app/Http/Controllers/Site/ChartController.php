<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ChartSnapshot;
use App\Services\SeoManager;

class ChartController extends Controller
{
    public function index(SeoManager $seo)
    {
        $seo->title(__('ExYu Top lista'))->description(__('Glasajte za omiljene ExYu pesme. Nedeljna i mesečna top lista ExYu Radija.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Top lista'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('chart', [], $l)])->all());
        $history = ChartSnapshot::orderByDesc('period_key')->take(24)->get()->groupBy('period_type');

        return view('site.chart', compact('history'));
    }

    public function archive(string $type, string $period, SeoManager $seo)
    {
        $snapshot = ChartSnapshot::where('period_type', $type)->where('period_key', $period)->with('entries.track.artist')->firstOrFail();
        $label = $type === 'weekly' ? __('Nedeljna lista :p', ['p' => $period]) : __('Mesečna lista :p', ['p' => $period]);
        $seo->title($label)->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Top lista'), lroute('chart'))->breadcrumb($label)
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('chart.archive', ['type' => $type, 'period' => $period], $l)])->all());

        return view('site.chart-archive', compact('snapshot', 'label'));
    }
}

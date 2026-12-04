<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdEvent;
use App\Models\Advertisement;
use App\Models\Advertiser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdReportController extends Controller
{
    private function data(Request $request): array
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'advertiser' => 'nullable|exists:advertisers,id', 'campaign' => 'nullable|string|max:150']);
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        $ads = Advertisement::with('placement', 'advertiser')
            ->when($request->advertiser, fn ($q, $a) => $q->where('advertiser_id', $a))
            ->when($request->campaign, fn ($q, $c) => $q->where('campaign', $c))
            ->get()->keyBy('id');

        $agg = AdEvent::select('advertisement_id', 'type', DB::raw('COUNT(*) c'))
            ->whereIn('advertisement_id', $ads->keys()->all() ?: [0])
            ->whereBetween('occurred_on', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->groupBy('advertisement_id', 'type')->get();

        $rows = $ads->map(function ($ad) use ($agg) {
            $imp = (int) $agg->where('advertisement_id', $ad->id)->where('type', 'impression')->sum('c');
            $clk = (int) $agg->where('advertisement_id', $ad->id)->where('type', 'click')->sum('c');

            // Cost in the period from the real events (flat price is shown as the total contract price).
            $cost = match ($ad->price_model) {
                'cpm' => round($imp * (float) $ad->price / 1000, 2), 'cpc' => round($clk * (float) $ad->price, 2), 'flat' => (float) $ad->price, default => null,
            };

            return (object) ['ad' => $ad, 'impressions' => $imp, 'clicks' => $clk, 'ctr' => $imp ? round($clk / $imp * 100, 2) : 0, 'cost' => $cost];
        })->sortByDesc('impressions')->values();

        $daily = AdEvent::select('occurred_on', 'type', DB::raw('COUNT(*) c'))
            ->whereIn('advertisement_id', $ads->keys()->all() ?: [0])
            ->whereBetween('occurred_on', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->groupBy('occurred_on', 'type')->orderBy('occurred_on')->get()
            ->groupBy(fn ($r) => Carbon::parse($r->occurred_on)->toDateString())
            ->map(fn ($g) => ['i' => (int) $g->where('type', 'impression')->sum('c'), 'c' => (int) $g->where('type', 'click')->sum('c')]);

        return [
            'rows' => $rows, 'daily' => $daily, 'from' => $from, 'to' => $to,
            'advertiser' => $request->advertiser ? Advertiser::find($request->advertiser) : null,
            'totals' => ['i' => $rows->sum('impressions'), 'c' => $rows->sum('clicks'), 'cost' => $rows->whereNotNull('cost')->isNotEmpty() ? round($rows->sum('cost'), 2) : null],
            'currency' => setting('ads.currency', 'RSD'),
            'advertisers' => Advertiser::orderBy('name')->pluck('name', 'id'),
            'campaigns' => Advertisement::whereNotNull('campaign')->distinct()->orderBy('campaign')->pluck('campaign'),
        ];
    }

    public function index(Request $request)
    {
        return view('admin.ad-reports.index', $this->data($request));
    }

    public function print(Request $request)
    {
        return view('admin.ad-reports.print', $this->data($request));
    }

    public function export(Request $request)
    {
        $d = $this->data($request);

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Period', $d['from']->format('Y-m-d').' – '.$d['to']->format('Y-m-d')], ';');
            fputcsv($out, ['Reklama', 'Kampanja', 'Oglašivač', 'Pozicija', 'Prikazi', 'Klikovi', 'CTR %', 'Obračun', 'Iznos ('.$d['currency'].')', 'Budžet'], ';');
            $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;
            foreach ($d['rows'] as $r) {
                fputcsv($out, [$safe($r->ad->name), $safe($r->ad->campaign), $safe($r->ad->advertiser?->name), $r->ad->placement?->name, $r->impressions, $r->clicks, number_format($r->ctr, 2, ',', ''),
                    $r->ad->price_model ?? '', $r->cost === null ? '' : number_format($r->cost, 2, ',', ''), $r->ad->budget === null ? '' : number_format((float) $r->ad->budget, 2, ',', '')], ';');
            }
            fclose($out);
        }, 'exyu-ads-'.$d['from']->format('Ymd').'-'.$d['to']->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

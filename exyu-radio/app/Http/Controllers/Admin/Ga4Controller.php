<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\Ga4Reports;
use App\Support\Audit;
use Illuminate\Http\Request;

/** GA4 reports (optional): read-only data from the owner's Google Analytics 4 property. */
class Ga4Controller extends Controller
{
    public function index(Request $request, Ga4Reports $ga)
    {
        $status = $ga->status();
        $days = (int) $request->query('days', 28);
        $report = $properties = null;
        $error = null;
        try {
            if ($status === 'connected' || $status === 'error') {
                $report = $ga->report($days);
                $status = 'connected';
            } elseif ($status === 'no_property') {
                $properties = $ga->properties();
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            $status = 'error';
        }

        return view('admin.analytics.ga4', [
            'status' => $status, 'report' => $report, 'properties' => $properties, 'error' => $error, 'property' => $ga->property(),
            'days' => in_array($days, [7, 28, 90], true) ? $days : 28, 'measurementId' => setting('analytics.ga4_id'),
            'canConnect' => $request->user()->hasPermission('seo.manage') && module_enabled('seo_advanced'),
        ]);
    }

    public function property(Request $request, Ga4Reports $ga)
    {
        $data = $request->validate(['property' => ['nullable', 'regex:/^\d{4,20}$/']]);
        $ga->setProperty($data['property'] ?? null);
        Audit::log('ga4_property', null, sr_text('GA4 svojstvo: :p', ['p' => $data['property'] ?? '—']));

        return redirect()->route('admin.analytics.ga4')->with('success', __('GA4 svojstvo je sačuvano.'));
    }

    public function refresh(Ga4Reports $ga)
    {
        $ga->forget();

        return back()->with('success', __('GA4 podaci će biti ponovo učitani.'));
    }
}

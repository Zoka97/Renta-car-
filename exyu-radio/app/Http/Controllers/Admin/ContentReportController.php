<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentReport;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** 2.7.7: listener reports of content (comments, messages, requests) – remove the content or dismiss the report. */
class ContentReportController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), ContentReport::STATUSES) ? $request->query('status') : 'open';
        $items = ContentReport::with('reportable', 'handler')->where('status', $status)->latest()->paginate(30)->withQueryString();

        return view('admin.community.reports', ['items' => $items, 'status' => $status,
            'counts' => ContentReport::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function resolve(Request $request, ContentReport $report)
    {
        $data = $request->validate(['action' => 'required|in:remove,dismiss', 'resolution' => 'nullable|string|max:500']);
        abort_unless($report->status === 'open', 422);
        $target = $report->reportable;
        $remove = $data['action'] === 'remove';
        if ($remove && $target) {
            if (method_exists($target, 'moderate')) {
                $target->moderate('rejected', $request->user(), 'Prijava sadržaja: '.(ContentReport::REASONS[$report->reason] ?? $report->reason));
            } else {
                $target->forceFill(['status' => 'rejected', 'moderated_by' => $request->user()->id, 'moderated_at' => now()])->save();
            }
        } elseif (! $remove && $target && ! ContentReport::where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)->where('status', 'open')->whereKeyNot($report->id)->exists()) {
            $target->forceFill(['is_flagged' => false, 'flag_reason' => null])->save();
        }
        // All open reports about the same content get the same decision.
        $same = ContentReport::where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)->where('status', 'open')->get();
        foreach ($same as $r) {
            $r->update(['status' => $remove ? 'removed' : 'dismissed', 'resolution' => $data['resolution'] ?? null, 'handled_by' => $request->user()->id, 'handled_at' => now()]);
            $this->notifyReporter($r);
        }
        Audit::log('reports.'.$data['action'], null, $report->typeLabel().' #'.$report->reportable_id);

        return back()->with('success', $remove ? __('Sadržaj je uklonjen sa sajta.') : __('Prijava je odbačena – sadržaj ostaje objavljen.'));
    }

    /** DSA: the reporter who left an email is told what was decided. */
    private function notifyReporter(ContentReport $r): void
    {
        if (! $r->email || config('mail.default') === 'log' && ! app()->runningUnitTests()) {
            return;
        }
        $site = setting('site.name', 'EXYU RADIO');
        $text = $r->status === 'removed'
            ? "Hvala na prijavi. Pregledali smo prijavljeni sadržaj ({$r->typeLabel()}) i uklonili ga sa sajta {$site}."
            : "Hvala na prijavi. Pregledali smo prijavljeni sadržaj ({$r->typeLabel()}) i zaključili da ne krši pravila sajta {$site}, pa ostaje objavljen.";
        if ($r->resolution) {
            $text .= "\n\nObrazloženje: ".$r->resolution;
        }
        $text .= "\n\nAko se ne slažete sa odlukom, možete odgovoriti na ovaj email u roku od 6 meseci.";
        try {
            Mail::raw($text, fn ($m) => $m->to($r->email)->subject('Odluka o vašoj prijavi – '.$site));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

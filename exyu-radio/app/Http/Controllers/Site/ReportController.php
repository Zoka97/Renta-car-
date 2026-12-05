<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ContentReport;
use App\Services\NotificationCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** 2.7.7: „Prijavi sadržaj“ next to comments and published listener messages (no account needed). */
class ReportController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(setting('legal.reports', true), 404);
        $data = $request->validate([
            'type' => 'required|in:'.implode(',', array_keys(ContentReport::TYPES)),
            'id' => 'required|integer|min:1',
            'reason' => 'required|in:'.implode(',', array_keys(ContentReport::REASONS)),
            'details' => 'nullable|string|max:1000',
            'email' => 'nullable|email:rfc|max:191',
            'website' => 'nullable|max:0', // honeypot
        ]);
        $class = ContentReport::TYPES[$data['type']];
        $target = $class::query()->where('status', 'approved')->find($data['id']);
        abort_unless($target, 404);

        $ip = ip_hash(null, 'report');
        $dupe = ContentReport::where('reportable_type', $class)->where('reportable_id', $target->id)->where('ip_hash', $ip)
            ->where('created_at', '>', now()->subDay())->exists();
        if (! $dupe) {
            $report = ContentReport::create(['reportable_type' => $class, 'reportable_id' => $target->id, 'reason' => $data['reason'],
                'details' => isset($data['details']) ? strip_tags($data['details']) : null, 'email' => isset($data['email']) ? Str::lower($data['email']) : null,
                'listener_id' => auth('listener')->id(), 'ip_hash' => $ip, 'status' => 'open']);
            $target->forceFill(['is_flagged' => true, 'flag_reason' => Str::limit('Prijava: '.ContentReport::REASONS[$data['reason']], 250, '')])->save();
            NotificationCenter::send('content_report', __('Nova prijava sadržaja'), $report->typeLabel().': '.ContentReport::REASONS[$data['reason']],
                route('admin.reports.index'), 'content_report', 10);
        }

        return response()->json(['ok' => true, 'message' => __('Hvala! Prijava je primljena i moderator će je pregledati.')]);
    }
}

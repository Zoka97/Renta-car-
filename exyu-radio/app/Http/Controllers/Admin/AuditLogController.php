<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->query('event'), fn ($q, $e) => $q->where('event', $e))
            ->when($request->query('type'), fn ($q, $t) => $q->where('auditable_type', 'like', "%$t"))
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where('description', 'like', "%$t%"))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'events' => AuditLog::distinct()->orderBy('event')->pluck('event'),
            'types' => AuditLog::whereNotNull('auditable_type')->distinct()->pluck('auditable_type')->map(fn ($t) => class_basename($t))->unique()->sort()->values(),
        ]);
    }

    public function show(AuditLog $log)
    {
        return view('admin.audit.show', ['log' => $log->load('user')]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use Illuminate\Http\Request;

class NotFoundController extends Controller
{
    public function index(Request $request)
    {
        $logs = NotFoundLog::query()
            ->when(! $request->boolean('ignored'), fn ($q) => $q->where('is_ignored', false))
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where('path', 'like', "%$t%"))
            ->orderByDesc('hits')->paginate(50)->withQueryString();

        return view('admin.not-found.index', ['logs' => $logs]);
    }

    public function ignore(NotFoundLog $log)
    {
        $log->update(['is_ignored' => ! $log->is_ignored]);

        return back();
    }

    public function clear()
    {
        NotFoundLog::truncate();

        return back()->with('success', __('Lista 404 adresa je očišćena.'));
    }
}

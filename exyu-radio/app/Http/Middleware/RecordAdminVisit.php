<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Remembers the last admin pages a user opened ("Nedavno posećeno" in search and Recent Activity). */
class RecordAdminVisit
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $title = $request->attributes->get('admin_title');
        if (! $title || ! $request->isMethod('GET') || $request->ajax() || $response->getStatusCode() !== 200 || ! $request->user()) {
            return;
        }
        $url = mb_substr($request->fullUrl(), 0, 500);
        try {
            DB::table('admin_recent_pages')->upsert([['user_id' => $request->user()->id, 'url' => $url, 'title' => mb_substr((string) $title, 0, 160), 'visited_at' => now()]], ['user_id', 'url'], ['title', 'visited_at']);
            $keep = DB::table('admin_recent_pages')->where('user_id', $request->user()->id)->orderByDesc('visited_at')->limit(20)->pluck('id');
            DB::table('admin_recent_pages')->where('user_id', $request->user()->id)->whereNotIn('id', $keep)->delete();
        } catch (\Throwable $e) {
            // never break a page because of the history
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\SecurityLog;
use App\Models\StreamSetting;
use App\Services\Analytics;

class DashboardController extends Controller
{
    public function index(Analytics $analytics)
    {
        $user = auth()->user();
        $stream = StreamSetting::current();

        return view('admin.dashboard', [
            'totals' => $analytics->totals(30),
            'daily' => $analytics->daily(30),
            'topPages' => $analytics->topPages(30, 8),
            'referrers' => $analytics->topReferrers(30, 6),
            'devices' => $analytics->devices(30),
            'topArticles' => Article::published()->orderByDesc('views')->limit(6)->get(),
            'stats' => [
                'articles' => Article::count(),
                'articles_published' => Article::published()->count(),
                'pending_messages' => ListenerMessage::where('status', 'pending')->count(),
                'pending_requests' => MusicRequest::where('status', 'pending')->count(),
                'new_contact' => ContactMessage::where('status', 'new')->count(),
                'active_campaigns' => Advertisement::running()->count(),
            ],
            'stream' => $stream,
            'recentActions' => $user->hasPermission('audit.view') ? AuditLog::with('user')->latest('created_at')->limit(8)->get() : collect(),
            'failedLogins' => $user->hasPermission('security.view') ? SecurityLog::whereIn('event', ['login_failed', '2fa_failed'])->where('created_at', '>=', now()->subDay())->count() : null,
            'needs2fa' => ! $user->hasTwoFactorEnabled(),
        ]);
    }
}

<?php

namespace App\Admin;

use App\Models\AdEvent;
use App\Models\Advertisement;
use App\Models\AiAgent;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\ContactMessage;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\SecurityLog;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Models\User;
use App\Services\Ai\AgentRunner;
use App\Services\Analytics;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Smart Dashboard: widget registry + per-user layout (order and hidden widgets in users.admin_prefs.dashboard).
 * Every widget shows real data from the database or the connected systems – or an explicit "Not Connected" / empty state.
 */
class Dashboard
{
    public function __construct(private User $user) {}

    /** key => [title, permission (any), module, width: 1|2|3 columns] */
    public const WIDGETS = [
        'stream' => ['title' => 'Status streama', 'perm' => 'dashboard.view', 'module' => 'radio', 'width' => 1],
        'listeners' => ['title' => 'Aktivni slušaoci', 'perm' => 'dashboard.view', 'module' => 'radio', 'width' => 1],
        'now_playing' => ['title' => 'Trenutno emitovanje', 'perm' => 'dashboard.view', 'module' => 'radio', 'width' => 1],
        'integrations' => ['title' => 'Integracije i statusi', 'perm' => 'dashboard.view', 'module' => null, 'width' => 1],
        'license' => ['title' => 'Licenca', 'perm' => 'license.manage', 'module' => null, 'width' => 1],
        'library' => ['title' => 'Muzička biblioteka', 'perm' => 'music.manage', 'module' => null, 'width' => 1],
        'requests' => ['title' => 'Muzičke želje na čekanju', 'perm' => 'requests.moderate', 'module' => 'requests', 'width' => 1],
        'messages' => ['title' => 'Poruke na moderaciji', 'perm' => 'messages.moderate', 'module' => null, 'width' => 1],
        'articles' => ['title' => 'Članci koji čekaju', 'perm' => ['articles.manage', 'articles.manage_own', 'articles.review', 'articles.approve'], 'module' => 'magazine', 'width' => 1],
        'ai' => ['title' => 'AI agenti', 'perm' => 'ai.view', 'module' => 'ai', 'width' => 2],
        'alerts' => ['title' => 'Sistemska upozorenja', 'perm' => 'dashboard.view', 'module' => null, 'width' => 2],
        'visits' => ['title' => 'Posete sajtu (30 dana)', 'perm' => 'dashboard.view', 'module' => 'analytics', 'width' => 2],
        'listening' => ['title' => 'Statistika slušanja (7 dana)', 'perm' => 'dashboard.view', 'module' => 'radio', 'width' => 1],
        'ads' => ['title' => 'Oglašavanje (30 dana)', 'perm' => ['ads.manage', 'ads.reports'], 'module' => 'advertising', 'width' => 1],
        'quick' => ['title' => 'Brze akcije', 'perm' => null, 'module' => null, 'width' => 1],
        'activity' => ['title' => 'Najnovije aktivnosti', 'perm' => 'dashboard.view', 'module' => null, 'width' => 2],
        'top_content' => ['title' => 'Najposećeniji sadržaj', 'perm' => 'dashboard.view', 'module' => 'analytics', 'width' => 1],
    ];

    /** Widgets the user is allowed to see, in the user's order. */
    public function available(): array
    {
        $nav = Navigation::for($this->user);
        $all = array_filter(self::WIDGETS, fn ($w) => $nav->can($w['perm']) && (! $w['module'] || module_enabled($w['module'])));
        $order = (array) $this->user->adminPref('dashboard.order', []);
        $keys = array_values(array_unique(array_merge(array_intersect($order, array_keys($all)), array_keys($all))));

        return array_combine($keys, array_map(fn ($k) => ['title' => __($all[$k]['title'])] + $all[$k] + ['key' => $k], $keys));
    }

    public function hidden(): array
    {
        return array_values(array_intersect((array) $this->user->adminPref('dashboard.hidden', []), array_keys(self::WIDGETS)));
    }

    public function save(array $order, array $hidden): void
    {
        $valid = array_keys(self::WIDGETS);
        $this->user->setAdminPrefs(['dashboard' => [
            'order' => array_values(array_intersect($order, $valid)),
            'hidden' => array_values(array_intersect($hidden, $valid)),
        ]]);
    }

    public function data(string $key): array
    {
        return match ($key) {
            'stream', 'listeners' => $this->stream(),
            'now_playing' => $this->nowPlaying(),
            'integrations' => ['rows' => \App\Http\Controllers\Admin\IntegrationController::rows(app(\App\Services\Requests\RequestScheduler::class), app(\App\Services\Seo\SearchConsole::class), app(\App\Services\Monitoring\CdnManager::class))],
            'license' => app(\App\Services\Licensing\LicenseClient::class)->state(),
            'library' => [
                'tracks' => Track::count(), 'artists' => Artist::count(), 'albums' => Album::count(),
                'no_rights' => Track::where('broadcast_rights', '!=', 'cleared')->count(),
                'expiring' => Track::whereNotNull('rights_expires_at')->whereBetween('rights_expires_at', [now(), now()->addDays(30)])->count(),
            ],
            'requests' => ['pending' => MusicRequest::pending()->count(), 'flagged' => MusicRequest::pending()->where('is_flagged', true)->count(), 'oldest' => MusicRequest::pending()->min('created_at')],
            'messages' => ['pending' => ListenerMessage::pending()->count(), 'flagged' => ListenerMessage::pending()->where('is_flagged', true)->count(), 'contact' => $this->user->hasPermission('contact.view') ? ContactMessage::where('status', 'new')->count() : null],
            'articles' => [
                'review' => Article::whereIn('review_status', ['submitted', 'reviewed'])->count(),
                'approved' => Article::where('review_status', 'approved')->where('status', 'draft')->count(),
                'drafts' => Article::where('status', 'draft')->when(! $this->user->hasPermission('articles.manage'), fn ($q) => $q->where('author_id', $this->user->id))->count(),
                'scheduled' => Article::where('status', 'scheduled')->count(),
            ],
            'ai' => $this->ai(),
            'alerts' => ['alerts' => $this->alerts()],
            'visits' => app(Analytics::class)->totals(30) + ['daily' => app(Analytics::class)->daily(30)],
            'listening' => $this->listening(),
            'ads' => $this->ads(),
            'quick' => ['actions' => array_slice(QuickActions::for($this->user), 0, 6)],
            'activity' => ['logs' => AuditLog::with('user')->when(! $this->user->hasPermission('audit.view'), fn ($q) => $q->where('user_id', $this->user->id))->latest('created_at')->limit(8)->get()],
            'top_content' => ['pages' => app(Analytics::class)->topPages(30, 6)],
            default => [],
        };
    }

    private function stream(): array
    {
        $s = StreamSetting::current();

        return ['s' => $s, 'configured' => $s->isConfigured(), 'driver' => app(\App\Services\Requests\RequestScheduler::class)->driver($s)->label()];
    }

    private function nowPlaying(): array
    {
        $s = StreamSetting::current();
        $np = Cache::get('exyu.nowplaying'); // only what the site already fetched – the dashboard never invents a title

        return ['configured' => $s->isConfigured(), 'current' => $np['current'] ?? null, 'live' => $np['live'] ?? false,
            'fallback_title' => $s->current_title, 'checked' => $s->last_checked_at,
            'last_play' => TrackHistory::latest('played_at')->first()];
    }

    private function ai(): array
    {
        $runner = app(AgentRunner::class);
        $agents = AiAgent::orderBy('id')->get();

        return ['agents' => $agents->map(fn ($a) => ['agent' => $a, 'blocked' => $runner->blockReason($a), 'today' => $runner->todayRequests($a->key), 'spend' => $runner->monthSpend($a->key)]),
            'enabled' => (bool) setting('ai.enabled', false)];
    }

    private function listening(): array
    {
        $since = now()->subDays(7);
        $plays = TrackHistory::where('played_at', '>=', $since);

        return [
            'plays' => (clone $plays)->count(),
            'with_listeners' => (clone $plays)->whereNotNull('listeners')->count(),
            'avg_listeners' => (clone $plays)->whereNotNull('listeners')->avg('listeners'),
            'max_listeners' => (clone $plays)->max('listeners'),
            'top' => (clone $plays)->select('artist_name', 'track_title', DB::raw('count(*) as c'))->whereNotNull('track_title')
                ->groupBy('artist_name', 'track_title')->orderByDesc('c')->limit(5)->get(),
        ];
    }

    private function ads(): array
    {
        $since = now()->subDays(30)->toDateString();
        $agg = AdEvent::where('occurred_on', '>=', $since)->select('type', DB::raw('count(*) as c'))->groupBy('type')->pluck('c', 'type');
        $imp = (int) ($agg['impression'] ?? 0);
        $clk = (int) ($agg['click'] ?? 0);

        return ['running' => Advertisement::running()->count(), 'impressions' => $imp, 'clicks' => $clk, 'ctr' => $imp ? round($clk / $imp * 100, 2) : null,
            'ending' => Advertisement::running()->whereNotNull('ends_at')->where('ends_at', '<=', now()->addDays(7))->count()];
    }

    /** Real system warnings only (each derived from stored state). */
    public function alerts(): array
    {
        $a = [];
        $u = $this->user;
        if (! $u->hasTwoFactorEnabled()) {
            $a[] = ['level' => 'high', 'text' => __('Dvofaktorska zaštita nije uključena na vašem nalogu.'), 'url' => route('admin.profile.2fa')];
        }
        $s = StreamSetting::current();
        if ($s->isConfigured() && $s->status === 'offline') {
            $a[] = ['level' => 'critical', 'text' => __('Stream je offline:s', ['s' => ($s->last_error ? ': '.$s->last_error : '.')]), 'url' => $u->hasPermission('stream.manage') ? route('admin.stream.edit') : null];
        }
        if ($u->hasPermission('backups.manage')) {
            $last = Backup::latest('created_at')->first();
            if (! $last) {
                $a[] = ['level' => 'high', 'text' => __('Još nije napravljen nijedan backup.'), 'url' => route('admin.backups.index')];
            } elseif ($last->created_at->lt(now()->subDays(8))) {
                $a[] = ['level' => 'high', 'text' => __('Poslednji backup je star :last.', ['last' => $last->created_at->diffForHumans(null, true)]), 'url' => route('admin.backups.index')];
            }
            if (Backup::where('offsite_status', 'failed')->where('created_at', '>=', now()->subDays(7))->exists()) {
                $a[] = ['level' => 'high', 'text' => __('Slanje backup-a van hostinga nije uspelo u poslednjih 7 dana.'), 'url' => route('admin.backups.index')];
            }
        }
        if ($u->hasPermission('security.view')) {
            $failed = SecurityLog::whereIn('event', ['login_failed', '2fa_failed'])->where('created_at', '>=', now()->subDay())->count();
            if ($failed >= 10) {
                $a[] = ['level' => 'high', 'text' => __(':failed neuspešnih prijava u poslednja 24 sata.', ['failed' => $failed]), 'url' => route('admin.security.index')];
            }
        }
        if ($u->hasPermission('system.update')) {
            $failedJobs = DB::table('failed_jobs')->count();
            if ($failedJobs) {
                $a[] = ['level' => 'normal', 'text' => __(':failedjobs neuspelih pozadinskih zadataka (queue).', ['failedjobs' => $failedJobs]), 'url' => route('admin.logs')];
            }
            $last = Cache::get('exyu:schedule_last_run');
            if (! $last || now()->diffInMinutes(\Illuminate\Support\Carbon::parse($last)) > 10) {
                $a[] = ['level' => 'normal', 'text' => $last ? __('Cron (schedule:run) nije pokrenut od :diffforhumans.', ['diffforhumans' => \Illuminate\Support\Carbon::parse($last)->diffForHumans()]) : __('Nema zapisa da je cron (schedule:run) pokrenut – zakazani zadaci možda ne rade.'), 'url' => route('admin.help', 'INSTALL-cPanel')];
            }
            $free = @disk_free_space(storage_path());
            if ($free !== false && $free < 500 * 1024 * 1024) {
                $a[] = ['level' => 'high', 'text' => __('Na disku je ostalo manje od 500 MB.'), 'url' => null];
            }
        }
        if ($u->hasPermission('settings.manage') && ($missing = app(\App\Services\Legal\LegalProfile::class)->missing())) {
            $a[] = ['level' => 'normal', 'text' => __('Pravni tekstovi (politika privatnosti, impresum) nemaju sve podatke: :fields.', ['fields' => implode(', ', array_map(fn ($l) => __($l), $missing))]), 'url' => route('admin.settings.edit', 'legal')];
        }
        if ($u->hasPermission('messages.moderate') && ($open = \App\Models\ContentReport::where('status', 'open')->count())) {
            $a[] = ['level' => 'high', 'text' => __('Prijave sadržaja na čekanju: :n.', ['n' => $open]), 'url' => route('admin.reports.index')];
        }
        if ($u->hasPermission('ai.manage') && module_enabled('ai')) {
            $budget = (float) setting('ai.monthly_budget_usd', 0);
            if ($budget > 0 && app(AgentRunner::class)->monthSpend() >= $budget * .9) {
                $a[] = ['level' => 'normal', 'text' => __('AI troškovi su iskoristili 90% mesečnog budžeta.'), 'url' => route('admin.ai.costs')];
            }
        }

        return $a;
    }
}

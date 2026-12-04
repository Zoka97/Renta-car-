<?php

namespace App\Services\Monitoring;

use App\Models\Backup;
use App\Models\MonitorCheck;
use App\Models\StreamSetting;
use App\Services\NotificationCenter;
use App\Services\Updater;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * System monitoring. Every check measures something real; a check that cannot be measured because the
 * integration is not configured reports "unknown" (Not Connected), never "ok". Results are stored
 * (30 days) and a change to "fail" – and the recovery – sends a notification.
 */
class Monitor
{
    public const CHECKS = [
        'stream' => 'Streaming server', 'cron' => 'Cron (planer zadataka)', 'queue' => 'Red poslova (queue)', 'disk' => 'Prostor na disku',
        'backup' => 'Backup', 'database' => 'Baza podataka', 'errors' => 'Greške aplikacije (24 h)', 'ssl' => 'SSL sertifikat',
        'mail' => 'Slanje emaila', 'migrations' => 'Migracije baze', 'cdn' => 'CDN',
    ];

    /** @return array<string,array{status:string,message:string,value:?float}> */
    public function measure(?array $only = null): array
    {
        $out = [];
        foreach (array_keys(self::CHECKS) as $key) {
            if ($only && ! in_array($key, $only, true)) {
                continue;
            }
            try {
                $out[$key] = $this->{'check'.ucfirst($key)}();
            } catch (\Throwable $e) {
                $out[$key] = $this->r('fail', __('Provera nije uspela: :e', ['e' => mb_substr($e->getMessage(), 0, 200)]));
            }
        }

        return $out;
    }

    /** Measures, stores and alerts. Returns the results. */
    public function run(): array
    {
        return in_source_locale(fn () => $this->runInSourceLocale());
    }

    private function runInSourceLocale(): array
    {
        $prev = $this->latest();
        $results = $this->measure();
        $now = now();
        foreach ($results as $key => $r) {
            MonitorCheck::create(['check' => $key, 'status' => $r['status'], 'message' => mb_substr($r['message'], 0, 300), 'value' => $r['value'], 'checked_at' => $now]);
            $before = $prev[$key]->status ?? null;
            if ($r['status'] === 'fail' && $before !== 'fail') {
                NotificationCenter::send('monitor_alert', __('Monitoring: :key', ['key' => self::CHECKS[$key]]), $r['message'], route('admin.monitoring'), 'monitor:'.$key, 60);
            } elseif ($before === 'fail' && $r['status'] === 'ok') {
                NotificationCenter::send('monitor_alert', __('Monitoring: :key – ponovo u redu', ['key' => self::CHECKS[$key]]), $r['message'], route('admin.monitoring'), 'monitor-ok:'.$key, 60);
            }
        }
        if ($key = array_key_exists('cdn', $results) ? 'cdn' : null) {
            app(CdnManager::class)->afterCheck($results[$key]);
        }
        MonitorCheck::where('checked_at', '<', now()->subDays(30))->delete();
        Cache::forget('exyu.monitor_summary');

        return $results;
    }

    /** @return array<string,MonitorCheck> latest stored result per check */
    public function latest(): array
    {
        $ids = MonitorCheck::selectRaw('MAX(id) id')->groupBy('check')->pluck('id');

        return MonitorCheck::whereIn('id', $ids)->get()->keyBy('check')->all();
    }

    /** Counters for the admin menu badge: failing checks (cached 5 min). */
    public function failingCount(): int
    {
        return (int) Cache::remember('exyu.monitor_summary', 300, fn () => collect($this->latest())->where('status', 'fail')->count());
    }

    private function r(string $status, string $message, ?float $value = null): array
    {
        return ['status' => $status, 'message' => $message, 'value' => $value];
    }

    // ---------------------------------------------------------------- checks

    private function checkStream(): array
    {
        $s = StreamSetting::current();
        if (! $s->isConfigured()) {
            return $this->r('unknown', __('Stream nije podešen.'));
        }
        if (! $s->last_checked_at) {
            return $this->r('unknown', __('Stream još nije proveren (provera ide uz uzorkovanje slušalaca svakog minuta).'));
        }
        $age = (int) $s->last_checked_at->diffInMinutes(now());
        if ($age > 15) {
            return $this->r('warning', __('Poslednja provera streama pre :age min – proverite cron.', ['age' => $age]), $age);
        }

        return match ($s->status) {
            'online' => $this->r('ok', __('Stream je aktivan (provereno pre :age min).', ['age' => $age]), $age),
            'offline' => $this->r('fail', __('Streaming server javlja da stream nije aktivan.'), $age),
            default => $this->r('fail', __('Greška pri čitanju streama: :s', ['s' => ($s->last_error ?: 'nepoznata')]), $age),
        };
    }

    private function checkCron(): array
    {
        $last = Cache::get('exyu:schedule_last_run');
        if (! $last) {
            return $this->r('fail', __('Cron nikad nije pokrenut. Dodajte: * * * * * php :value schedule:run', ['value' => base_path('artisan')]));
        }
        $min = (int) \Illuminate\Support\Carbon::parse($last)->diffInMinutes(now());

        return match (true) {
            $min <= 3 => $this->r('ok', __('Poslednje pokretanje pre :min min.', ['min' => $min]), $min),
            $min <= 15 => $this->r('warning', __('Cron kasni: poslednje pokretanje pre :min min.', ['min' => $min]), $min),
            default => $this->r('fail', __('Cron ne radi: poslednje pokretanje pre :min min.', ['min' => $min]), $min),
        };
    }

    private function checkQueue(): array
    {
        $driver = config('queue.default');
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count() : 0;
        if ($driver === 'sync') {
            return $this->r($failed ? 'warning' : 'ok', __('Poslovi se izvršavaju odmah (sync).:failed', ['failed' => ($failed ? __(' Neuspelih poslova (24 h): :failed.', ['failed' => $failed]) : '')]), $failed);
        }
        if ($driver === 'database' && Schema::hasTable('jobs')) {
            $stuck = DB::table('jobs')->where('created_at', '<', now()->subMinutes(15)->getTimestamp())->count();
            if ($stuck) {
                return $this->r('fail', __('Poslova koji čekaju duže od 15 min: :stuck – queue worker ne radi (`php artisan queue:work --stop-when-empty` iz cron-a).', ['stuck' => $stuck]), $stuck);
            }
        }

        return $this->r($failed ? 'warning' : 'ok', __('Driver: :driver. :failed', ['driver' => $driver, 'failed' => ($failed ? __('Neuspelih poslova (24 h): :failed.', ['failed' => $failed]) : __('Nema zaglavljenih ni neuspelih poslova.'))]), $failed);
    }

    private function checkDisk(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        if (! $free || ! $total) {
            return $this->r('unknown', __('Hosting ne dozvoljava čitanje slobodnog prostora.'));
        }
        $pct = round($free / $total * 100, 1);
        $gb = number_format($free / 1073741824, 1, ',', '');

        return match (true) {
            $pct < 5 || $free < 500 * 1048576 => $this->r('fail', __('Skoro pun disk: slobodno :gb GB (:pct%).', ['gb' => $gb, 'pct' => $pct]), $pct),
            $pct < 10 || $free < 2 * 1073741824 => $this->r('warning', __('Malo prostora: slobodno :gb GB (:pct%).', ['gb' => $gb, 'pct' => $pct]), $pct),
            default => $this->r('ok', __('Slobodno :gb GB (:pct%).', ['gb' => $gb, 'pct' => $pct]), $pct),
        };
    }

    private function checkBackup(): array
    {
        $last = Backup::where('status', 'completed')->latest('id')->first();
        $freq = setting('backup.schedule', 'daily');
        if (! $last) {
            return $this->r('warning', __('Još nema uspešnog backup-a.'));
        }
        $days = round($last->created_at->diffInHours(now()) / 24, 1);
        $limit = $freq === 'weekly' ? 8 : 2;
        $failed = Backup::where('status', 'failed')->where('created_at', '>', $last->created_at)->exists();

        return match (true) {
            $days > $limit * 2 => $this->r('fail', __('Poslednji uspešan backup je star :days dana.', ['days' => $days]), $days),
            $days > $limit || $failed => $this->r('warning', __('Poslednji uspešan backup je star :days dana:failed', ['days' => $days, 'failed' => ($failed ? __(', a posle njega je bilo neuspelih.') : '.')]), $days),
            default => $this->r('ok', __('Poslednji backup: :last:last2.', ['last' => $last->created_at->format('d.m.Y H:i'), 'last2' => ($last->offsite_status === 'uploaded' ? __(' (i van servera)') : '')]), $days),
        };
    }

    private function checkDatabase(): array
    {
        $t = microtime(true);
        DB::select('SELECT 1');
        $ms = round((microtime(true) - $t) * 1000, 1);

        return $ms > 500 ? $this->r('warning', __('Baza odgovara sporo (:ms ms).', ['ms' => $ms]), $ms) : $this->r('ok', __('Baza odgovara (:ms ms).', ['ms' => $ms]), $ms);
    }

    private function checkErrors(): array
    {
        // laravel.log ("single") and laravel-YYYY-MM-DD.log ("daily"): today's and yesterday's files cover the last 24 h.
        $files = \App\Support\LogFiles::recent(3);
        if ($files === []) {
            return $this->r('ok', __('Nema zabeleženih grešaka.'), 0);
        }
        $chunk = implode("\n", array_map(fn ($f) => \App\Support\LogFiles::tailBytes($f, 2_000_000), $files));
        // Only entries of this environment (a log copied with a backup or written by tests is ignored).
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] '.preg_quote(app()->environment(), '/').'\.(ERROR|CRITICAL|ALERT|EMERGENCY):/m', $chunk, $m);
        $since = now()->subDay();
        $n = count(array_filter($m[1], fn ($d) => \Illuminate\Support\Carbon::parse($d)->gte($since)));

        return match (true) {
            $n >= 50 => $this->r('fail', __('Grešaka u poslednja 24 h: :n.', ['n' => $n]), $n),
            $n > 0 => $this->r('warning', __('Grešaka u poslednja 24 h: :n.', ['n' => $n]), $n),
            default => $this->r('ok', __('Nema grešaka u poslednja 24 h.'), 0),
        };
    }

    private function checkSsl(): array
    {
        $url = (string) config('app.url');
        if (! str_starts_with($url, 'https://')) {
            return $this->r(app()->environment('production') ? 'warning' : 'unknown', __('Sajt nije podešen na HTTPS (APP_URL).'));
        }
        $host = parse_url($url, PHP_URL_HOST);
        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $c = @stream_socket_client("ssl://$host:443", $no, $err, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (! $c) {
            return $this->r('warning', __('SSL veza nije uspostavljena (:err).', ['err' => $err]));
        }
        $cert = openssl_x509_parse(stream_context_get_params($c)['options']['ssl']['peer_certificate'] ?? '');
        fclose($c);
        if (! $cert) {
            return $this->r('warning', __('Sertifikat nije pročitan.'));
        }
        $days = (int) floor(($cert['validTo_time_t'] - time()) / 86400);

        return match (true) {
            $days < 3 => $this->r('fail', __('SSL sertifikat ističe za :days dana!', ['days' => $days]), $days),
            $days < 14 => $this->r('warning', __('SSL sertifikat ističe za :days dana.', ['days' => $days]), $days),
            default => $this->r('ok', __('SSL sertifikat važi još :days dana.', ['days' => $days]), $days),
        };
    }

    private function checkMail(): array
    {
        $m = config('mail.default');
        if (in_array($m, ['log', 'array'], true)) {
            return $this->r('warning', __('Email se ne šalje (mailer: :m) – potvrde naloga, reset lozinke i newsletter ne rade. Podesite SMTP.', ['m' => $m]));
        }

        return $this->r('ok', __('Mailer: :m:value.', ['m' => $m, 'value' => (Cache::get('exyu:last_mail_error') ? __(' (poslednja greška: :value)', ['value' => Cache::get('exyu:last_mail_error')]) : '')]));
    }

    private function checkMigrations(): array
    {
        $pending = app(Updater::class)->pendingMigrations();

        return $pending ? $this->r('fail', __('Neizvršenih migracija: :pending – Sistem › Izvrši migracije.', ['pending' => count($pending)]), count($pending)) : $this->r('ok', __('Baza je ažurna.'), 0);
    }

    private function checkCdn(): array
    {
        $cdn = app(CdnManager::class);
        if (! $cdn->enabled()) {
            return $this->r('unknown', __('CDN nije uključen.'));
        }
        [$ok, $msg] = $cdn->verify();

        return $this->r($ok ? 'ok' : 'fail', $msg);
    }
}

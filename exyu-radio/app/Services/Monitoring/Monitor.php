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
                $out[$key] = $this->r('fail', 'Provera nije uspela: '.mb_substr($e->getMessage(), 0, 200));
            }
        }

        return $out;
    }

    /** Measures, stores and alerts. Returns the results. */
    public function run(): array
    {
        $prev = $this->latest();
        $results = $this->measure();
        $now = now();
        foreach ($results as $key => $r) {
            MonitorCheck::create(['check' => $key, 'status' => $r['status'], 'message' => mb_substr($r['message'], 0, 300), 'value' => $r['value'], 'checked_at' => $now]);
            $before = $prev[$key]->status ?? null;
            if ($r['status'] === 'fail' && $before !== 'fail') {
                NotificationCenter::send('monitor_alert', 'Monitoring: '.self::CHECKS[$key], $r['message'], route('admin.monitoring'), 'monitor:'.$key, 60);
            } elseif ($before === 'fail' && $r['status'] === 'ok') {
                NotificationCenter::send('monitor_alert', 'Monitoring: '.self::CHECKS[$key].' – ponovo u redu', $r['message'], route('admin.monitoring'), 'monitor-ok:'.$key, 60);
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
            return $this->r('unknown', 'Stream nije podešen.');
        }
        if (! $s->last_checked_at) {
            return $this->r('unknown', 'Stream još nije proveren (provera ide uz uzorkovanje slušalaca svakog minuta).');
        }
        $age = (int) $s->last_checked_at->diffInMinutes(now());
        if ($age > 15) {
            return $this->r('warning', "Poslednja provera streama pre $age min – proverite cron.", $age);
        }

        return match ($s->status) {
            'online' => $this->r('ok', 'Stream je aktivan (provereno pre '.$age.' min).', $age),
            'offline' => $this->r('fail', 'Streaming server javlja da stream nije aktivan.', $age),
            default => $this->r('fail', 'Greška pri čitanju streama: '.($s->last_error ?: 'nepoznata'), $age),
        };
    }

    private function checkCron(): array
    {
        $last = Cache::get('exyu:schedule_last_run');
        if (! $last) {
            return $this->r('fail', 'Cron nikad nije pokrenut. Dodajte: * * * * * php '.base_path('artisan').' schedule:run');
        }
        $min = (int) \Illuminate\Support\Carbon::parse($last)->diffInMinutes(now());

        return match (true) {
            $min <= 3 => $this->r('ok', "Poslednje pokretanje pre $min min.", $min),
            $min <= 15 => $this->r('warning', "Cron kasni: poslednje pokretanje pre $min min.", $min),
            default => $this->r('fail', "Cron ne radi: poslednje pokretanje pre $min min.", $min),
        };
    }

    private function checkQueue(): array
    {
        $driver = config('queue.default');
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count() : 0;
        if ($driver === 'sync') {
            return $this->r($failed ? 'warning' : 'ok', 'Poslovi se izvršavaju odmah (sync).'.($failed ? " Neuspelih poslova (24 h): $failed." : ''), $failed);
        }
        if ($driver === 'database' && Schema::hasTable('jobs')) {
            $stuck = DB::table('jobs')->where('created_at', '<', now()->subMinutes(15)->getTimestamp())->count();
            if ($stuck) {
                return $this->r('fail', "Poslova koji čekaju duže od 15 min: $stuck – queue worker ne radi (`php artisan queue:work --stop-when-empty` iz cron-a).", $stuck);
            }
        }

        return $this->r($failed ? 'warning' : 'ok', 'Driver: '.$driver.'. '.($failed ? "Neuspelih poslova (24 h): $failed." : 'Nema zaglavljenih ni neuspelih poslova.'), $failed);
    }

    private function checkDisk(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        if (! $free || ! $total) {
            return $this->r('unknown', 'Hosting ne dozvoljava čitanje slobodnog prostora.');
        }
        $pct = round($free / $total * 100, 1);
        $gb = number_format($free / 1073741824, 1, ',', '');

        return match (true) {
            $pct < 5 || $free < 500 * 1048576 => $this->r('fail', "Skoro pun disk: slobodno $gb GB ($pct%).", $pct),
            $pct < 10 || $free < 2 * 1073741824 => $this->r('warning', "Malo prostora: slobodno $gb GB ($pct%).", $pct),
            default => $this->r('ok', "Slobodno $gb GB ($pct%).", $pct),
        };
    }

    private function checkBackup(): array
    {
        $last = Backup::where('status', 'completed')->latest('id')->first();
        $freq = setting('backup.schedule', 'daily');
        if (! $last) {
            return $this->r('warning', 'Još nema uspešnog backup-a.');
        }
        $days = round($last->created_at->diffInHours(now()) / 24, 1);
        $limit = $freq === 'weekly' ? 8 : 2;
        $failed = Backup::where('status', 'failed')->where('created_at', '>', $last->created_at)->exists();

        return match (true) {
            $days > $limit * 2 => $this->r('fail', "Poslednji uspešan backup je star $days dana.", $days),
            $days > $limit || $failed => $this->r('warning', "Poslednji uspešan backup je star $days dana".($failed ? ', a posle njega je bilo neuspelih.' : '.'), $days),
            default => $this->r('ok', 'Poslednji backup: '.$last->created_at->format('d.m.Y H:i').($last->offsite_status === 'uploaded' ? ' (i van servera)' : '').'.', $days),
        };
    }

    private function checkDatabase(): array
    {
        $t = microtime(true);
        DB::select('SELECT 1');
        $ms = round((microtime(true) - $t) * 1000, 1);

        return $ms > 500 ? $this->r('warning', "Baza odgovara sporo ($ms ms).", $ms) : $this->r('ok', "Baza odgovara ($ms ms).", $ms);
    }

    private function checkErrors(): array
    {
        $file = storage_path('logs/laravel.log');
        if (! is_file($file)) {
            return $this->r('ok', 'Nema zabeleženih grešaka.', 0);
        }
        $size = filesize($file);
        $fh = fopen($file, 'r');
        fseek($fh, max(0, $size - 2_000_000));
        $chunk = (string) stream_get_contents($fh);
        fclose($fh);
        // Only entries of this environment (a log copied with a backup or written by tests is ignored).
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] '.preg_quote(app()->environment(), '/').'\.(ERROR|CRITICAL|ALERT|EMERGENCY):/m', $chunk, $m);
        $since = now()->subDay();
        $n = count(array_filter($m[1], fn ($d) => \Illuminate\Support\Carbon::parse($d)->gte($since)));

        return match (true) {
            $n >= 50 => $this->r('fail', "Grešaka u poslednja 24 h: $n.", $n),
            $n > 0 => $this->r('warning', "Grešaka u poslednja 24 h: $n.", $n),
            default => $this->r('ok', 'Nema grešaka u poslednja 24 h.', 0),
        };
    }

    private function checkSsl(): array
    {
        $url = (string) config('app.url');
        if (! str_starts_with($url, 'https://')) {
            return $this->r(app()->environment('production') ? 'warning' : 'unknown', 'Sajt nije podešen na HTTPS (APP_URL).');
        }
        $host = parse_url($url, PHP_URL_HOST);
        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $c = @stream_socket_client("ssl://$host:443", $no, $err, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (! $c) {
            return $this->r('warning', "SSL veza nije uspostavljena ($err).");
        }
        $cert = openssl_x509_parse(stream_context_get_params($c)['options']['ssl']['peer_certificate'] ?? '');
        fclose($c);
        if (! $cert) {
            return $this->r('warning', 'Sertifikat nije pročitan.');
        }
        $days = (int) floor(($cert['validTo_time_t'] - time()) / 86400);

        return match (true) {
            $days < 3 => $this->r('fail', "SSL sertifikat ističe za $days dana!", $days),
            $days < 14 => $this->r('warning', "SSL sertifikat ističe za $days dana.", $days),
            default => $this->r('ok', "SSL sertifikat važi još $days dana.", $days),
        };
    }

    private function checkMail(): array
    {
        $m = config('mail.default');
        if (in_array($m, ['log', 'array'], true)) {
            return $this->r('warning', 'Email se ne šalje (mailer: '.$m.') – potvrde naloga, reset lozinke i newsletter ne rade. Podesite SMTP.');
        }

        return $this->r('ok', 'Mailer: '.$m.(Cache::get('exyu:last_mail_error') ? ' (poslednja greška: '.Cache::get('exyu:last_mail_error').')' : '').'.');
    }

    private function checkMigrations(): array
    {
        $pending = app(Updater::class)->pendingMigrations();

        return $pending ? $this->r('fail', 'Neizvršenih migracija: '.count($pending).' – Sistem › Izvrši migracije.', count($pending)) : $this->r('ok', 'Baza je ažurna.', 0);
    }

    private function checkCdn(): array
    {
        $cdn = app(CdnManager::class);
        if (! $cdn->enabled()) {
            return $this->r('unknown', 'CDN nije uključen.');
        }
        [$ok, $msg] = $cdn->verify();

        return $this->r($ok ? 'ok' : 'fail', $msg);
    }
}

<?php

namespace App\Services;

use App\Models\Backup;
use App\Support\Audit;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Portable backups: a ZIP with
 *   manifest.json, database/<table>.json (rows), database.sql (MySQL/MariaDB only), uploads/… (media files).
 * Restore works on any supported database driver because data is stored as JSON rows.
 */
class BackupService
{
    public const EXCLUDED_TABLES = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'backups', 'migrations'];

    public function dir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
            file_put_contents($dir.'/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    public function tables(): array
    {
        $prefix = DB::getTablePrefix();
        // Without a schema MySQL/MariaDB list the tables of EVERY database the user can access
        // (common on cPanel, where one database user often has several databases).
        $schema = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) ? DB::connection()->getDatabaseName() : null;

        return collect(Schema::getTables($schema))
            ->pluck('name')
            ->map(fn ($t) => $prefix && str_starts_with($t, $prefix) ? substr($t, strlen($prefix)) : $t)
            ->reject(fn ($t) => in_array($t, self::EXCLUDED_TABLES, true) || str_starts_with($t, 'sqlite_'))
            ->values()->all();
    }

    public function create(string $type = 'full', ?int $userId = null, ?string $notes = null): Backup
    {
        try {
            return $this->createArchive($type, $userId, $notes);
        } catch (\Throwable $e) {
            \App\Services\NotificationCenter::send('backup_failed', sr_text('Backup nije uspeo'), mb_substr($e->getMessage(), 0, 300), route('admin.backups.index'));

            throw $e;
        }
    }

    private function createArchive(string $type, ?int $userId, ?string $notes): Backup
    {
        @set_time_limit(600);
        $filename = 'exyu-backup-'.now()->format('Y-m-d_His').'-'.Str::lower(Str::random(6)).'.zip';
        $path = $this->dir().'/'.$filename;
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Ne mogu da kreiram ZIP arhivu.');
        }

        $tables = $this->tables();
        $counts = [];
        foreach ($tables as $table) {
            $rows = [];
            $query = DB::table($table);
            $cols = Schema::getColumnListing($table);
            $query = in_array('id', $cols, true) ? $query->orderBy('id') : $query;
            foreach ($query->cursor() as $row) {
                $rows[] = (array) $row;
            }
            $counts[$table] = count($rows);
            $zip->addFromString("database/$table.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $zip->addFromString('database.sql', $this->mysqlDump($tables));
        }

        if ($type === 'full') {
            $uploads = public_path('uploads');
            if (is_dir($uploads)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($uploads, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    if ($file->isFile()) {
                        $rel = 'uploads/'.str_replace('\\', '/', substr($file->getPathname(), strlen($uploads) + 1));
                        $zip->addFile($file->getPathname(), $rel);
                    }
                }
            }
        }

        $zip->addFromString('manifest.json', json_encode([
            'app' => 'exyu-radio',
            'version' => config('exyu.version'),
            'created_at' => now()->toIso8601String(),
            'driver' => DB::getDriverName(),
            'type' => $type,
            'tables' => $counts,
            // 2.5.0: fingerprint (not the key itself) of APP_KEY – encrypted data (2FA, saved passwords) needs the same key after restore.
            'key_fingerprint' => self::keyFingerprint(),
        ], JSON_PRETTY_PRINT));
        $zip->close();

        $backup = Backup::create([
            'filename' => $filename, 'size' => filesize($path), 'type' => $type,
            'status' => 'completed', 'created_by' => $userId, 'notes' => $notes,
        ]);

        if (setting('backup.offsite_driver', 'none') !== 'none') {
            $this->sendOffsite($backup);
        }
        $this->applyRetention();

        return $backup;
    }

    public function path(Backup $backup): string
    {
        return $this->dir().'/'.basename($backup->filename);
    }

    public function applyRetention(): void
    {
        $keep = max(1, (int) setting('backup.keep', 10));
        $old = Backup::orderByDesc('id')->skip($keep)->take(1000)->get();
        foreach ($old as $b) {
            @unlink($this->path($b));
            $b->delete();
        }
    }

    public function offsiteDisk(): ?\Illuminate\Contracts\Filesystem\Filesystem
    {
        if (is_staging()) {
            return null; // never write test backups next to production backups
        }
        $driver = setting('backup.offsite_driver', 'none');
        if (! in_array($driver, ['ftp', 'sftp'], true)) {
            return null;
        }
        $password = secret_setting('backup.offsite_password');

        return Storage::build(array_filter([
            'driver' => $driver,
            'host' => setting('backup.offsite_host'),
            'port' => (int) setting('backup.offsite_port', $driver === 'sftp' ? 22 : 21),
            'username' => setting('backup.offsite_username'),
            'password' => $password,
            'root' => setting('backup.offsite_root', '/'),
            'ssl' => $driver === 'ftp' ? (bool) setting('backup.offsite_ssl', true) : null,
            'passive' => $driver === 'ftp' ? true : null,
            'timeout' => 30,
        ], fn ($v) => $v !== null));
    }

    public function sendOffsite(Backup $backup): bool
    {
        try {
            $disk = $this->offsiteDisk();
            if (! $disk) {
                return false;
            }
            $stream = fopen($this->path($backup), 'r');
            $disk->writeStream($backup->filename, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            $backup->update(['offsite_status' => 'uploaded', 'offsite_error' => null]);

            return true;
        } catch (\Throwable $e) {
            $backup->update(['offsite_status' => 'failed', 'offsite_error' => mb_substr($e->getMessage(), 0, 250)]);
            \App\Services\NotificationCenter::send('backup_failed', sr_text('Slanje backup-a van hostinga nije uspelo'), $backup->filename.': '.mb_substr($e->getMessage(), 0, 250), route('admin.backups.index'));

            return false;
        }
    }

    public static function keyFingerprint(): string
    {
        return substr(hash_hmac('sha256', 'exyu-backup-key-fingerprint', (string) config('app.key')), 0, 16);
    }

    /** true = same APP_KEY, false = a different key, null = older backup without a fingerprint. */
    public function keyMatches(array $manifest): ?bool
    {
        return isset($manifest['key_fingerprint']) ? hash_equals((string) $manifest['key_fingerprint'], self::keyFingerprint()) : null;
    }

    /** Validates a backup archive and returns its manifest. */
    public function inspect(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Fajl nije ispravna ZIP arhiva.');
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $zip->close();
        if (! is_array($manifest) || ($manifest['app'] ?? null) !== 'exyu-radio') {
            throw new \RuntimeException('Arhiva nije ExYu Radio backup.');
        }

        return $manifest;
    }

    public function restore(string $zipPath, bool $restoreFiles = true): array
    {
        @set_time_limit(900);
        $manifest = $this->inspect($zipPath);
        $zip = new ZipArchive;
        $zip->open($zipPath);
        $current = $this->tables();
        $restored = [];

        Audit::withoutAudit(function () use ($zip, $manifest, $current, &$restored) {
            Schema::disableForeignKeyConstraints();
            try {
                foreach (array_keys($manifest['tables'] ?? []) as $table) {
                    if (! in_array($table, $current, true)) {
                        continue;
                    }
                    $json = $zip->getFromName("database/$table.json");
                    if ($json === false) {
                        continue;
                    }
                    $rows = json_decode($json, true) ?? [];
                    $cols = array_flip(Schema::getColumnListing($table));
                    DB::table($table)->delete();
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert(array_map(fn ($r) => array_intersect_key($r, $cols), $chunk));
                    }
                    $restored[$table] = count($rows);
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        });

        // 2.5.0: a backup from an installation with another APP_KEY – 2FA secrets cannot be decrypted with this key,
        // so they are reset (users log in with their password and set up 2FA again) instead of breaking the login.
        if ($this->keyMatches($manifest) === false && Schema::hasColumn('users', 'two_factor_secret')) {
            DB::table('users')->update(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null]);
        }

        if ($restoreFiles) {
            $target = public_path('uploads');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (! str_starts_with($name, 'uploads/') || str_ends_with($name, '/') || str_contains($name, '..')) {
                    continue;
                }
                $ext = Str::lower(pathinfo($name, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'], true)) {
                    continue; // never restore executable files
                }
                $dest = $target.'/'.substr($name, 8);
                @mkdir(dirname($dest), 0755, true);
                file_put_contents($dest, $zip->getFromIndex($i));
            }
        }
        $zip->close();
        app(\App\Support\Settings::class)->flush();
        \Illuminate\Support\Facades\Cache::flush();

        return $restored;
    }

    private function mysqlDump(array $tables): string
    {
        $pdo = DB::connection()->getPdo();
        $out = "-- ExYu Radio SQL dump\n-- ".now()->toDateTimeString()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        $prefix = DB::getTablePrefix();
        foreach ($tables as $t) {
            $full = $prefix.$t;
            $create = DB::selectOne("SHOW CREATE TABLE `$full`");
            $create = (array) $create;
            $out .= "DROP TABLE IF EXISTS `$full`;\n".($create['Create Table'] ?? array_values($create)[1]).";\n\n";
            foreach (DB::table($t)->cursor() as $row) {
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $row);
                $out .= "INSERT INTO `$full` (`".implode('`,`', array_keys((array) $row)).'`) VALUES ('.implode(',', $vals).");\n";
            }
            $out .= "\n";
        }

        return $out."SET FOREIGN_KEY_CHECKS=1;\n";
    }
}

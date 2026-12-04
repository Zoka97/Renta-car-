<?php

namespace App\Services;

use App\Support\SecurityLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * CMS update system.
 *  1. "Update package" ZIP (built by build/release.sh) is uploaded in Admin → System → Updates.
 *  2. A database backup is created automatically.
 *  3. Files are extracted over the application (never touching .env, storage/ or public/uploads/).
 *  4. Pending migrations are executed and caches are cleared.
 */
class Updater
{
    public const PROTECTED = ['.env', 'storage/', 'public/uploads/', 'public/.htaccess.custom', 'bootstrap/cache/'];

    public function currentVersion(): string
    {
        return (string) config('exyu.version');
    }

    public function pendingMigrations(): array
    {
        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            return ['(migraciona tabela ne postoji)'];
        }
        $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
        $ran = $migrator->getRepository()->getRan();

        return array_values(array_diff(array_keys($files), $ran));
    }

    public function migrate(): string
    {
        Artisan::call('migrate', ['--force' => true]);
        $out = Artisan::output();
        try {
            Artisan::call('exyu:themes-publish'); // refresh public/themes with the theme files shipped in this version
            $out .= Artisan::output();
        } catch (\Throwable) {
        }
        $this->clearCaches();

        return $out;
    }

    public function clearCaches(): void
    {
        // The cron heartbeat lives in the cache; keep it, otherwise monitoring would report "cron never ran".
        $heartbeat = rescue(fn () => cache('exyu:schedule_last_run'), null, false);
        foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable) {
            }
        }
        if ($heartbeat) {
            rescue(fn () => cache()->forever('exyu:schedule_last_run', $heartbeat), null, false);
        }
        // Package discovery cache: Laravel rebuilds it on the next request (a new version can add or rename providers).
        foreach (['packages.php', 'services.php'] as $f) {
            @unlink(base_path('bootstrap/cache/'.$f));
        }
        app(\App\Support\Settings::class)->flush();
    }

    public function inspectPackage(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Neispravna ZIP arhiva.');
        }
        $manifest = json_decode((string) $zip->getFromName('exyu-update.json'), true);
        $licensing = $zip->getFromName('files/config/licensing.php');
        $zip->close();
        if (! is_array($manifest) || ($manifest['app'] ?? null) !== 'exyu-radio' || empty($manifest['version'])) {
            throw new \RuntimeException('Arhiva nije ExYu Radio paket za ažuriranje (nedostaje exyu-update.json).');
        }
        if (version_compare($manifest['version'], $this->currentVersion(), '<=')) {
            throw new \RuntimeException('Paket ('.$manifest['version'].') nije noviji od instalirane verzije ('.$this->currentVersion().').');
        }
        if (! empty($manifest['min_version']) && version_compare($this->currentVersion(), $manifest['min_version'], '<')) {
            throw new \RuntimeException('Za ovaj paket potrebna je verzija najmanje '.$manifest['min_version'].'.');
        }
        // A package must keep the licence server this installation trusts (it would otherwise replace config/licensing.php).
        $current = trim((string) config('licensing.public_key'));
        if ($current !== '' && $licensing !== false) {
            preg_match("/'public_key'\\s*=>\\s*'([^']*)'/", $licensing, $m);
            if (($m[1] ?? '') !== $current) {
                throw new \RuntimeException('Paket je napravljen za drugi licencni server (ili bez njega). Zatražite paket za ažuriranje od izdavača vaše licence.');
            }
        }

        return $manifest;
    }

    public function apply(string $zipPath, ?int $userId = null): array
    {
        @set_time_limit(900);
        $manifest = $this->inspectPackage($zipPath);
        $backup = app(BackupService::class)->create('database', $userId, 'Automatski pre ažuriranja na '.$manifest['version']);

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $written = 0;
        $root = base_path();
        $shipped = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', $zip->getNameIndex($i));
            if (! str_starts_with($name, 'files/') || str_ends_with($name, '/')) {
                continue;
            }
            $rel = substr($name, 6);
            if ($rel === '' || str_contains($rel, '..') || str_starts_with($rel, '/')) {
                continue;
            }
            foreach (self::PROTECTED as $p) {
                if ($rel === rtrim($p, '/') || str_starts_with($rel, $p)) {
                    continue 2;
                }
            }
            $dest = $root.'/'.$rel;
            @mkdir(dirname($dest), 0755, true);
            file_put_contents($dest, $zip->getFromIndex($i));
            $shipped[$rel] = true;
            $written++;
        }
        $zip->close();
        $pruned = $this->pruneVendor($shipped, $root);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        $out = $this->migrate();
        SecurityLogger::log('system_updated', 'notice', $userId, meta: ['to' => $manifest['version'], 'files' => $written, 'pruned' => $pruned]);

        return ['version' => $manifest['version'], 'files' => $written, 'pruned' => $pruned, 'backup' => $backup->filename, 'migrate' => $out];
    }

    /**
     * Removes files from vendor/ that the new package no longer ships (e.g. after a major
     * dependency upgrade such as Livewire 3 → 4), so stale classes cannot be autoloaded.
     * Runs only when the package carries a complete vendor/ (vendor/autoload.php and
     * vendor/composer/installed.json); otherwise vendor/ is left untouched.
     *
     * @param  array<string, true>  $shipped  relative paths written from the package
     */
    public function pruneVendor(array $shipped, ?string $root = null): int
    {
        if (! isset($shipped['vendor/autoload.php'], $shipped['vendor/composer/installed.json'])) {
            return 0;
        }
        $vendor = rtrim($root ?? base_path(), '/').'/vendor';
        if (! is_dir($vendor)) {
            return 0;
        }
        $removed = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($vendor, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $rel = 'vendor/'.str_replace('\\', '/', substr($f->getPathname(), strlen($vendor) + 1));
            if ($f->isDir() && ! $f->isLink()) {
                @rmdir($f->getPathname()); // only succeeds when the directory is empty
            } elseif (! isset($shipped[$rel])) {
                @unlink($f->getPathname()) && $removed++;
            }
        }

        return $removed;
    }

    public function environment(): array
    {
        return [
            'ExYu Radio' => $this->currentVersion(),
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'Baza' => DB::getDriverName().' '.(rescue(fn () => DB::scalar('select version()'), '', false) ?: (DB::getDriverName() === 'sqlite' ? \SQLite3::version()['versionString'] : '')),
            'Server' => $_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name(),
            'Memory limit' => ini_get('memory_limit'),
            'Upload max' => ini_get('upload_max_filesize'),
            'Post max' => ini_get('post_max_size'),
            'Max execution' => ini_get('max_execution_time').'s',
            'Timezone' => config('app.timezone'),
            'Cache' => config('cache.default'),
            'Queue' => config('queue.default'),
            'Mail' => config('mail.default'),
        ];
    }
}

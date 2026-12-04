<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\SystemCheck;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

/**
 * Web installer. Reachable only while storage/app/installed.json does not exist;
 * EnsureInstalled returns 404 for /install/* afterwards.
 */
class InstallController extends Controller
{
    public function welcome()
    {
        return view('install.welcome', ['step' => 1]);
    }

    public function requirements(SystemCheck $check)
    {
        return view('install.requirements', ['step' => 2, 'checks' => $check->all(), 'passes' => $check->passes()]);
    }

    public function database(SystemCheck $check)
    {
        if (! $check->passes()) {
            return redirect()->route('install.requirements');
        }
        $c = config('database.connections.'.config('database.default'));

        return view('install.database', ['step' => 3, 'db' => [
            'host' => $c['host'] ?? 'localhost', 'port' => $c['port'] ?? 3306, 'database' => $c['database'] ?? '',
            'username' => $c['username'] ?? '', 'prefix' => $c['prefix'] ?? '',
        ], 'url' => rtrim(request()->getSchemeAndHttpHost().request()->getBasePath(), '/')]);
    }

    public function saveDatabase(Request $request)
    {
        $data = $request->validate([
            'host' => 'required|string|max:190', 'port' => 'required|integer|min:1|max:65535',
            'database' => 'required|string|max:64|regex:/^[A-Za-z0-9_\-]+$/', 'username' => 'required|string|max:80',
            'password' => 'nullable|string|max:190', 'prefix' => 'nullable|string|max:20|regex:/^[A-Za-z0-9_]*$/',
            'url' => 'required|url|max:190',
        ]);
        $password = $data['password'] ?? '';
        if ($password === '' && $request->boolean('keep_password')) {
            $password = (string) config('database.connections.mysql.password');
        }

        try {
            $pdo = new \PDO("mysql:host={$data['host']};port={$data['port']};dbname={$data['database']};charset=utf8mb4", $data['username'], $password, [\PDO::ATTR_TIMEOUT => 8, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $version = $pdo->query('select version()')->fetchColumn();
        } catch (\Throwable $e) {
            return back()->withInput($request->except('password'))->with('error', 'Povezivanje sa bazom nije uspelo: '.$e->getMessage());
        }

        $isMaria = stripos((string) $version, 'mariadb') !== false;
        $env = [
            'APP_NAME' => 'EXYU RADIO', 'APP_URL' => rtrim($data['url'], '/'),
            'DB_CONNECTION' => $isMaria ? 'mariadb' : 'mysql', 'DB_HOST' => $data['host'], 'DB_PORT' => (string) $data['port'],
            'DB_DATABASE' => $data['database'], 'DB_USERNAME' => $data['username'], 'DB_PASSWORD' => $password, 'DB_PREFIX' => $data['prefix'] ?? '',
        ];
        if (! $this->writeEnv($env)) {
            return back()->withInput($request->except('password'))->with('error', 'Fajl .env nije upisiv. Podesite dozvole (npr. 640/660) i pokušajte ponovo.');
        }

        // Apply at runtime – config was loaded before .env changed.
        $conn = $env['DB_CONNECTION'];
        config(["database.connections.$conn" => array_merge(config("database.connections.$conn"), [
            'host' => $data['host'], 'port' => $data['port'], 'database' => $data['database'],
            'username' => $data['username'], 'password' => $password, 'prefix' => $data['prefix'] ?? '',
        ]), 'database.default' => $conn]);
        DB::purge($conn);

        try {
            @set_time_limit(600);
            // Installer is only reachable before installation completes, so a leftover
            // half-migrated schema from a failed earlier attempt is wiped and rebuilt.
            Artisan::call('migrate:fresh', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput($request->except('password'))->with('error', 'Kreiranje tabela nije uspelo: '.$e->getMessage());
        }
        session(['install.db' => true]);

        return redirect()->route('install.admin')->with('success', 'Baza je povezana ('.$version.') i tabele su kreirane.');
    }

    public function admin()
    {
        if (! $this->databaseReady()) {
            return redirect()->route('install.database');
        }

        return view('install.admin', ['step' => 4]);
    }

    public function saveAdmin(Request $request)
    {
        if (! $this->databaseReady()) {
            return redirect()->route('install.database');
        }
        $data = $request->validate([
            'site_name' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
            'mail_from' => 'nullable|email|max:190',
        ]);

        $role = Role::where('name', 'super_admin')->firstOrFail();
        $user = User::updateOrCreate(['email' => mb_strtolower($data['email'])], ['name' => $data['name'], 'password' => $data['password'], 'is_active' => true]);
        $user->forceFill(['password_changed_at' => now(), 'email_verified_at' => now()])->save();
        $user->roles()->sync([$role->id]);
        // The first administrator is the system owner (licences, ownership; protected from other admins).
        User::where('is_owner', true)->where('id', '!=', $user->id)->update(['is_owner' => false]);
        $user->forceFill(['is_owner' => true])->save();

        $settings = app(Settings::class);
        $settings->set('site.name', $data['site_name'], 'general');
        if (! empty($data['mail_from'])) {
            $settings->set('mail.from_address', $data['mail_from'], 'mail');
        }

        // Installed over HTTPS → session cookie only over HTTPS (audit 2.5.0, BUG-17). Set last, so the installer session keeps working.
        $this->writeEnv(['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'warning'] + (request()->isSecure() ? ['SESSION_SECURE_COOKIE' => 'true'] : []));
        Installer::markInstalled(['admin' => $user->id]);
        session()->forget('install.db');
        foreach (['config:clear', 'route:clear', 'view:clear'] as $cmd) {
            rescue(fn () => Artisan::call($cmd), null, false);
        }

        // Rendered directly: /install/* is disabled from this moment on.
        return view('install.finish', ['step' => 5, 'email' => $user->email, 'cron' => '* * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1']);
    }

    public function finish()
    {
        return redirect()->route('install.welcome');
    }

    private function databaseReady(): bool
    {
        try {
            return Schema::hasTable('users') && Schema::hasTable('roles');
        } catch (\Throwable) {
            return false;
        }
    }

    private function writeEnv(array $values): bool
    {
        $path = base_path('.env');
        if (! file_exists($path) && file_exists(base_path('.env.example'))) {
            @copy(base_path('.env.example'), $path);
        }
        if (! is_writable($path)) {
            return false;
        }
        $env = file_get_contents($path);
        foreach ($values as $key => $value) {
            $value = (string) $value;
            if ($value !== '' && preg_match('/[\s#"\'\\\\$=]/', $value)) {
                $value = ! str_contains($value, "'") ? "'".$value."'" : '"'.addcslashes($value, '"\\').'"';
            }
            $line = $key.'='.$value;
            $env = preg_match("/^#?\s*{$key}=.*$/m", $env)
                ? preg_replace("/^#?\s*{$key}=.*$/m", str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $env, 1)
                : rtrim($env)."\n".$line."\n";
        }

        return file_put_contents($path, $env) !== false;
    }
}

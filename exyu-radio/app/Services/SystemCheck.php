<?php

namespace App\Services;

/** Hosting requirements check (used by the installer and System page). */
class SystemCheck
{
    public const MIN_PHP = '8.2.0';

    public const EXTENSIONS = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'bcmath|gmp', 'fileinfo', 'gd', 'zip', 'curl', 'intl', 'dom', 'filter', 'session'];

    public function php(): array
    {
        return ['label' => 'PHP '.self::MIN_PHP.'+ (trenutno '.PHP_VERSION.')', 'ok' => version_compare(PHP_VERSION, self::MIN_PHP, '>=')];
    }

    public function extensions(): array
    {
        $out = [];
        foreach (self::EXTENSIONS as $ext) {
            $alts = explode('|', $ext);
            $ok = collect($alts)->contains(fn ($e) => extension_loaded($e));
            $optional = $ext === 'bcmath|gmp' || $ext === 'intl';
            $out[] = ['label' => 'Ekstenzija: '.str_replace('|', ' ili ', $ext).($optional ? ' (preporučeno)' : ''), 'ok' => $ok, 'optional' => $optional];
        }
        $out[] = ['label' => 'Argon2id hashing lozinki', 'ok' => defined('PASSWORD_ARGON2ID'), 'optional' => true];
        $out[] = ['label' => 'WebP podrška (GD)', 'ok' => function_exists('imagewebp'), 'optional' => true];

        return $out;
    }

    public function directories(): array
    {
        $dirs = ['storage', 'storage/app', 'storage/framework', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/uploads'];
        $out = [];
        foreach ($dirs as $d) {
            $path = base_path($d);
            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }
            $out[] = ['label' => 'Upis u '.$d, 'ok' => is_dir($path) && is_writable($path)];
        }
        $env = base_path('.env');
        $out[] = ['label' => 'Upis .env fajla', 'ok' => file_exists($env) ? is_writable($env) : is_writable(base_path())];

        return $out;
    }

    public function ssl(): array
    {
        $secure = request()->isSecure();

        return ['label' => $secure ? 'HTTPS/SSL aktivan' : 'HTTPS/SSL nije detektovan (obavezno za produkciju)', 'ok' => $secure, 'optional' => true];
    }

    public function all(): array
    {
        return array_merge([$this->php()], $this->extensions(), $this->directories(), [$this->ssl()]);
    }

    public function passes(): bool
    {
        return collect($this->all())->every(fn ($c) => $c['ok'] || ($c['optional'] ?? false));
    }
}

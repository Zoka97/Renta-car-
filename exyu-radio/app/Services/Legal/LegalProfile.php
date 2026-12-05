<?php

namespace App\Services\Legal;

use App\Services\Community\GoogleLogin;

/**
 * 2.7.7: who runs the site and what the site actually does – the facts the legal pages are built from.
 * Nothing is invented: empty fields stay empty (the admin gets a list of what is missing).
 */
class LegalProfile
{
    public const TYPES = ['individual', 'entrepreneur', 'company'];

    public function type(): string
    {
        $t = (string) setting('legal.entity_type', 'individual');

        return in_array($t, self::TYPES, true) ? $t : 'individual';
    }

    public function is(string $type): bool
    {
        return $this->type() === $type;
    }

    private function s(string $key): string
    {
        return trim((string) setting($key, ''));
    }

    public function ownerName(): string
    {
        return $this->s('legal.owner_name');
    }

    public function businessName(): string
    {
        return $this->s('legal.business_name');
    }

    /** The data controller ("rukovalac") as it is written in the documents. */
    public function controllerName(): string
    {
        return match ($this->type()) {
            'company' => $this->businessName(),
            'entrepreneur' => $this->businessName() ?: $this->ownerName(),
            default => $this->ownerName(),
        };
    }

    public function address(): string
    {
        return $this->s('legal.address');
    }

    public function pib(): string
    {
        return $this->type() === 'individual' ? '' : $this->s('legal.pib');
    }

    public function mb(): string
    {
        return $this->type() === 'individual' ? '' : $this->s('legal.mb');
    }

    public function representative(): string
    {
        return $this->type() === 'company' ? $this->s('legal.representative') : '';
    }

    public function email(): string
    {
        return $this->s('legal.privacy_email') ?: trim((string) setting('contact.email', ''));
    }

    public function phone(): string
    {
        return trim((string) setting('contact.phone', ''));
    }

    public function dpo(): string
    {
        return $this->s('legal.dpo');
    }

    public function editor(): string
    {
        return $this->s('legal.editor') ?: ($this->type() === 'company' ? $this->representative() : $this->ownerName());
    }

    public function mediaRegister(): string
    {
        return $this->s('legal.media_register');
    }

    public function hosting(): string
    {
        return $this->s('legal.hosting');
    }

    public function siteName(): string
    {
        return (string) setting('site.name', 'EXYU RADIO');
    }

    public function siteUrl(): string
    {
        return rtrim(url('/'), '/');
    }

    /** Fields the documents need for the chosen type and that are still empty (setting key => label). */
    public function missing(): array
    {
        $need = ['legal.address' => 'Adresa', 'email' => 'Email za zaštitu podataka'];
        $need = match ($this->type()) {
            'company' => ['legal.business_name' => 'Poslovno ime', 'legal.representative' => 'Zakonski zastupnik', 'legal.pib' => 'PIB', 'legal.mb' => 'Matični broj'] + $need,
            'entrepreneur' => ['legal.owner_name' => 'Ime i prezime', 'legal.business_name' => 'Poslovno ime', 'legal.pib' => 'PIB', 'legal.mb' => 'Matični broj'] + $need,
            default => ['legal.owner_name' => 'Ime i prezime'] + $need,
        };
        $out = [];
        foreach ($need as $key => $label) {
            $v = $key === 'email' ? $this->email() : $this->s($key);
            if ($v === '') {
                $out[$key] = $label;
            }
        }

        return $out;
    }

    // ---- what the site actually uses (the documents mention only what is switched on) ----

    public function uses(string $what): bool
    {
        return match ($what) {
            'community' => module_enabled('community'),
            'google_login' => module_enabled('community') && GoogleLogin::enabled(),
            'comments' => module_enabled('community') && (bool) setting('community.comments_enabled', true),
            'newsletter' => module_enabled('newsletter'),
            'requests' => module_enabled('requests'),
            'messages' => module_enabled('live_feed'),
            'chart' => module_enabled('chart'),
            'ga4' => module_enabled('analytics') && filled(setting('analytics.ga4_id')),
            'adsense' => module_enabled('advertising') && filled(setting('ads.adsense_client')),
            'advertising' => module_enabled('advertising'),
            'ai' => module_enabled('ai'),
            'ai_moderation' => module_enabled('ai') && rescue(fn () => (bool) \App\Models\AiAgent::for(\App\Models\AiAgent::MODERATOR)->is_enabled, false, false),
            'pwa' => module_enabled('pwa'),
            'smtp' => filled(setting('mail.host')),
            'turnstile' => setting('security.captcha_provider', 'math') === 'turnstile',
            'hcaptcha' => setting('security.captcha_provider', 'math') === 'hcaptcha',
            'reports' => (bool) setting('legal.reports', true),
            default => false,
        };
    }

    public function retentionDays(): int
    {
        return max(7, (int) setting('privacy.retention_days', 180));
    }

    public function backupsKept(): int
    {
        return max(1, (int) setting('backup.keep', 10));
    }

    public function sessionMinutes(): int
    {
        return (int) config('session.lifetime', 120);
    }

    public function sessionCookie(): string
    {
        return (string) config('session.cookie');
    }
}

<?php

namespace App\Services;

use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * CAPTCHA with three layers:
 *  - honeypot field + minimum fill time (always on),
 *  - built-in arithmetic challenge (default provider "math"),
 *  - optional Cloudflare Turnstile or hCaptcha (configured in Settings → Security).
 */
class Captcha
{
    public function provider(): string
    {
        $p = setting('security.captcha_provider', 'math');
        if (in_array($p, ['turnstile', 'hcaptcha'], true) && (! setting('security.captcha_site_key') || ! secret_setting('security.captcha_secret'))) {
            return 'math';
        }

        return $p;
    }

    /** Generates a new math challenge for a form and stores the answer in the session. */
    public function challenge(string $form): array
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $op = random_int(0, 1) ? '+' : '×';
        $answer = $op === '+' ? $a + $b : $a * $b;
        session()->put("captcha.$form", ['answer' => $answer, 'time' => time()]);

        return ['question' => "$a $op $b = ?", 'form' => $form, 'issued' => time()];
    }

    public function verify(Request $request, string $form): bool
    {
        return $this->verifyInput($request->all(), $form);
    }

    /** @param array $input keys: website (honeypot), _ts, captcha_answer, captcha_token */
    public function verifyInput(array $input, string $form): bool
    {
        // Honeypot: real users never fill the hidden "website" field.
        if (filled($input['website'] ?? null)) {
            SecurityLogger::log('spam_blocked', 'warning', meta: ['form' => $form, 'reason' => 'honeypot']);

            return false;
        }
        $issued = (int) ($input['_ts'] ?? 0);
        if ($issued > 0 && time() - $issued < (int) setting('security.min_form_seconds', 3)) {
            SecurityLogger::log('spam_blocked', 'warning', meta: ['form' => $form, 'reason' => 'too_fast']);

            return false;
        }

        $ok = match ($this->provider()) {
            'turnstile' => $this->remote('https://challenges.cloudflare.com/turnstile/v0/siteverify', $input['captcha_token'] ?? $input['cf-turnstile-response'] ?? null),
            'hcaptcha' => $this->remote('https://api.hcaptcha.com/siteverify', $input['captcha_token'] ?? $input['h-captcha-response'] ?? null),
            'none' => true,
            default => $this->verifyMath($input, $form),
        };

        if (! $ok) {
            SecurityLogger::log('captcha_failed', 'notice', meta: ['form' => $form]);
        }

        return $ok;
    }

    private function verifyMath(array $input, string $form): bool
    {
        $data = session()->pull("captcha.$form");
        if (! $data) {
            return false;
        }

        return (string) $data['answer'] === trim((string) ($input['captcha_answer'] ?? ''));
    }

    private function remote(string $url, ?string $token): bool
    {
        if (! $token) {
            return false;
        }
        try {
            $res = Http::asForm()->timeout(8)->post($url, [
                'secret' => secret_setting('security.captcha_secret'),
                'response' => $token,
                'remoteip' => request()->ip(),
            ]);

            return (bool) $res->json('success');
        } catch (\Throwable) {
            return false;
        }
    }
}

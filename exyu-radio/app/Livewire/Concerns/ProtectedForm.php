<?php

namespace App\Livewire\Concerns;

use App\Services\Captcha;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Honeypot + timing + CAPTCHA + per-IP rate limiting for public Livewire forms. */
trait ProtectedForm
{
    public string $website = '';

    public string $captcha_answer = '';

    public string $captcha_token = '';

    public int $issued = 0;

    public string $captchaQuestion = '';

    public bool $sent = false;

    abstract protected function formKey(): string;

    public function mountProtectedForm(): void
    {
        $this->newChallenge();
    }

    protected function newChallenge(): void
    {
        $this->issued = time();
        $c = app(Captcha::class);
        $this->captchaQuestion = $c->provider() === 'math' ? $c->challenge($this->formKey())['question'] : '';
        $this->captcha_answer = '';
        $this->captcha_token = '';
    }

    protected function guard(): void
    {
        $ip = request()->ip();
        $perMinute = (int) setting('security.form_rate_per_minute', 3);
        $perHour = (int) setting('security.form_rate_per_hour', 20);
        $k1 = 'form:'.$this->formKey().':m:'.$ip;
        $k2 = 'form:h:'.$ip;
        if (RateLimiter::tooManyAttempts($k1, $perMinute) || RateLimiter::tooManyAttempts($k2, $perHour)) {
            throw ValidationException::withMessages(['captcha_answer' => __('Previše pokušaja. Sačekajte malo pa pokušajte ponovo.')]);
        }
        RateLimiter::hit($k1, 60);
        RateLimiter::hit($k2, 3600);

        $ok = app(Captcha::class)->verifyInput([
            'website' => $this->website,
            '_ts' => $this->issued,
            'captcha_answer' => $this->captcha_answer,
            'captcha_token' => $this->captcha_token,
        ], $this->formKey());

        if (! $ok) {
            $this->newChallenge();
            throw ValidationException::withMessages(['captcha_answer' => __('Provera nije uspela. Pokušajte ponovo.')]);
        }
    }
}

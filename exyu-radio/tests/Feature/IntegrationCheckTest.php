<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegrationCheckTest extends TestCase
{
    public function test_unconfigured_integrations_are_reported_without_failing(): void
    {
        Http::fake();
        $this->artisan('exyu:integrations')
            ->expectsOutputToContain('NIJE POD.')
            ->assertExitCode(0);
        Http::assertNothingSent();
    }

    public function test_turnstile_secret_is_validated_live_and_never_printed(): void
    {
        $secret = 'turnstile-secret-'.bin2hex(random_bytes(6));
        $this->setting('security.captcha_provider', 'turnstile', 'security');
        $this->setting('security.captcha_site_key', 'site-key', 'security');
        $this->setting('security.captcha_secret', Crypt::encryptString($secret), 'security');

        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
            ->push(['success' => false, 'error-codes' => ['invalid-input-response']])
            ->push(['success' => false, 'error-codes' => ['invalid-input-secret']])]);
        $this->artisan('exyu:integrations --only=captcha')
            ->expectsOutputToContain('prihvata tajni ključ')
            ->doesntExpectOutputToContain($secret)
            ->assertExitCode(0);
        Http::assertSent(fn (HttpRequest $r) => $r['secret'] === $secret && $r['response'] === 'exyu-integration-check');

        $this->artisan('exyu:integrations --only=captcha')->expectsOutputToContain('odbija tajni ključ')->assertExitCode(1);
    }

    public function test_unknown_check_name_is_rejected(): void
    {
        $this->artisan('exyu:integrations --only=foo')->assertExitCode(2);
    }

    public function test_ai_is_not_called_without_explicit_flag(): void
    {
        Http::fake();
        $res = app(\App\Services\IntegrationCheck::class)->run(['ai']);
        $this->assertContains($res['ai']['status'], ['not_configured', 'warning']);
        Http::assertNothingSent();
    }
}

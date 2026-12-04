<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    private function scheme(string $proxies): string
    {
        config(['app.trusted_proxies' => $proxies]);
        (new \App\Providers\AppServiceProvider($this->app))->boot();
        Route::get('/_scheme', fn () => request()->getScheme());

        return $this->call('GET', '/_scheme', [], [], [], ['REMOTE_ADDR' => '10.1.2.3', 'HTTP_X_FORWARDED_PROTO' => 'https'])->getContent();
    }

    public function test_forwarded_https_is_honoured_for_configured_proxies(): void
    {
        $this->assertSame('https', $this->scheme('*'));
    }

    public function test_forwarded_headers_from_untrusted_addresses_are_ignored(): void
    {
        $this->assertSame('http', $this->scheme('127.0.0.1'));
    }

    public function test_comma_separated_list_is_supported(): void
    {
        $this->assertSame('https', $this->scheme('127.0.0.1, 10.1.2.3'));
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2.4.0: optional GA4 reports through the owner's Google connection (read-only). */
class Ga4ReportsTest extends TestCase
{
    private function connect(string $scopes): void
    {
        $this->setting('seo.gsc_client_id', 'cid.apps.googleusercontent.com', 'seo');
        $this->setting('seo.gsc_client_secret', Crypt::encryptString('secret'), 'seo');
        $this->setting('seo.gsc_refresh_token', Crypt::encryptString('refresh'), 'seo');
        $this->setting('seo.gsc_scopes', $scopes, 'seo');
    }

    private function row(array $dims, array $metrics): array
    {
        return ['dimensionValues' => array_map(fn ($v) => ['value' => (string) $v], $dims), 'metricValues' => array_map(fn ($v) => ['value' => (string) $v], $metrics)];
    }

    public function test_statuses_without_a_connection_show_no_numbers(): void
    {
        $this->actingAsAdmin();
        Http::fake();
        $this->get(route('admin.analytics.ga4'))->assertOk()->assertSee('data-ga4-status="not_configured"', false)->assertSee('Nije povezan')->assertDontSee('Korisnici po danu');

        $this->connect('https://www.googleapis.com/auth/webmasters.readonly'); // connected before 2.4
        $this->get(route('admin.analytics.ga4'))->assertSee('data-ga4-status="no_scope"', false)->assertSee('Povežite ga ponovo');
        Http::assertNothingSent();

        // New connections ask for both read-only scopes.
        $url = app(\App\Services\Seo\SearchConsole::class)->authUrl('x');
        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/analytics.readonly'), $url);
    }

    public function test_property_is_chosen_and_report_comes_only_from_ga4(): void
    {
        $this->actingAsAdmin();
        $this->connect('https://www.googleapis.com/auth/webmasters.readonly https://www.googleapis.com/auth/analytics.readonly');
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at', 'expires_in' => 3600]),
            'analyticsadmin.googleapis.com/*' => Http::response(['accountSummaries' => [['displayName' => 'ExYu', 'propertySummaries' => [['property' => 'properties/123456', 'displayName' => 'exyuradio.rs']]]]]),
            'analyticsdata.googleapis.com/*' => Http::sequence()
                ->push(['rows' => [$this->row([], [300, 420, 1500, 95.4])]])
                ->push(['rows' => [$this->row(['20270301'], [120, 150, 600, 90]), $this->row(['20270302'], [200, 270, 900, 100])]])
                ->push(['rows' => [$this->row(['/sr/top-lista'], [400, 150])]])
                ->push(['rows' => [$this->row(['Serbia'], [210])]])
                ->push(['rows' => [$this->row(['Organic Search'], [300])]]),
        ]);
        $this->get(route('admin.analytics.ga4'))->assertSee('data-ga4-status="no_property"', false)->assertSee('exyuradio.rs (ExYu) – 123456');
        $this->put(route('admin.analytics.ga4.property'), ['property' => 'abc'])->assertSessionHasErrors('property');
        $this->put(route('admin.analytics.ga4.property'), ['property' => '123456'])->assertRedirect(route('admin.analytics.ga4'));

        $res = $this->get(route('admin.analytics.ga4'))->assertOk()->assertSee('data-ga4-status="connected"', false);
        $res->assertSee('300')->assertSee('1.500')->assertSee('/sr/top-lista')->assertSee('Serbia')->assertSee('Organic Search')->assertSee('01:35');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'properties/123456:runReport') && $r->hasHeader('Authorization', 'Bearer at'));

        // Cached: a second visit does not call GA4 again.
        $calls = count(Http::recorded());
        $this->get(route('admin.analytics.ga4'))->assertOk();
        $this->assertCount($calls, Http::recorded());
        $this->get(route('admin.integrations'))->assertSee('Google Analytics 4 – izveštaji u adminu');
    }

    public function test_api_errors_are_shown_not_hidden(): void
    {
        $this->actingAsAdmin();
        $this->connect('analytics.readonly webmasters.readonly');
        $this->setting('analytics.ga4_property', '123456', 'analytics');
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'at']), 'analyticsdata.googleapis.com/*' => Http::response(['error' => ['message' => 'User does not have sufficient permissions']], 403)]);
        $this->get(route('admin.analytics.ga4'))->assertOk()->assertSee('data-ga4-status="error"', false)->assertSee('sufficient permissions')->assertDontSee('Korisnici po danu');
    }
}

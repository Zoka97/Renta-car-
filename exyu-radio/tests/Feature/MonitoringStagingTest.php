<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\Listener;
use App\Models\MonitorCheck;
use App\Models\Subscriber;
use App\Services\Ai\AgentRunner;
use App\Services\Monitoring\CdnManager;
use App\Services\Monitoring\Monitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitoringStagingTest extends TestCase
{
    private const CDN = 'https://cdn.example.net';

    protected function tearDown(): void
    {
        @unlink(public_path(CdnManager::CHECK_FILE));
        app('url')->useAssetOrigin(null);
        parent::tearDown();
    }

    public function test_checks_measure_real_state(): void
    {
        $r = app(Monitor::class)->measure();
        $this->assertSame('fail', $r['cron']['status']);           // cron never ran
        $this->assertSame('ok', $r['migrations']['status']);
        $this->assertSame('ok', $r['database']['status']);
        $this->assertSame('unknown', $r['cdn']['status']);          // not connected, never "ok"
        $this->assertSame('unknown', $r['stream']['status']);
        config(['mail.default' => 'log']);
        $this->assertSame('warning', app(Monitor::class)->measure(['mail'])['mail']['status']);

        Cache::forever('exyu:schedule_last_run', now()->subMinute()->toIso8601String());
        $this->assertSame('ok', app(Monitor::class)->measure(['cron'])['cron']['status']);
        Cache::forever('exyu:schedule_last_run', now()->subMinutes(30)->toIso8601String());
        $this->assertSame('fail', app(Monitor::class)->measure(['cron'])['cron']['status']);
    }

    public function test_scheduled_monitor_does_not_report_a_failed_cron_job(): void
    {
        // A failing check (here: cron never ran) is an alert in the notification center, not a crashed scheduled task.
        $this->artisan('exyu:monitor')->assertExitCode(1);
        $this->artisan('exyu:monitor --scheduled')->assertExitCode(0);
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'exyu:monitor'));
        $this->assertNotNull($event);
        $this->assertStringContainsString('--scheduled', $event->command);
    }

    public function test_run_stores_results_and_notifies_on_failure_and_recovery(): void
    {
        $admin = $this->makeUser();
        app(Monitor::class)->run();
        $this->assertSame(count(Monitor::CHECKS), MonitorCheck::count());
        $this->assertSame('fail', app(Monitor::class)->latest()['cron']->status);
        $this->assertSame(1, $admin->notifications()->where('data->title', 'like', '%Cron%')->count());
        $this->assertGreaterThanOrEqual(1, app(Monitor::class)->failingCount());

        app(Monitor::class)->run(); // still failing → no second alert
        $this->assertSame(1, $admin->notifications()->where('data->title', 'like', '%Cron%')->count());

        Cache::forever('exyu:schedule_last_run', now()->toIso8601String());
        app(Monitor::class)->run();
        $this->assertSame(1, $admin->notifications()->where('data->title', 'like', '%Cron%ponovo u redu%')->count());

        MonitorCheck::query()->update(['checked_at' => now()->subDays(31)]);
        app(Monitor::class)->run();
        $this->assertSame(count(Monitor::CHECKS), MonitorCheck::count()); // 30-day retention
    }

    private array $cdnState = [true, true];

    private function fakeCdn(bool $fresh = true, bool $cors = true): void
    {
        $this->cdnState = [$fresh, $cors];
        $manifest = file_get_contents(public_path('build/manifest.json'));
        Http::fake(function ($req) use ($manifest) {
            [$fresh, $cors] = $this->cdnState;
            $path = parse_url($req->url(), PHP_URL_PATH);
            if ($path === '/build/manifest.json') {
                return Http::response($fresh ? $manifest : '{"old":true}');
            }
            if (str_ends_with($path, '.js')) {
                return Http::response('js', 200, $cors ? ['Access-Control-Allow-Origin' => '*'] : []);
            }
            if ($path === '/'.CdnManager::CHECK_FILE) {
                return Http::response(file_get_contents(public_path(CdnManager::CHECK_FILE)));
            }

            return Http::response('', 404);
        });
    }

    public function test_cdn_is_enabled_only_after_verification(): void
    {
        $cdn = app(CdnManager::class);
        $this->assertFalse($cdn->verify('http://cdn.example.net')[0]); // https only

        $this->fakeCdn(fresh: false);
        [$ok, $msg] = $cdn->enable(self::CDN);
        $this->assertFalse($ok);
        $this->assertStringContainsString('zastarelu', $msg);
        $this->assertFalse($cdn->enabled());

        $this->fakeCdn(cors: false);
        $this->assertStringContainsString('Access-Control-Allow-Origin', $cdn->enable(self::CDN)[1]);

        $this->fakeCdn();
        $this->assertTrue($cdn->enable(self::CDN)[0]);
        $this->assertTrue($cdn->active());
    }

    public function test_cdn_serves_public_assets_only_and_falls_back(): void
    {
        $this->fakeCdn();
        app(CdnManager::class)->enable(self::CDN);

        $res = $this->get('/sr');
        $res->assertOk()->assertSee(self::CDN.'/build/assets/', false);
        $this->assertStringContainsString(self::CDN, $res->headers->get('Content-Security-Policy'));

        app('url')->useAssetOrigin(null);
        $this->actingAsAdmin();
        $this->get(route('admin.performance'))->assertOk()->assertSee('Aktivan')->assertDontSee(self::CDN.'/build/assets/', false);

        // CDN breaks → monitor switches the site back to local files and notifies.
        $admin = $this->makeUser();
        app(CdnManager::class)->afterCheck(['status' => 'fail', 'message' => 'CDN nije dostupan']);
        $this->assertFalse(app(CdnManager::class)->active());
        $this->assertTrue(app(CdnManager::class)->enabled());
        $this->assertSame(1, $admin->notifications()->count());
        app('url')->useAssetOrigin(null);
        $this->get('/sr')->assertOk()->assertDontSee(self::CDN.'/build/', false);

        app(CdnManager::class)->afterCheck(['status' => 'ok', 'message' => 'ok']);
        $this->assertTrue(app(CdnManager::class)->active());
    }

    public function test_admin_pages_and_actions(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.monitoring'))->assertOk()->assertSee('Cron (planer zadataka)')->assertSee(url('/up'));
        $this->post(route('admin.monitoring.run'))->assertRedirect();
        $this->assertGreaterThan(0, MonitorCheck::count());
        $this->get(route('admin.monitoring'))->assertOk()->assertSee('Nije povezan');
        $this->get(route('admin.performance'))->assertOk()->assertSee('Keš konfiguracije');
        \Illuminate\Support\Facades\Cache::forever('exyu:schedule_last_run', now()->toIso8601String());
        $this->post(route('admin.performance.clear'))->assertSessionHas('success');
        $this->assertNotNull(\Illuminate\Support\Facades\Cache::get('exyu:schedule_last_run')); // cron heartbeat survives
        $this->put(route('admin.performance.cdn'), ['url' => 'http://insecure.example', 'action' => 'enable'])->assertSessionHasErrors('url');
        $this->put(route('admin.performance.cdn'), ['action' => 'disable'])->assertSessionHas('success');

        // Editors don't see monitoring; an administrator can view but not change optimisation.
        $this->actingAsAdmin('editor');
        $this->get(route('admin.monitoring'))->assertForbidden();
        $this->actingAsAdmin('administrator');
        $this->get(route('admin.performance'))->assertOk()->assertDontSee('Optimizuj');
        $this->post(route('admin.performance.clear'))->assertForbidden();
    }

    public function test_staging_mode_isolates_the_copy(): void
    {
        config(['exyu.environment' => 'staging']);
        $this->get('/sr')->assertOk()->assertSee('(staging)')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        // AI agents never run on staging.
        $agent = AiAgent::first();
        $this->assertStringContainsString('staging', app(AgentRunner::class)->blockReason($agent));

        // Optional password for the whole site; /up stays open for uptime monitors.
        config(['exyu.staging_password' => 'tajna123']);
        $this->get('/')->assertStatus(401);
        $this->get('/up')->assertOk();
        $this->withHeader('Authorization', 'Basic '.base64_encode('staging:tajna123'))->get('/sr')->assertOk();
    }

    public function test_staging_mail_goes_to_log(): void
    {
        config(['exyu.environment' => 'staging', 'mail.default' => 'smtp']);
        $m = new \ReflectionMethod(\App\Providers\AppServiceProvider::class, 'applyRuntimeSettings');
        $m->invoke(new \App\Providers\AppServiceProvider(app()));
        $this->assertSame('log', config('mail.default'));
    }

    public function test_staging_prepare_anonymises_and_refuses_on_production(): void
    {
        Listener::create(['name' => 'Ana', 'email' => 'ana@real.test', 'password' => 'Lozinka12345']);
        Subscriber::create(['email' => 'pera@real.test', 'status' => 'confirmed', 'token' => 'x', 'ip_hash' => 'abc']);
        $this->setting('ai.api_key', 'sk-real', 'ai');
        $this->setting('ai.enabled', true, 'ai');

        $this->artisan('exyu:staging-prepare', ['--force' => true])->assertExitCode(1);
        $this->assertSame(1, Listener::where('email', 'ana@real.test')->count());

        config(['exyu.environment' => 'staging']);
        $this->artisan('exyu:staging-prepare', ['--force' => true])->assertExitCode(0);
        $this->assertSame(0, Listener::where('email', 'ana@real.test')->count());
        $this->assertStringEndsWith('@staging.invalid', Listener::first()->email);
        $this->assertStringEndsWith('@staging.invalid', Subscriber::first()->email);
        $this->assertNull(Subscriber::first()->ip_hash);
        app(\App\Support\Settings::class)->flush();
        $this->assertEmpty(setting('ai.api_key'));
        $this->assertFalse((bool) setting('ai.enabled'));
        $this->assertSame(0, DB::table('ai_agents')->where('is_enabled', true)->count());
    }
}

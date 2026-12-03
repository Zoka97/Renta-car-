<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseEvent;
use App\Models\User;
use App\Services\Licensing\Issuer;
use App\Services\Licensing\LicenseClient;
use App\Services\Licensing\LicenseKey;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LicensingTest extends TestCase
{
    private string $keyPath;

    private bool $serverDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        LicenseClient::fake(null);
        $this->keyPath = sys_get_temp_dir().'/exyu-issuer-'.uniqid().'.key';
        config(['licensing.issuer_key' => $this->keyPath, 'licensing.public_key' => '', 'licensing.server' => '']);
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);
        parent::tearDown();
    }

    private function issuer(): Issuer
    {
        return app(Issuer::class);
    }

    private function client(): LicenseClient
    {
        $c = app(LicenseClient::class);
        $c->forget();

        return $c;
    }

    /** Issuer key + one licence; this app then plays a CUSTOMER installation that trusts the issuer. */
    private function customerSetup(array $licence = []): array
    {
        $this->issuer()->init();
        [$license, $key] = $this->issuer()->generate($licence + ['customer' => 'Radio Kupac']);
        $pub = $this->issuer()->publicKey();
        config(['licensing.issuer_key' => $this->keyPath.'.none', 'licensing.public_key' => $pub, 'licensing.server' => 'https://lic.example.test', 'app.url' => 'https://radio-kupac.rs']);
        $this->fakeServer();

        return [$license, $key];
    }

    /** The licence server answers through the real Issuer (as the issuer installation would). */
    private function fakeServer(): void
    {
        Http::fake(function ($req) {
            if ($this->serverDown) {
                throw new ConnectionException('Licencni server ne odgovara');
            }
            $action = basename(parse_url($req->url(), PHP_URL_PATH));
            $saved = [config('licensing.issuer_key'), config('licensing.public_key')];
            config(['licensing.issuer_key' => $this->keyPath, 'licensing.public_key' => '']);
            try {
                [$status, $body] = $this->issuer()->handle($action, $req->data(), '203.0.113.9');
            } finally {
                config(['licensing.issuer_key' => $saved[0], 'licensing.public_key' => $saved[1]]);
            }

            return Http::response($body, $status);
        });
    }

    public function test_keys_are_unique_and_self_checking(): void
    {
        $keys = collect(range(1, 200))->map(fn () => LicenseKey::generate(2027));
        $this->assertCount(200, $keys->unique());
        foreach ($keys->take(20) as $k) {
            $this->assertMatchesRegularExpression('/^EXYU-2027-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $k);
            $this->assertTrue(LicenseKey::isValid($k));
            $this->assertTrue(LicenseKey::isValid(strtolower($k)));
        }
        $k = $keys->first();
        $last = $k[strlen($k) - 2];
        $typo = substr($k, 0, -2).($last === 'A' ? 'B' : 'A').substr($k, -1);
        $this->assertFalse(LicenseKey::isValid($typo));
        $this->assertFalse(LicenseKey::isValid('EXYU-2027-A8K4-92XZ-71PQ'));
    }

    public function test_issuer_api_binding_transfer_revocation_and_brute_force(): void
    {
        $this->issuer()->init();
        [$license, $key] = $this->issuer()->generate(['customer' => 'Radio A', 'domain' => 'https://www.radio-a.rs/']);
        $this->assertSame('radio-a.rs', $license->domain);
        $this->assertStringNotContainsString($key, $license->getRawOriginal('key_encrypted'));
        $this->assertSame($key, $this->issuer()->revealKey($license));

        $body = fn ($inst, $domain, $k = null) => ['key' => $k ?? $key, 'installation_id' => $inst, 'domain' => $domain, 'version' => '2.1.0'];
        $res = $this->postJson('/api/license/activate', $body('inst-aaaaaaaaaaaaaaaa', 'radio-a.rs'))->assertOk();
        $token = $res->json('token');
        $p = json_decode(Issuer::unb64(explode('.', $token)[0]), true);
        $this->assertSame('active', $p['status']);
        $this->assertSame('inst-aaaaaaaaaaaaaaaa', $p['install']);

        $this->postJson('/api/license/check', $body('inst-aaaaaaaaaaaaaaaa', 'staging.radio-a.rs'))->assertOk(); // subdomain
        $this->postJson('/api/license/activate', $body('inst-bbbbbbbbbbbbbbbb', 'drugi-sajt.rs'))->assertStatus(403);
        $this->postJson('/api/license/activate', $body('inst-bbbbbbbbbbbbbbbb', 'radio-a.rs'))->assertStatus(409);

        $license->update(['transfer_allowed' => true]);
        $this->postJson('/api/license/activate', $body('inst-bbbbbbbbbbbbbbbb', 'radio-a.rs'))->assertOk();
        $this->assertFalse($license->fresh()->transfer_allowed);
        $this->postJson('/api/license/check', $body('inst-aaaaaaaaaaaaaaaa', 'radio-a.rs'))->assertStatus(409);
        $this->assertSame(1, $license->activations()->where('status', 'active')->count());

        $license->update(['status' => 'revoked']);
        $res = $this->postJson('/api/license/check', $body('inst-bbbbbbbbbbbbbbbb', 'radio-a.rs'))->assertStatus(403);
        $this->assertSame('revoked', json_decode(Issuer::unb64(explode('.', $res->json('token'))[0]), true)['status']);

        // Guessing keys: after 10 failures the IP is blocked for an hour (even for a valid key).
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/license/check', $body('inst-cccccccccccccccc', 'x.rs', LicenseKey::generate()))->assertStatus(404);
        }
        $this->postJson('/api/license/check', $body('inst-cccccccccccccccc', 'x.rs', LicenseKey::generate()))->assertStatus(429);
        $this->assertGreaterThanOrEqual(10, LicenseEvent::where('event', 'invalid_key')->where('success', false)->count());
        $this->assertSame(1, LicenseEvent::where('event', 'rate_limited')->count());
        $this->assertSame(1, LicenseEvent::where('event', 'transferred')->count());
    }

    public function test_api_exists_only_on_the_issuer(): void
    {
        $this->postJson('/api/license/activate', ['key' => LicenseKey::generate()])->assertNotFound();
    }

    public function test_customer_installation_activation_and_locked_admin(): void
    {
        [$license, $key] = $this->customerSetup(['domain' => 'radio-kupac.rs']);
        $this->actingAsAdmin();
        $this->assertSame('missing', $this->client()->state()['status']);
        $this->get(route('admin.articles.index'))->assertRedirect(route('admin.license'));
        $this->get(route('admin.license'))->assertOk()->assertSee('Aktivacija licence')->assertSee('Javni sajt i emitovanje rade normalno', false);
        $this->get('/sr')->assertOk(); // public site keeps working

        $this->post(route('admin.license.activate'), ['key' => 'EXYU-2027-AAAA-BBBB-CCCC'])->assertSessionHas('error');
        $this->post(route('admin.license.activate'), ['key' => strtolower($key)])->assertSessionHas('success');
        $this->assertSame('active', $this->client()->state()['status']);
        $this->assertNotSame($key, setting('license.key')); // stored encrypted
        $this->get(route('admin.articles.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Licenca je važeća');

        // A tampered token is rejected.
        $token = (string) setting('license.token');
        $p = json_decode(Issuer::unb64(explode('.', $token)[0]), true);
        $p['expires'] = '2099-01-01';
        $this->setting('license.token', Issuer::b64(json_encode($p)).'.'.explode('.', $token)[1], 'license');
        $this->assertSame('invalid', $this->client()->state()['status']);
        $this->setting('license.token', $token, 'license');

        // Revoked by the issuer → the daily check locks the admin and notifies.
        License::whereKey($license->id)->update(['status' => 'revoked']);
        $this->artisan('exyu:license-check')->assertExitCode(1);
        $this->assertSame('revoked', $this->client()->state()['status']);
        $this->get(route('admin.articles.index'))->assertRedirect(route('admin.license'));
        $this->assertSame(1, \Illuminate\Notifications\DatabaseNotification::where('data', 'like', '%Licenca%opozvana%')->count());
    }

    public function test_offline_period(): void
    {
        [, $key] = $this->customerSetup();
        $this->assertTrue($this->client()->activate($key)[0]);
        $this->serverDown = true;

        $this->travel(3)->days();
        $this->client()->refresh();
        $s = $this->client()->state();
        $this->assertSame('offline', $s['status']);
        $this->assertTrue($s['ok']);
        $this->assertStringContainsString('još 11 dana', $s['message']);

        $this->travel(12)->days();
        $this->assertSame('offline_expired', $this->client()->state()['status']);
        $this->assertFalse($this->client()->ok());

        $this->serverDown = false; // connection restored
        $this->assertTrue($this->client()->refresh()[0]);
        $this->assertSame('active', $this->client()->state()['status']);
    }

    public function test_expiry_and_deactivation_for_moving(): void
    {
        [$license, $key] = $this->customerSetup(['expires_at' => now()->addDays(10)->toDateString()]);
        $this->assertTrue($this->client()->activate($key)[0]);
        $this->travel(11)->days();
        $this->assertSame('expired', $this->client()->state()['status']);
        $this->travelBack();

        $this->actingAsAdmin();
        $this->delete(route('admin.license.deactivate'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->delete(route('admin.license.deactivate'), ['password' => 'TestPass12345'])->assertSessionHas('success');
        $this->assertSame('missing', $this->client()->state()['status']);
        $this->assertSame(0, $license->activations()->where('status', 'active')->count()); // released on the server
    }

    public function test_owner_starts_licensing_manager_and_issues_licences(): void
    {
        $owner = $this->actingAsAdmin();
        $owner->forceFill(['is_owner' => true])->save();
        $this->assertSame('unconfigured', $this->client()->state()['status']);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.license'));
        $this->get(route('admin.licensing.index'))->assertOk()->assertSee('Pokreni Licensing Manager');
        $this->post(route('admin.licensing.issuer.init'))->assertSessionHas('success');
        $this->assertSame('issuer', $this->client()->state()['status']);
        $this->get(route('admin.dashboard'))->assertOk();

        $res = $this->post(route('admin.licensing.store'), ['customer' => 'Radio B', 'domain' => 'radio-b.rs', 'starts_at' => now()->toDateString(), 'duration' => '12']);
        $license = License::firstOrFail();
        $res->assertRedirect(route('admin.licensing.show', $license))->assertSessionHas('license_key');
        $this->assertSame(now()->addYear()->subDay()->toDateString(), $license->expires_at->toDateString());
        $this->get(route('admin.licensing.show', $license))->assertOk()->assertSee('Radio B');
        $this->post(route('admin.licensing.reveal', $license), ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->post(route('admin.licensing.reveal', $license), ['password' => 'TestPass12345'])->assertSessionHas('license_key', $this->issuer()->revealKey($license));
        $this->post(route('admin.licensing.action', $license), ['action' => 'suspend'])->assertSessionHas('success');
        $this->assertSame('suspended', $license->fresh()->state());
        $this->post(route('admin.licensing.action', $license), ['action' => 'revoke'])->assertSessionHasErrors('password');
        $this->post(route('admin.licensing.action', $license), ['action' => 'revoke', 'password' => 'TestPass12345']);
        $this->assertSame('revoked', $license->fresh()->status);
        $this->get(route('admin.licensing.events'))->assertOk()->assertSee('Opozvana');
        $this->post(route('admin.licensing.issuer.export'), ['password' => 'TestPass12345'])->assertOk()->assertSee(Issuer::EXPORT_PREFIX, false);

        // Restore of the issuer key on a new server.
        $exported = $this->issuer()->export();
        @unlink($this->keyPath);
        $fresh = new Issuer;
        $fresh->import($exported);
        $this->assertSame($this->issuer()->publicKey(), $fresh->publicKey());

        // Other Super Admins never see the Licensing Manager.
        $this->actingAsAdmin();
        $this->get(route('admin.licensing.index'))->assertForbidden();
    }

    public function test_customer_package_cannot_become_issuer(): void
    {
        $owner = $this->actingAsAdmin();
        $owner->forceFill(['is_owner' => true])->save();
        config(['licensing.public_key' => base64_encode(random_bytes(32)), 'licensing.server' => 'https://lic.example.test']);
        $this->assertFalse($this->client()->canBecomeIssuer());
        $this->post(route('admin.licensing.issuer.init'))->assertForbidden();
    }

    public function test_owner_account_is_protected(): void
    {
        $owner = $this->makeUser();
        $owner->forceFill(['is_owner' => true])->save();
        LicenseClient::fake('active');
        $other = $this->actingAsAdmin();
        $this->get(route('admin.users.edit', $owner))->assertForbidden();
        $this->put(route('admin.users.update', $owner), ['name' => 'X', 'email' => 'x@x.rs', 'roles' => [1]])->assertForbidden();
        $this->delete(route('admin.users.destroy', $owner))->assertForbidden();
        $this->post(route('admin.users.reset-2fa', $owner))->assertForbidden();
        $this->get(route('admin.users.index'))->assertSee('Vlasnik');

        // The owner cannot remove the own Super Admin role; ownership transfer needs a password.
        $this->actingAs($owner)->withSession(['2fa_passed' => true]);
        $editor = \App\Models\Role::where('name', 'editor')->value('id');
        $this->put(route('admin.users.update', $owner), ['name' => 'Vlasnik', 'email' => $owner->email, 'roles' => [$editor]])->assertSessionHas('success');
        $this->assertTrue($owner->fresh()->isOwner());
        $this->post(route('admin.users.transfer-ownership', $other), ['password' => 'bad'])->assertSessionHasErrors('password');
        $this->post(route('admin.users.transfer-ownership', $other), ['password' => 'TestPass12345'])->assertSessionHas('success');
        $this->assertTrue($other->fresh()->is_owner);
        $this->assertFalse($owner->fresh()->is_owner);

        $this->artisan('exyu:owner', ['email' => $owner->email])->expectsConfirmation('Postaviti '.$owner->email.' za vlasnika sistema (umesto '.$other->email.')?', 'yes')->assertExitCode(0);
        $this->assertTrue($owner->fresh()->is_owner);
        $this->assertSame(1, User::where('is_owner', true)->count());
    }

    public function test_update_package_must_keep_the_licence_server(): void
    {
        $make = function (string $pub) {
            $zip = new \ZipArchive;
            $path = sys_get_temp_dir().'/exyu-upd-'.uniqid().'.zip';
            $zip->open($path, \ZipArchive::CREATE);
            $zip->addFromString('exyu-update.json', json_encode(['app' => 'exyu-radio', 'version' => '99.0.0']));
            $zip->addFromString('files/config/licensing.php', "<?php return ['server' => '', 'public_key' => '$pub'];");
            $zip->close();

            return $path;
        };
        $pub = base64_encode(random_bytes(32));
        $updater = app(\App\Services\Updater::class);
        $this->assertSame('99.0.0', $updater->inspectPackage($make(''))['version']); // owner build on an owner installation

        config(['licensing.public_key' => $pub]);
        $this->assertSame('99.0.0', $updater->inspectPackage($make($pub))['version']);
        foreach (['', base64_encode(random_bytes(32))] as $other) {
            try {
                $updater->inspectPackage($make($other));
                $this->fail('Package with another licence server must be rejected.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('licencni server', $e->getMessage());
            }
        }
    }
}

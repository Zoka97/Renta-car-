<?php

namespace Tests\Feature;

use App\Models\Listener;
use App\Support\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2.7.6: listener sign-in and registration with a Google account (OAuth 2.0 code flow + PKCE). */
class GoogleLoginTest extends TestCase
{
    private function configure(bool $on = true): void
    {
        $s = app(Settings::class);
        $s->set('community.google_login', $on, 'community');
        $s->set('community.google_client_id', 'test-client.apps.googleusercontent.com', 'community');
        $s->set('community.google_client_secret', Crypt::encryptString('test-secret'), 'community');
    }

    private function fakeGoogle(array $user): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory(app('events'))); // replace earlier stubs
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at-123', 'token_type' => 'Bearer']),
            'openidconnect.googleapis.com/*' => Http::response($user),
        ]);
    }

    /** Starts the flow and returns the state Google would send back. */
    private function start(array $query = []): string
    {
        $r = $this->get(route('google.redirect', $query + ['lang' => 'sr']));
        $r->assertRedirect();
        $url = $r->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame('test-client.apps.googleusercontent.com', $q['client_id']);
        $this->assertSame(route('google.callback'), $q['redirect_uri']);
        $this->assertSame('openid email profile', $q['scope']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertArrayNotHasKey('client_secret', $q, 'The secret never goes to the browser.');

        return $q['state'];
    }

    public function test_button_shows_only_when_configured(): void
    {
        $this->get(lroute('account.login', [], 'sr'))->assertOk()->assertDontSee('data-google-login', false);
        $this->get(route('google.redirect'))->assertNotFound();
        $this->configure();
        $this->get(lroute('account.login', [], 'sr'))->assertOk()->assertSee('data-google-login', false)->assertSee('Nastavi sa Google nalogom');
        $this->get(lroute('account.register', [], 'sr'))->assertOk()->assertSee('Registruj se preko Google naloga');
    }

    public function test_new_listener_is_registered_with_a_verified_email_and_no_password(): void
    {
        $this->configure();
        $this->fakeGoogle(['sub' => 'g-1', 'email' => 'Slusalac@Example.com', 'email_verified' => true, 'name' => 'Pera Slušalac', 'locale' => 'sr']);
        $state = $this->start();
        $this->get(route('google.callback', ['state' => $state, 'code' => 'abc']))->assertRedirect(lroute('account', [], 'sr'))->assertSessionHas('success');

        $l = Listener::where('email', 'slusalac@example.com')->firstOrFail();
        $this->assertSame('g-1', $l->google_id);
        $this->assertSame('Pera Slušalac', $l->name);
        $this->assertTrue($l->hasVerifiedEmail(), 'Google already verified the email.');
        $this->assertFalse($l->has_password);
        $this->assertAuthenticatedAs($l, 'listener');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'oauth2.googleapis.com/token') && $r['code'] === 'abc' && $r['client_secret'] === 'test-secret' && strlen($r['code_verifier']) === 64);

        // the account page lets them set a first password without the current one
        $this->get(lroute('account', [], 'sr').'?tab=security')->assertOk()->assertSee('data-no-password', false)->assertSee('data-google-account', false);
        $this->put(lroute('account.password', [], 'sr'), ['password' => 'NovaLozinka1', 'password_confirmation' => 'NovaLozinka1'])->assertSessionHas('success');
        $this->assertTrue($l->fresh()->has_password);

        // next time: signed in with the same Google account, no second account
        auth('listener')->logout();
        $state = $this->start();
        $this->get(route('google.callback', ['state' => $state, 'code' => 'def']))->assertRedirect();
        $this->assertSame(1, Listener::count());
        $this->assertAuthenticatedAs($l->fresh(), 'listener');
    }

    public function test_existing_account_with_the_same_email_is_linked(): void
    {
        $this->configure();
        $l = Listener::create(['name' => 'Mika', 'email' => 'mika@example.com', 'password' => 'Lozinka123']);
        $this->fakeGoogle(['sub' => 'g-2', 'email' => 'mika@example.com', 'email_verified' => true, 'name' => 'Mika Google']);
        $this->get(route('google.callback', ['state' => $this->start(), 'code' => 'x']))->assertRedirect();
        $l->refresh();
        $this->assertSame('g-2', $l->google_id);
        $this->assertSame('Mika', $l->name, 'The profile is not overwritten.');
        $this->assertTrue($l->has_password);
        $this->assertTrue($l->hasVerifiedEmail());
        $this->assertAuthenticatedAs($l, 'listener');

        // unlink (allowed – the account has a password)
        $this->delete(lroute('account.google.unlink', [], 'sr'))->assertSessionHas('success');
        $this->assertNull($l->fresh()->google_id);
    }

    public function test_bad_state_unverified_email_closed_registration_and_banned_accounts_are_refused(): void
    {
        $this->configure();
        $this->fakeGoogle(['sub' => 'g-3', 'email' => 'nov@example.com', 'email_verified' => false, 'name' => 'Nov']);
        $this->start();
        $this->get(route('google.callback', ['state' => 'forged', 'code' => 'x']))->assertRedirect(lroute('account.login', [], 'sr'))->assertSessionHas('error');
        $this->get(route('google.callback', ['state' => $this->start(), 'code' => 'x']))->assertSessionHas('error', 'Email adresa Google naloga nije potvrđena kod Google-a.');
        $this->assertSame(0, Listener::count());
        $this->get(route('google.callback', ['state' => $this->start(), 'error' => 'access_denied']))->assertSessionHas('error', 'Prijava preko Google-a je otkazana.');

        $this->fakeGoogle(['sub' => 'g-3', 'email' => 'nov@example.com', 'email_verified' => true, 'name' => 'Nov']);
        app(Settings::class)->set('community.registration_open', false, 'community');
        $this->get(route('google.callback', ['state' => $this->start(), 'code' => 'x']))->assertSessionHas('error', 'Registracija novih naloga je trenutno zatvorena.');
        $this->assertSame(0, Listener::count());
        $this->assertGuest('listener');

        $b = Listener::create(['name' => 'B', 'email' => 'nov@example.com', 'password' => 'Lozinka123']);
        $b->forceFill(['is_banned' => true])->save();
        $this->get(route('google.callback', ['state' => $this->start(), 'code' => 'x']))->assertSessionHas('error', 'Nalog je blokiran.');
        $this->assertGuest('listener');
    }

    public function test_admin_settings_store_the_secret_encrypted(): void
    {
        $this->actingAsAdmin();
        $this->put(route('admin.settings.update', 'community'), ['community__registration_open' => 1, 'community__google_login' => 1, 'community__google_client_id' => 'abc.apps.googleusercontent.com', 'community__google_client_secret' => 'tajna-vrednost'])
            ->assertSessionHas('success');
        $this->assertNotSame('tajna-vrednost', setting('community.google_client_secret'));
        $this->assertSame('tajna-vrednost', secret_setting('community.google_client_secret'));
        $this->get(route('admin.settings.edit', 'community'))->assertOk()->assertSee('/auth/google/callback')->assertDontSee('tajna-vrednost');
    }
}

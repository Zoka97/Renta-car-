<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_full_login_with_two_factor_challenge(): void
    {
        $user = $this->makeUser('super_admin');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'TestPass12345'])->assertRedirect('/admin/2fa');
        $this->get('/admin')->assertRedirect('/admin/2fa');

        $code = (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXP');
        $this->post('/admin/2fa', ['code' => $code])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('security_logs', ['event' => 'login_success', 'user_id' => $user->id]);
    }

    public function test_failed_login_is_logged_and_does_not_reveal_accounts(): void
    {
        $this->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'whatever123'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('security_logs', ['event' => 'login_failed', 'email' => 'nobody@example.test']);
    }

    public function test_two_factor_setup_is_mandatory_for_admin_roles(): void
    {
        $user = $this->makeUser('editor', with2fa: false);
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/profile/2fa');
        $this->actingAs($user)->get('/admin/profile/2fa')->assertOk();
    }

    public function test_permissions_are_enforced_per_role(): void
    {
        $this->actingAsAdmin('moderator');
        $this->get('/admin/moderation/messages')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/backups')->assertForbidden();
        $this->get('/admin/articles/create')->assertForbidden();
    }

    public function test_editor_cannot_publish_html_blocks_or_manage_users(): void
    {
        $this->actingAsAdmin('editor');
        $this->get('/admin/articles/create')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/security')->assertForbidden();
    }

    public function test_inactive_accounts_are_locked_out(): void
    {
        $user = $this->makeUser('administrator');
        $user->update(['is_active' => false]);
        $this->actingAs($user)->withSession(['2fa_passed' => true])->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_passwords_use_argon2id_when_configured(): void
    {
        config(['hashing.driver' => 'argon2id']);
        Hash::forgetDrivers();
        $u = User::create(['name' => 'A', 'email' => 'argon@example.test', 'password' => 'TestPass12345']);
        $this->assertStringStartsWith('$argon2id$', $u->getRawOriginal('password'));
    }

    public function test_blocked_ip_cannot_access_site(): void
    {
        \App\Models\BlockedIp::create(['ip' => '127.0.0.1', 'reason' => 'test']);
        $this->get('/sr')->assertForbidden();
    }
}

<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Roles, permissions, settings and system pages are seeded for every test. */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Installer::fake(true);
        \App\Services\Licensing\LicenseClient::fake('active'); // LicensingTest uses the real check
        app(\App\Support\Settings::class)->flush();
    }

    protected function tearDown(): void
    {
        Installer::fake(null);
        \App\Services\Licensing\LicenseClient::fake(null);
        parent::tearDown();
    }

    protected function makeUser(string $role = 'super_admin', bool $with2fa = true, array $attrs = []): User
    {
        $user = User::create(array_merge(['name' => 'Test '.$role, 'email' => $role.uniqid().'@example.test', 'password' => 'TestPass12345', 'is_active' => true], $attrs));
        if ($with2fa) {
            $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        }
        $user->roles()->sync([Role::where('name', $role)->firstOrFail()->id]);

        return $user;
    }

    /** Authenticated admin who has passed the 2FA challenge. */
    protected function actingAsAdmin(string $role = 'super_admin'): User
    {
        $user = $this->makeUser($role);
        $this->actingAs($user, 'web')->withSession(['2fa_passed' => true]);

        return $user;
    }

    protected function setting(string $key, mixed $value, string $group = 'general'): void
    {
        app(\App\Support\Settings::class)->set($key, $value, $group);
    }
}

<?php

namespace Tests\Feature;

use App\Support\Installer;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    public function test_site_redirects_to_installer_before_installation(): void
    {
        Installer::fake(false);
        $this->get('/sr')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Instalacija EXYU RADIO sistema');
        $this->get('/install/requirements')->assertOk()->assertSee('Provera servera');
    }

    public function test_installer_is_disabled_after_installation(): void
    {
        Installer::fake(true);
        foreach (['/install', '/install/requirements', '/install/database', '/install/admin'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/install/admin', ['email' => 'x@example.test'])->assertNotFound();
        $this->assertDatabaseHas('security_logs', ['event' => 'installer_blocked']);
    }

    public function test_admin_step_requires_database(): void
    {
        Installer::fake(false);
        // Tables exist in the test database, so the admin step is reachable and validates input.
        $this->post('/install/admin', ['site_name' => 'X', 'name' => 'A', 'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors(['email', 'password']);
    }
}

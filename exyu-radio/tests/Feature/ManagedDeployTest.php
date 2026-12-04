<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ManagedDeployTest extends TestCase
{
    public function test_web_updater_is_disabled_on_managed_deployments(): void
    {
        config(['exyu.managed_deploy' => true]);
        $this->actingAsAdmin();
        $this->get(route('admin.system.index'))->assertOk()->assertSee('Otpremanje paketa je zato isključeno')->assertDontSee('name="package"', false);
        $this->post(route('admin.system.update'), ['package' => UploadedFile::fake()->create('u.zip', 10, 'application/zip'), 'password' => 'x'])
            ->assertSessionHas('error');
    }

    public function test_web_updater_form_is_shown_on_regular_hosting(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.system.index'))->assertOk()->assertSee('name="package"', false);
    }
}

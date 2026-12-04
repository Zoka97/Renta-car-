<?php

namespace Tests\Audit;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

/** Audit: the owner account cannot be deleted, blocked, demoted or taken over by other administrators. */
class OwnerProtectionAuditTest extends TestCase
{
    private function payload(User $u, array $roles, bool $active = true): array
    {
        return ['name' => $u->name, 'email' => $u->email, 'roles' => $roles, 'is_active' => $active ? '1' : null];
    }

    public function test_owner_is_protected(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $owner = $this->makeUser('super_admin');
        $owner->forceFill(['is_owner' => true])->save();
        $super = Role::where('name', 'super_admin')->value('id');
        $admin = Role::where('name', 'administrator')->value('id');
        $editor = Role::where('name', 'editor')->value('id');

        // Another Super Admin
        $other = $this->makeUser('super_admin');
        $this->actingAs($other)->withSession(['2fa_passed' => true]);
        $this->put("/admin/users/{$owner->id}", $this->payload($owner, [$editor], false))->assertForbidden();
        $this->put("/admin/users/{$owner->id}", ['name' => 'X', 'email' => 'hijack@example.test', 'roles' => [$super], 'password' => 'NovaLozinka2026x', 'password_confirmation' => 'NovaLozinka2026x'])->assertForbidden();
        $this->delete("/admin/users/{$owner->id}")->assertForbidden();
        $this->post("/admin/users/{$owner->id}/reset-2fa")->assertForbidden();
        $this->post("/admin/users/{$owner->id}/transfer-ownership", ['password' => 'TestPass12345'])->assertForbidden();
        $this->get('/admin/licensing')->assertForbidden();

        // Administrator
        $adm = $this->makeUser('administrator');
        $this->actingAs($adm)->withSession(['2fa_passed' => true]);
        $this->put("/admin/users/{$owner->id}", $this->payload($owner, [$editor], false))->assertForbidden();
        $this->delete("/admin/users/{$owner->id}")->assertForbidden();
        $this->post('/admin/users', ['name' => 'Esc', 'email' => 'esc@example.test', 'password' => 'NovaLozinka2026x', 'password_confirmation' => 'NovaLozinka2026x', 'roles' => [$super], 'is_active' => '1'])->assertSessionHasErrors('roles.0');
        $this->put("/admin/users/{$adm->id}", $this->payload($adm, [$admin, $super]))->assertSessionHasErrors('roles.1');
        $this->get('/admin/roles')->assertForbidden();

        // The owner cannot demote or deactivate himself by accident
        $this->actingAs($owner)->withSession(['2fa_passed' => true]);
        $this->put("/admin/users/{$owner->id}", $this->payload($owner, [$editor], false));
        $owner->refresh();
        $this->assertTrue($owner->isSuperAdmin() && $owner->is_active && $owner->is_owner);
        $this->assertSame(1, User::where('is_owner', true)->count());
    }
}

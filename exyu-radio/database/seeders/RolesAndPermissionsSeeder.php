<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Idempotent: safe to run again after updates (php artisan exyu:sync-permissions). */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $all = [];
        foreach (config('exyu.permissions') as $group => $perms) {
            foreach ($perms as $name => $label) {
                Permission::updateOrCreate(['name' => $name], ['label' => $label, 'group' => $group]);
                $all[] = $name;
            }
        }

        foreach (config('exyu.roles') as $name => $def) {
            $role = Role::firstOrCreate(['name' => $name], ['label' => $def['label'], 'description' => $def['description'], 'is_system' => true, 'requires_2fa' => true]);
            if (! $role->wasRecentlyCreated) {
                continue; // do not override permissions an administrator customised
            }
            if ($name === 'super_admin') {
                $role->permissions()->sync(Permission::pluck('id'));
                continue;
            }
            $rules = config("exyu.role_permissions.$name", []);
            $names = in_array('*', $rules, true) ? $all : array_filter($rules, fn ($r) => ! str_starts_with($r, '!'));
            $deny = array_map(fn ($r) => substr($r, 1), array_filter($rules, fn ($r) => str_starts_with($r, '!')));
            $names = array_diff($names, $deny);
            $role->permissions()->sync(Permission::whereIn('name', $names)->pluck('id'));
        }

        // Super admin always gets every permission (including newly added ones).
        Role::where('name', 'super_admin')->first()?->permissions()->sync(Permission::pluck('id'));
    }
}

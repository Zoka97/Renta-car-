<?php

use App\Models\AiAgent;
use App\Models\HomeSection;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Data for existing installations: registers new permissions and grants them to the built-in roles,
 * creates the AI agents (disabled) and adds the new homepage sections. Fresh installs get the same
 * data from CoreSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Role::exists()) {
            return; // fresh install – CoreSeeder will do everything
        }
        (new RolesAndPermissionsSeeder)->run();
        $new = ['themes.manage', 'themes.install', 'ai.view', 'ai.manage', 'ai.review', 'ai.moderation'];
        foreach (config('exyu.role_permissions') as $role => $rules) {
            $r = Role::where('name', $role)->first();
            if (! $r) {
                continue;
            }
            $deny = array_map(fn ($x) => substr($x, 1), array_filter($rules, fn ($x) => str_starts_with($x, '!')));
            $grant = in_array('*', $rules, true) ? array_diff($new, $deny) : array_intersect($new, $rules);
            $r->permissions()->syncWithoutDetaching(Permission::whereIn('name', $grant)->pluck('id'));
        }
        AiAgent::ensureDefaults();
        if (HomeSection::exists()) {
            \Database\Seeders\CoreSeeder::addRetroSections();
        }
    }

    public function down(): void {}
};

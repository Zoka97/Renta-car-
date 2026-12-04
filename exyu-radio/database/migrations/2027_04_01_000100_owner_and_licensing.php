<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_owner')->default(false)->after('is_active');
        });

        // Licences issued by this installation (Licensing Manager – issuer side).
        Schema::create('licenses', function (Blueprint $t) {
            $t->id();
            $t->string('key_hash', 64)->unique();
            $t->text('key_encrypted');
            $t->string('key_hint', 9);                       // last segment, for lists
            $t->string('customer', 150);
            $t->string('customer_email', 190)->nullable();
            $t->string('domain', 190)->nullable();            // bound domain (optional)
            $t->string('installation_id', 64)->nullable();    // bound installation (set at first activation)
            $t->string('status', 12)->default('active');      // active | suspended | revoked
            $t->date('starts_at');
            $t->date('expires_at')->nullable();               // null = perpetual
            $t->boolean('transfer_allowed')->default(false);  // owner approved a move to another installation
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'expires_at']);
        });
        Schema::create('license_activations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('license_id')->constrained()->cascadeOnDelete();
            $t->string('installation_id', 64);
            $t->string('domain', 190);
            $t->string('version', 20)->nullable();
            $t->string('ip_hash', 64)->nullable();
            $t->string('status', 10)->default('active');      // active | released
            $t->timestamp('activated_at');
            $t->timestamp('last_check_at')->nullable();
            $t->timestamp('released_at')->nullable();
            $t->timestamps();
            $t->index(['license_id', 'status']);
        });
        Schema::create('license_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 30);
            $t->boolean('success')->default(true);
            $t->string('installation_id', 64)->nullable();
            $t->string('domain', 190)->nullable();
            $t->string('ip_hash', 64)->nullable();
            $t->string('message', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['license_id', 'created_at']);
            $t->index(['event', 'created_at']);
        });

        // Existing installations: the oldest active Super Admin becomes the owner (changeable with `exyu:owner`).
        $superRole = DB::table('roles')->where('name', 'super_admin')->value('id');
        if ($superRole && ! DB::table('users')->where('is_owner', true)->exists()) {
            $owner = DB::table('users')->join('role_user', 'role_user.user_id', '=', 'users.id')
                ->where('role_user.role_id', $superRole)->where('users.is_active', true)->orderBy('users.id')->value('users.id');
            if ($owner) {
                DB::table('users')->where('id', $owner)->update(['is_owner' => true]);
            }
        }

        if (Schema::hasTable('permissions') && ! DB::table('permissions')->where('name', 'license.manage')->exists()) {
            $id = DB::table('permissions')->insertGetId(['name' => 'license.manage', 'label' => 'Licenca ove instalacije (aktivacija)', 'group' => 'system', 'created_at' => now(), 'updated_at' => now()]);
            if ($superRole) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $superRole]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('license_events');
        Schema::dropIfExists('license_activations');
        Schema::dropIfExists('licenses');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_owner'));
        DB::table('permissions')->where('name', 'license.manage')->delete();
    }
};

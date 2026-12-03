<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Phase 6 of CMS 2.0: monitoring history (stream, cron, queue, disk, backups, database, errors, SSL, CDN). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_checks', function (Blueprint $table) {
            $table->id();
            $table->string('check', 30);
            $table->string('status', 10);           // ok, warning, fail, unknown (not configured)
            $table->string('message', 300);
            $table->decimal('value', 14, 2)->nullable(); // measured number (minutes, %, ms, days…)
            $table->timestamp('checked_at');
            $table->index(['check', 'checked_at']);
        });

        $now = now();
        if (! DB::table('permissions')->where('name', 'monitoring.view')->exists()) {
            DB::table('permissions')->insert(['name' => 'monitoring.view', 'label' => 'Monitoring i performanse (pregled, provera)', 'group' => 'system', 'created_at' => $now, 'updated_at' => $now]);
        }
        $pid = DB::table('permissions')->where('name', 'monitoring.view')->value('id');
        foreach (DB::table('roles')->whereIn('name', ['super_admin', 'administrator'])->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $pid, 'role_id' => $roleId]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_checks');
        DB::table('permissions')->where('name', 'monitoring.view')->delete();
    }
};

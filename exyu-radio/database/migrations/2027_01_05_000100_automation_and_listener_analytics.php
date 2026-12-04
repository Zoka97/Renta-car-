<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 of CMS 2.0: Radio Automation (rotation categories, hour clocks, weekly schedule, playlist generator,
 * fallback playlists) and Listener Analytics (real listener samples from the streaming server, hourly rollups,
 * optional per-country/city counts from the Icecast admin API + a local GeoIP database).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rotation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('color', 7)->default('#e8743b');
            $table->unsignedSmallInteger('year_from')->nullable();
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->foreignId('genre_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('playlist_id')->nullable()->constrained()->nullOnDelete(); // optional: pick only from this playlist
            $table->boolean('only_votable')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('rotation_clocks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->json('slots'); // ordered list of rotation_category ids, played in order and repeated until the hour is full
            $table->timestamps();
        });

        Schema::create('rotation_schedule', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday'); // 1 = Monday … 7 = Sunday (ISO)
            $table->unsignedTinyInteger('hour');    // 0–23
            $table->foreignId('rotation_clock_id')->constrained()->cascadeOnDelete();
            $table->unique(['weekday', 'hour']);
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->boolean('is_fallback')->default(false)->after('is_public');
            $table->string('generated_by', 20)->nullable()->after('is_fallback'); // null = manual, "generator"
            $table->timestamp('starts_at')->nullable()->after('generated_by');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->json('report')->nullable()->after('ends_at');
            $table->index(['generated_by', 'starts_at']);
        });

        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('position');
            $table->foreignId('rotation_category_id')->nullable()->after('scheduled_at')->constrained()->nullOnDelete();
            $table->boolean('duration_estimated')->default(false)->after('rotation_category_id');
        });

        // ── Listener analytics ────────────────────────────────────────────────
        Schema::create('listener_snapshots', function (Blueprint $table) {
            $table->id();
            $table->timestamp('sampled_at')->index();
            $table->unsignedInteger('listeners');
            $table->string('source', 20); // icecast, shoutcast, json, azuracast…
        });

        Schema::create('listener_hourly', function (Blueprint $table) {
            $table->id();
            $table->timestamp('hour')->unique();
            $table->unsignedInteger('samples');
            $table->decimal('avg_listeners', 10, 2);
            $table->unsignedInteger('peak_listeners');
            $table->decimal('listener_minutes', 14, 2); // sum of listeners × sample interval
        });

        Schema::create('listener_geo', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('country_code', 2)->nullable();
            $table->string('city', 120)->nullable();
            $table->unsignedInteger('samples')->default(0);         // how many samples included this location
            $table->unsignedInteger('listener_samples')->default(0); // listeners summed over samples
            $table->unsignedBigInteger('connected_seconds')->default(0);
            $table->unsignedInteger('sessions')->default(0);         // distinct connections first seen that day
            $table->unique(['day', 'country_code', 'city']);
        });

        Schema::table('stream_settings', function (Blueprint $table) {
            $table->string('icecast_admin_url')->nullable()->after('request_driver_error');
            $table->string('icecast_admin_user', 100)->nullable()->after('icecast_admin_url');
            $table->text('icecast_admin_password')->nullable()->after('icecast_admin_user'); // encrypted
            $table->string('icecast_mount', 100)->nullable()->after('icecast_admin_password');
        });

        $now = now();
        foreach (['automation.manage' => 'Radio automation (rotacija, šabloni, generisanje plejlista)', 'analytics.listeners' => 'Analitika slušanosti'] as $name => $label) {
            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert(['name' => $name, 'label' => $label, 'group' => 'music', 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $perms = DB::table('permissions')->whereIn('name', ['automation.manage', 'analytics.listeners'])->pluck('id', 'name');
        foreach (DB::table('roles')->whereIn('name', ['super_admin', 'administrator'])->pluck('id') as $roleId) {
            foreach ($perms as $pid) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $pid, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('stream_settings', fn (Blueprint $t) => $t->dropColumn(['icecast_admin_url', 'icecast_admin_user', 'icecast_admin_password', 'icecast_mount']));
        Schema::dropIfExists('listener_geo');
        Schema::dropIfExists('listener_hourly');
        Schema::dropIfExists('listener_snapshots');
        Schema::table('playlist_tracks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('rotation_category_id');
            $t->dropColumn(['scheduled_at', 'duration_estimated']);
        });
        Schema::table('playlists', function (Blueprint $t) {
            $t->dropIndex(['generated_by', 'starts_at']);
            $t->dropColumn(['is_fallback', 'generated_by', 'starts_at', 'ends_at', 'report']);
        });
        Schema::dropIfExists('rotation_schedule');
        Schema::dropIfExists('rotation_clocks');
        Schema::dropIfExists('rotation_categories');
        DB::table('permissions')->whereIn('name', ['automation.manage', 'analytics.listeners'])->delete();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2.3.0 – music library (internal ID EXYU-TRACK-000001, audio file reference, sync status with the streaming system),
 * rotation shares in percent, jingles/station IDs in generated schedules, and the single active streaming provider.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracks', function (Blueprint $table) {
            $table->string('code', 24)->nullable()->unique()->after('id');
            $table->string('audio_path', 500)->nullable()->after('external_id');   // path/reference of the file on the streaming server
            $table->string('audio_status', 20)->default('none')->after('audio_path'); // none, linked, available, missing
            $table->string('sync_status', 20)->default('not_synced')->after('audio_status'); // not_synced, synced, changed, error
            $table->timestamp('synced_at')->nullable()->after('sync_status');
            $table->string('sync_error', 500)->nullable()->after('synced_at');
            $table->index('sync_status');
        });
        foreach (DB::table('tracks')->select('id', 'external_id')->orderBy('id')->cursor() as $t) {
            DB::table('tracks')->where('id', $t->id)->update(['code' => sprintf('EXYU-TRACK-%06d', $t->id), 'audio_status' => $t->external_id ? 'linked' : 'none']);
        }

        Schema::table('rotation_categories', function (Blueprint $table) {
            $table->unsignedTinyInteger('share_percent')->nullable()->after('color');
        });
        Schema::table('rotation_clocks', function (Blueprint $table) {
            $table->string('mode', 10)->default('slots')->after('name'); // slots = fixed order, percent = built from category shares
            $table->unsignedTinyInteger('jingle_every')->nullable()->after('slots'); // a jingle after every N songs
            $table->boolean('station_id_at_top')->default(false)->after('jingle_every'); // station ID at the start of the hour
        });

        Schema::create('jingles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20)->default('jingle'); // jingle, station_id, sweeper, promo
            $table->string('audio_path', 500)->nullable();
            $table->string('external_id', 120)->nullable();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_enabled']);
        });

        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->foreignId('jingle_id')->nullable()->after('track_id')->constrained()->nullOnDelete();
        });
        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->unsignedBigInteger('track_id')->nullable()->change();
        });

        Schema::table('stream_settings', function (Blueprint $table) {
            $table->string('provider', 20)->default('none')->after('is_enabled'); // none, azuracast, shoutcast
            $table->json('provider_info')->nullable()->after('provider');          // last AutoDJ/station info read from the provider
            $table->timestamp('provider_synced_at')->nullable()->after('provider_info');
            $table->json('provider_sync_report')->nullable()->after('provider_synced_at');
        });
        // Existing installations: derive the provider from what was configured before.
        $s = DB::table('stream_settings')->first();
        if ($s) {
            $provider = $s->request_driver === 'azuracast' ? 'azuracast' : (in_array($s->stream_type, ['shoutcast_v1', 'shoutcast_v2'], true) && $s->stream_url ? 'shoutcast' : 'none');
            DB::table('stream_settings')->where('id', $s->id)->update(['provider' => $provider]);
        }
    }

    public function down(): void
    {
        Schema::table('stream_settings', fn (Blueprint $t) => $t->dropColumn(['provider', 'provider_info', 'provider_synced_at', 'provider_sync_report']));
        Schema::table('playlist_tracks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('jingle_id');
        });
        Schema::dropIfExists('jingles');
        Schema::table('rotation_clocks', fn (Blueprint $t) => $t->dropColumn(['mode', 'jingle_every', 'station_id_at_top']));
        Schema::table('rotation_categories', fn (Blueprint $t) => $t->dropColumn('share_percent'));
        Schema::table('tracks', function (Blueprint $t) {
            $t->dropIndex(['sync_status']);
            $t->dropUnique(['code']);
            $t->dropColumn(['code', 'audio_path', 'audio_status', 'sync_status', 'synced_at', 'sync_error']);
        });
    }
};

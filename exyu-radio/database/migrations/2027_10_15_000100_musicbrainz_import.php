<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.1 – import of the encyclopedia from MusicBrainz (open data, CC0). Additive only:
 * a MusicBrainz ID on artists, albums, tracks and labels, the origin of catalogue tracks and the import queue.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['artists', 'albums', 'tracks', 'labels'] as $t) {
            if (! Schema::hasColumn($t, 'musicbrainz_id')) {
                Schema::table($t, fn (Blueprint $b) => $b->string('musicbrainz_id', 36)->nullable()->index());
            }
        }
        if (! Schema::hasColumn('tracks', 'origin')) {
            Schema::table('tracks', fn (Blueprint $b) => $b->string('origin', 20)->nullable()->index()); // null = library, musicbrainz = catalogue entry
        }
        if (! Schema::hasTable('encyclopedia_import_items')) {
            Schema::create('encyclopedia_import_items', function (Blueprint $table) {
                $table->id();
                $table->string('source', 20)->default('musicbrainz');
                $table->string('type', 20);                    // match, search, artist, albums, release_group
                $table->string('external_id', 191);
                $table->string('label', 255)->nullable();      // name for the admin list
                $table->unsignedSmallInteger('priority')->default(50);
                $table->string('status', 12)->default('pending')->index(); // pending, done, error, skipped
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('error', 500)->nullable();
                $table->json('result')->nullable();
                $table->timestamp('done_at')->nullable();
                $table->timestamps();
                $table->unique(['source', 'type', 'external_id']);
                $table->index(['status', 'priority', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('encyclopedia_import_items');
        if (Schema::hasColumn('tracks', 'origin')) {
            Schema::table('tracks', fn (Blueprint $b) => $b->dropColumn('origin'));
        }
        foreach (['artists', 'albums', 'tracks', 'labels'] as $t) {
            if (Schema::hasColumn($t, 'musicbrainz_id')) {
                Schema::table($t, function (Blueprint $b) use ($t) {
                    $b->dropIndex(['musicbrainz_id']);
                    $b->dropColumn('musicbrainz_id');
                });
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.5 – details of songs and albums for listeners.
 *
 * Non-destructive: only NEW tables and NEW nullable columns. No existing column is changed,
 * renamed or removed and no existing row is modified.
 *
 *  - albums.type:            album, ep, single, compilation, live, soundtrack (from MusicBrainz);
 *  - tracks.work_mbid:       the MusicBrainz "work" (the composition) – used to find other recordings (covers);
 *  - album_track:            on which OTHER releases (compilations, festival records, reissues) a song also appears;
 *  - encyclopedia_facts:     short facts about a song or album, each with its source (MusicBrainz, Wikidata or an editor).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->index();
        });
        Schema::table('tracks', function (Blueprint $table) {
            $table->string('work_mbid', 36)->nullable()->index();
        });
        Schema::create('album_track', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->nullable();
            $table->unsignedTinyInteger('disc')->nullable();
            $table->timestamps();
            $table->unique(['album_id', 'track_id']);
            $table->index('track_id');
        });
        Schema::create('encyclopedia_facts', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');                              // track or album
            $table->string('kind', 30)->index();                    // covers, award, nomination, festival, releases, recorded_at, producer, editor
            $table->json('body');                                   // per locale
            $table->string('source_url', 500)->nullable();
            $table->string('source_title', 255)->nullable();
            $table->string('origin', 20)->default('editor');        // musicbrainz, wikidata, editor
            $table->string('dedupe_key', 191)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encyclopedia_facts');
        Schema::dropIfExists('album_track');
        Schema::table('tracks', fn (Blueprint $t) => $t->dropColumn('work_mbid'));
        Schema::table('albums', fn (Blueprint $t) => $t->dropColumn('type'));
    }
};

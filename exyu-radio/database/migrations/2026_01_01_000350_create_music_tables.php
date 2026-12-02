<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('slug', 170)->unique();
            $table->json('bio')->nullable();
            $table->string('country', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedSmallInteger('active_from')->nullable();
            $table->unsignedSmallInteger('active_to')->nullable();
            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('website')->nullable();
            $table->timestamps();
        });

        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200)->index();
            $table->string('slug', 220)->unique();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            $table->string('label', 120)->nullable();
            $table->foreignId('genre_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('genre_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200)->index();
            $table->string('slug', 220)->unique();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('match_key', 191)->index();
            $table->boolean('is_votable')->default(false)->index();
            $table->unsignedInteger('play_count')->default(0);
            $table->timestamp('last_played_at')->nullable();
            $table->timestamps();
        });

        Schema::create('track_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->nullable()->constrained()->nullOnDelete();
            $table->string('raw_title', 300);
            $table->string('artist_name', 150)->nullable();
            $table->string('track_title', 200)->nullable();
            $table->string('source', 20)->default('stream');
            $table->unsignedInteger('listeners')->nullable();
            $table->timestamp('played_at')->index();
            $table->timestamps();
        });

        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('type', 20)->default('rotation');
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('playlist_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['playlist_id', 'position']);
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->string('voter_hash', 64);
            $table->string('ip_hash', 64)->index();
            $table->string('period_week', 10)->index();
            $table->string('period_month', 7)->index();
            $table->timestamp('created_at')->nullable();
            $table->unique(['track_id', 'voter_hash', 'period_week']);
        });

        Schema::create('chart_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('period_type', 10);
            $table->string('period_key', 10);
            $table->unsignedInteger('total_votes')->default(0);
            $table->timestamps();
            $table->unique(['period_type', 'period_key']);
        });

        Schema::create('chart_snapshot_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chart_snapshot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label', 300);
            $table->unsignedInteger('position');
            $table->unsignedInteger('votes');
            $table->unsignedInteger('previous_position')->nullable();
        });

        Schema::create('stream_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->string('stream_type', 20)->default('icecast');
            $table->string('stream_url')->nullable();
            $table->string('fallback_stream_url')->nullable();
            $table->string('metadata_url')->nullable();
            $table->string('stream_format', 10)->nullable();
            $table->unsignedInteger('bitrate')->nullable();
            $table->string('next_track_source', 20)->default('none');
            $table->foreignId('active_playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
            $table->string('automation_token_hash', 64)->nullable();
            $table->json('automation_next')->nullable();
            $table->string('status', 20)->default('not_configured');
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_error')->nullable();
            $table->string('current_title', 300)->nullable();
            $table->unsignedInteger('current_listeners')->nullable();
            $table->unsignedInteger('peak_listeners')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['stream_settings', 'chart_snapshot_entries', 'chart_snapshots', 'votes', 'playlist_tracks', 'playlists', 'track_history', 'tracks', 'albums', 'artists', 'genres'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 of CMS 2.0: ExYu Music Encyclopedia + Retro Music Features.
 * All tables start empty – content is entered by editors (no generated or sample data).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Encyclopedia ───────────────────────────────────────────────────────
        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('country', 80)->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->timestamps();
            $table->unique(['name', 'country']);
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->string('kind', 10)->default('band')->after('slug'); // band | solo
            $table->foreignId('origin_place_id')->nullable()->after('city')->constrained('places')->nullOnDelete();
        });

        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('slug', 170)->unique();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->unsignedSmallInteger('defunct_year')->nullable();
            $table->string('website')->nullable();
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('description')->nullable();
            $table->timestamps();
        });

        Schema::table('albums', function (Blueprint $table) {
            $table->foreignId('label_id')->nullable()->after('label')->constrained('labels')->nullOnDelete();
            $table->string('catalog_no', 60)->nullable()->after('label_id');
            $table->string('format', 30)->nullable()->after('catalog_no');
        });

        Schema::create('artist_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('band_id')->constrained('artists')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('artists')->cascadeOnDelete();
            $table->string('role', 120)->nullable();
            $table->unsignedSmallInteger('from_year')->nullable();
            $table->unsignedSmallInteger('to_year')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['band_id', 'sort_order']);
            $table->index('member_id');
        });

        Schema::create('festivals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('slug', 170)->unique();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->foreignId('place_id')->nullable()->constrained('places')->nullOnDelete();
            $table->unsignedSmallInteger('first_year')->nullable();
            $table->unsignedSmallInteger('last_year')->nullable();
            $table->string('website')->nullable();
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('description')->nullable();
            $table->timestamps();
        });

        Schema::create('festival_editions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->date('starts_on')->nullable();
            $table->string('venue', 150)->nullable();
            $table->foreignId('poster_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('notes')->nullable();
            $table->timestamps();
            $table->unique(['festival_id', 'year']);
        });

        Schema::create('festival_performances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->nullable()->constrained()->nullOnDelete();
            $table->string('song_title', 200)->nullable();
            $table->unsignedTinyInteger('placement')->nullable();
            $table->string('award', 150)->nullable();
            $table->timestamps();
            $table->index('artist_id');
        });

        Schema::create('historical_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('event_year')->index();
            $table->unsignedTinyInteger('event_month')->nullable();
            $table->unsignedTinyInteger('event_day')->nullable();
            $table->json('title');
            $table->json('body')->nullable();
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('album_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('festival_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('place_id')->nullable()->constrained('places')->nullOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('source', 255)->nullable();
            $table->string('source_url')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
            $table->index(['event_month', 'event_day']);
        });

        // ── Retro features ─────────────────────────────────────────────────────
        Schema::create('songs_of_day', function (Blueprint $table) {
            $table->id();
            $table->date('day')->unique();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->json('note')->nullable();
            $table->boolean('is_auto')->default(false);
            $table->foreignId('chosen_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('archive_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 12)->index(); // cover | poster | photo | ticket
            $table->json('title');
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('album_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('festival_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->string('source', 255)->nullable();
            $table->string('copyright', 255)->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug', 170)->unique();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('decade')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->json('question');
            $table->json('options');      // per locale: answers, one per line
            $table->unsignedTinyInteger('correct'); // 1-based index of the correct answer
            $table->json('explanation')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('total');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // ── Permissions ────────────────────────────────────────────────────────
        $now = now();
        foreach (['encyclopedia.manage' => 'Muzička enciklopedija (izdavači, festivali, članovi, događaji, mesta)', 'retro.manage' => 'Retro funkcije (pesma dana, kvizovi, retro arhiva)'] as $name => $label) {
            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert(['name' => $name, 'label' => $label, 'group' => 'content', 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $perms = DB::table('permissions')->whereIn('name', ['encyclopedia.manage', 'retro.manage'])->pluck('id');
        foreach (DB::table('roles')->whereIn('name', ['super_admin', 'administrator', 'editor'])->pluck('id') as $roleId) {
            foreach ($perms as $pid) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $pid, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        foreach (['quiz_attempts', 'quiz_questions', 'quizzes', 'archive_items', 'songs_of_day', 'historical_events', 'festival_performances', 'festival_editions', 'festivals', 'artist_members'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('albums', function (Blueprint $table) {
            $table->dropConstrainedForeignId('label_id');
            $table->dropColumn(['catalog_no', 'format']);
        });
        Schema::dropIfExists('labels');
        Schema::table('artists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('origin_place_id');
            $table->dropColumn('kind');
        });
        Schema::dropIfExists('places');
        DB::table('permissions')->whereIn('name', ['encyclopedia.manage', 'retro.manage'])->delete();
    }
};

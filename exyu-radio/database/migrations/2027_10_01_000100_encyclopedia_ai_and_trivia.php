<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.0 – Encyclopedia editor (AI) and the "Ex-Yu Muzičke Zanimljivosti" agent.
 *
 * Non-destructive: only NEW tables and NEW nullable columns. No existing column is changed,
 * renamed or removed and no existing row is modified.
 *
 *  - encyclopedia_sources:      a source (URL) for each important fact of an encyclopedia entry;
 *  - encyclopedia_suggestions:  AI proposals (new entries, missing fields, duplicates) that wait for an editor;
 *  - media_references:          photos whose usage rights are unclear – ONLY a link and credit, never a copy;
 *  - video_embeds:              official video embeds (YouTube …) checked through oEmbed – never downloaded;
 *  - article_entities:          which encyclopedia entries an article is about (internal links, related content);
 *  - new nullable fields on artists / albums / tracks / labels / festivals.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artists', function (Blueprint $table) {
            $table->unsignedSmallInteger('birth_year')->nullable()->after('active_to'); // year only, when the exact date is not confirmed
            $table->date('birth_date')->nullable()->after('birth_year');
            $table->string('birth_place', 150)->nullable()->after('birth_date');
            $table->unsignedSmallInteger('death_year')->nullable()->after('birth_place');
            $table->date('death_date')->nullable()->after('death_year');
            $table->string('roles', 255)->nullable()->after('kind');          // singer, female_singer, composer, lyricist, …
            $table->json('awards')->nullable()->after('bio');                // per locale, one per line
            $table->json('trivia')->nullable()->after('awards');             // per locale, one per line
            $table->json('top_songs')->nullable()->after('trivia');          // [{title, year}]
            $table->json('verified_fields')->nullable();                     // fields confirmed by an editor – the AI never overwrites them
            $table->unsignedTinyInteger('completeness')->default(0)->index();
            $table->timestamp('researched_at')->nullable();
        });
        Schema::table('albums', function (Blueprint $table) {
            $table->json('verified_fields')->nullable();
            $table->unsignedTinyInteger('completeness')->default(0)->index();
            $table->timestamp('researched_at')->nullable();
        });
        Schema::table('tracks', function (Blueprint $table) {
            $table->string('composer', 255)->nullable();
            $table->string('lyricist', 255)->nullable();
            $table->string('arranger', 255)->nullable();
            $table->json('verified_fields')->nullable();
        });
        foreach (['labels', 'festivals'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->json('verified_fields')->nullable();
                $table->timestamp('researched_at')->nullable();
            });
        }

        Schema::create('encyclopedia_sources', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');                                  // artist, album, track, label, festival, historical event
            $table->string('field', 60)->nullable();                    // which fact (null = the entry in general)
            $table->string('url', 500);
            $table->string('title', 255)->nullable();
            $table->string('domain', 120)->index();
            $table->unsignedTinyInteger('reliability')->default(50);    // 0–100 (trusted domain list, blocked domains)
            $table->string('origin', 20)->default('ai');                // ai, editor
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id', 'field']);
        });

        Schema::create('encyclopedia_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->index();                        // new_entity, fill_fields, duplicate
            $table->string('entity_type', 20)->index();                 // artist, album, label, festival
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('name', 200);
            $table->string('dedupe_key', 191)->index();
            $table->json('payload')->nullable();                        // proposed values, each with its sources and verification
            $table->json('conflicts')->nullable();                      // values different from what is already in the entry
            $table->json('sources')->nullable();
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->string('status', 20)->default('pending')->index();  // pending, applied, rejected
            $table->string('origin', 20)->default('encyclopedia');      // encyclopedia, trivia, editor
            $table->foreignId('ai_draft_id')->nullable()->constrained('ai_drafts')->nullOnDelete();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->json('applied')->nullable();                        // what was written to the encyclopedia
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('media_references', function (Blueprint $table) {
            $table->id();
            $table->string('page_url', 500);                            // where the photo is published (we only link to it)
            $table->string('source', 40);                               // commons, archive, …
            $table->string('title', 255)->nullable();
            $table->string('author', 255)->nullable();
            $table->string('license', 120)->nullable();
            $table->string('rights', 20)->default('unclear');           // unclear, restricted
            $table->string('description', 500)->nullable();
            $table->string('subject', 300)->nullable();                 // what the photo should show
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('owner');                            // ai_draft / article
            $table->timestamps();
        });

        Schema::create('video_embeds', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);                             // youtube, vimeo
            $table->string('video_id', 40);
            $table->string('url', 500);
            $table->string('title', 255)->nullable();
            $table->string('channel', 150)->nullable();
            $table->boolean('is_official')->default(false);
            $table->string('status', 20)->default('verified');          // verified, unavailable
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('owner');
            $table->timestamps();
            $table->index(['provider', 'video_id']);
        });

        Schema::create('article_entities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 20);                          // artist, album, track
            $table->unsignedBigInteger('entity_id');
            $table->timestamps();
            $table->unique(['article_id', 'entity_type', 'entity_id']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        foreach (['article_entities', 'video_embeds', 'media_references', 'encyclopedia_suggestions', 'encyclopedia_sources'] as $t) {
            Schema::dropIfExists($t);
        }
        foreach (['labels', 'festivals'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn(['verified_fields', 'researched_at']));
        }
        Schema::table('tracks', fn (Blueprint $table) => $table->dropColumn(['composer', 'lyricist', 'arranger', 'verified_fields']));
        Schema::table('albums', function (Blueprint $table) {
            $table->dropIndex(['completeness']);
            $table->dropColumn(['verified_fields', 'completeness', 'researched_at']);
        });
        Schema::table('artists', function (Blueprint $table) {
            $table->dropIndex(['completeness']);
            $table->dropColumn(['birth_year', 'birth_date', 'birth_place', 'death_year', 'death_date', 'roles', 'awards', 'trivia', 'top_songs', 'verified_fields', 'completeness', 'researched_at']);
        });
    }
};

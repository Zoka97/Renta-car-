<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Themes (registry; files live in /themes/<slug>) ----------
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('version', 20);
            $table->string('author', 120)->nullable();
            $table->text('description')->nullable();
            $table->json('manifest')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_builtin')->default(false);
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('theme_events', function (Blueprint $table) {
            $table->id();
            $table->string('theme_slug', 60)->index();
            $table->string('action', 30); // installed, updated, activated, deactivated, reverted, removed, settings
            $table->string('from_slug', 60)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // ---------- AI agents ----------
        Schema::create('ai_agents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique(); // historian, moderator
            $table->string('name', 120);
            $table->boolean('is_enabled')->default(false);
            $table->string('mode', 20)->default('manual'); // manual, semi, auto
            $table->string('model', 60)->nullable(); // null = global default
            $table->json('config')->nullable();
            $table->json('notifications')->nullable();
            $table->unsignedInteger('daily_request_limit')->default(50);
            $table->decimal('monthly_budget_usd', 10, 2)->default(10);
            $table->timestamp('killed_at')->nullable();
            $table->foreignId('killed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->string('agent', 40)->index();
            $table->string('task', 60);
            $table->string('status', 20)->index(); // running, success, failed, blocked, skipped
            $table->nullableMorphs('subject');
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedSmallInteger('web_searches')->default(0);
            $table->decimal('cost_usd', 10, 5)->default(0);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('summary', 500)->nullable();
            $table->text('error')->nullable();
            $table->json('transcript')->nullable(); // prompt / response excerpts (conversation history)
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['agent', 'created_at']);
        });

        Schema::create('ai_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('agent', 40)->index();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->morphs('subject');
            $table->string('category', 30)->nullable(); // safe, insult, hate, threat, spam, ad, inappropriate, unclear, match, not_found ...
            $table->string('decision', 30); // approve, reject, escalate, queue, not_found, unavailable, duplicate, limit
            $table->decimal('confidence', 4, 3)->nullable();
            $table->string('reason', 500);
            $table->string('mode', 20);
            $table->string('source', 20)->default('rules'); // rules, ai, rules+ai
            $table->boolean('applied')->default(false);
            $table->string('previous_status', 30)->nullable();
            $table->json('payload')->nullable();
            $table->string('override_decision', 30)->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overridden_at')->nullable();
            $table->string('override_note', 500)->nullable();
            $table->timestamps();
            $table->index(['decision', 'applied']);
        });

        Schema::create('ai_topics', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('topic_key', 191)->unique(); // normalised title for de-duplication
            $table->string('category', 60)->nullable();
            $table->text('angle')->nullable();
            $table->string('status', 20)->default('suggested')->index(); // suggested, in_progress, drafted, used, rejected
            $table->string('origin', 20)->default('ai'); // ai, manual
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index(); // article, fact, social
            $table->foreignId('ai_topic_id')->nullable()->constrained('ai_topics')->nullOnDelete();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->string('status', 30)->default('pending_approval')->index(); // pending_approval, needs_sources, approved, published, rejected
            $table->json('content'); // per locale: title, subtitle, excerpt, body, seo_title, seo_description, social
            $table->json('sources')->nullable(); // [{url,title,cited_text}] - only URLs actually returned by web search
            $table->json('claims')->nullable(); // [{text, sources[], verified}]
            $table->json('related')->nullable(); // artists/albums/tracks (+ matched archive ids)
            $table->unsignedTinyInteger('confidence')->default(0); // 0-100
            $table->text('uncertain')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->nullableMorphs('published');
            $table->timestamps();
        });

        // ---------- Music request queue (handled by the Music Request Scheduler) ----------
        Schema::create('request_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('music_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('priority')->default(0)->index();
            $table->string('status', 20)->default('queued')->index(); // queued, ready, sent, confirmed, played, failed, cancelled, expired
            $table->string('driver', 30)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('external_id', 120)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamp('not_before')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('played_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('tracks', function (Blueprint $table) {
            $table->string('broadcast_rights', 20)->default('unknown')->after('is_votable'); // cleared, restricted, unknown
            $table->boolean('is_requestable')->default(true)->after('broadcast_rights');
            $table->date('rights_expires_at')->nullable()->after('is_requestable');
            $table->text('aliases')->nullable()->after('rights_expires_at'); // alternative titles, one per line
            $table->string('external_id', 120)->nullable()->after('aliases'); // ID in the playout / streaming system
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->text('aliases')->nullable()->after('website');
        });

        Schema::table('music_requests', function (Blueprint $table) {
            $table->string('processing_status', 20)->default('received')->after('status')->index();
            $table->string('reply_key', 30)->nullable()->after('processing_status');
            $table->decimal('match_score', 4, 3)->nullable()->after('reply_key');
            $table->string('public_token', 40)->nullable()->unique()->after('match_score');
        });

        Schema::table('stream_settings', function (Blueprint $table) {
            $table->string('request_driver', 30)->default('none')->after('automation_next'); // none, automation_pull, azuracast
            $table->string('request_api_url', 255)->nullable()->after('request_driver');
            $table->string('request_station', 60)->nullable()->after('request_api_url');
            $table->text('request_api_key')->nullable()->after('request_station'); // encrypted
            $table->timestamp('request_driver_checked_at')->nullable()->after('request_api_key');
            $table->string('request_driver_status', 20)->nullable()->after('request_driver_checked_at');
            $table->string('request_driver_error', 500)->nullable()->after('request_driver_status');
        });
    }

    public function down(): void
    {
        Schema::table('stream_settings', fn (Blueprint $t) => $t->dropColumn(['request_driver', 'request_api_url', 'request_station', 'request_api_key', 'request_driver_checked_at', 'request_driver_status', 'request_driver_error']));
        Schema::table('music_requests', function (Blueprint $t) {
            $t->dropUnique(['public_token']);
            $t->dropIndex(['processing_status']);
            $t->dropColumn(['processing_status', 'reply_key', 'match_score', 'public_token']);
        });
        Schema::table('artists', fn (Blueprint $t) => $t->dropColumn('aliases'));
        Schema::table('tracks', fn (Blueprint $t) => $t->dropColumn(['broadcast_rights', 'is_requestable', 'rights_expires_at', 'aliases', 'external_id']));
        foreach (['request_queue', 'ai_drafts', 'ai_topics', 'ai_decisions', 'ai_runs', 'ai_agents', 'theme_events', 'themes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

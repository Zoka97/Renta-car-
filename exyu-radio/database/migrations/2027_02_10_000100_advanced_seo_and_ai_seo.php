<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5 of CMS 2.0: Advanced SEO (content audits with a score, broken link checks, duplicates,
 * Google Search Console data, weekly reports) and the third AI agent – AI SEO & Website Manager –
 * whose output is always a suggestion that a person applies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_audits', function (Blueprint $table) {
            $table->id();
            $table->morphs('auditable');
            $table->string('locale', 5);
            $table->unsignedTinyInteger('score');
            $table->json('issues');
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('internal_links')->default(0);
            $table->timestamp('checked_at');
            $table->unique(['auditable_type', 'auditable_id', 'locale']);
            $table->index('score');
        });

        Schema::create('link_checks', function (Blueprint $table) {
            $table->id();
            $table->char('url_hash', 40)->unique();
            $table->text('url');
            $table->boolean('is_internal')->default(false);
            $table->json('sources');                         // [{type,id,locale,title}] where the link appears
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('result', 12)->default('pending'); // pending, ok, broken, unverified (401/403/429 – site blocks checkers)
            $table->string('error', 300)->nullable();
            $table->unsignedSmallInteger('fail_count')->default(0);
            $table->boolean('is_ignored')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
            $table->index(['result', 'checked_at']);
        });

        Schema::create('search_console_stats', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->char('row_hash', 40)->unique();            // date + page + query
            $table->string('page', 700);
            $table->string('query', 500);
            $table->unsignedInteger('clicks');
            $table->unsignedInteger('impressions');
            $table->decimal('ctr', 7, 4);
            $table->decimal('position', 7, 2);
            $table->index('date');
        });

        Schema::create('seo_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);                         // meta, alt, duplicate
            $table->nullableMorphs('subject');
            $table->string('locale', 5)->nullable();
            $table->json('payload');
            $table->string('status', 12)->default('pending');   // pending, applied, dismissed
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['kind', 'status']);
        });

        Schema::create('seo_reports', function (Blueprint $table) {
            $table->id();
            $table->date('period_start');
            $table->date('period_end');
            $table->json('data');
            $table->text('ai_summary')->nullable();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_reports');
        Schema::dropIfExists('seo_suggestions');
        Schema::dropIfExists('search_console_stats');
        Schema::dropIfExists('link_checks');
        Schema::dropIfExists('seo_audits');
    }
};

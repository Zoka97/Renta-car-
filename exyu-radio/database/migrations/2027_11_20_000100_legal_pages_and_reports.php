<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 2.7.7: legal pages (system keys), consent date for listener accounts, listener content reports. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pages', 'system_key')) {
            Schema::table('pages', function (Blueprint $t) {
                $t->string('system_key', 40)->nullable()->unique()->after('is_system');
            });
        }
        if (! Schema::hasColumn('listeners', 'terms_accepted_at')) {
            Schema::table('listeners', function (Blueprint $t) {
                $t->timestamp('terms_accepted_at')->nullable();
            });
        }
        if (! Schema::hasTable('content_reports')) {
            Schema::create('content_reports', function (Blueprint $t) {
                $t->id();
                $t->morphs('reportable');
                $t->string('reason', 30);
                $t->text('details')->nullable();
                $t->string('email', 191)->nullable();
                $t->foreignId('listener_id')->nullable()->constrained('listeners')->nullOnDelete();
                $t->string('ip_hash', 64)->nullable();
                $t->string('status', 20)->default('open')->index();
                $t->string('resolution', 500)->nullable();
                $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('handled_at')->nullable();
                $t->timestamps();
            });
        }
        // Legal pages: new ones are created, untouched starter texts from the installation are replaced (a revision is kept).
        if (Schema::hasTable('pages')) {
            app(\App\Services\Legal\LegalPages::class)->install();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reports');
        if (Schema::hasColumn('listeners', 'terms_accepted_at')) {
            Schema::table('listeners', fn (Blueprint $t) => $t->dropColumn('terms_accepted_at'));
        }
        if (Schema::hasColumn('pages', 'system_key')) {
            Schema::table('pages', function (Blueprint $t) {
                $t->dropUnique(['system_key']);
                $t->dropColumn('system_key');
            });
        }
    }
};

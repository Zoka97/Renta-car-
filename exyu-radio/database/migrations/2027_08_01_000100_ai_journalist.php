<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.4.1 – AI music journalist: drafts know which agent made them and carry the SEO package and the
 * quality report; media files get usage rights (a photo may be used only with confirmed rights).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_drafts', function (Blueprint $table) {
            $table->string('agent', 20)->default('historian')->after('id');
            $table->string('category', 30)->nullable()->after('type');
            $table->json('seo')->nullable()->after('related');     // slug, keywords, category, photo suggestion, alt, internal links
            $table->json('quality')->nullable()->after('seo');     // quality checks report
            $table->timestamp('checked_at')->nullable()->after('quality');
            $table->index(['agent', 'status']);
        });
        Schema::table('media', function (Blueprint $table) {
            $table->string('license', 20)->nullable()->after('caption');   // own, licensed, cc, public_domain, press, unknown
            $table->string('credit', 255)->nullable()->after('license');
            $table->string('source_url', 500)->nullable()->after('credit');
            $table->boolean('rights_confirmed')->default(false)->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('media', fn (Blueprint $t) => $t->dropColumn(['license', 'credit', 'source_url', 'rights_confirmed']));
        Schema::table('ai_drafts', function (Blueprint $t) {
            $t->dropIndex(['agent', 'status']);
            $t->dropColumn(['agent', 'category', 'seo', 'quality', 'checked_at']);
        });
    }
};

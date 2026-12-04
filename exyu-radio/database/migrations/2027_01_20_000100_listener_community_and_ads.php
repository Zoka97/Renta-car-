<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 of CMS 2.0: Listener Community (listener accounts separate from admin users, favourites, comments,
 * account-linked messages/dedications/requests/votes, newsletter campaigns) and advertising additions
 * (budget with price model, sponsorships of site sections).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listeners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('bio', 500)->nullable();
            $table->string('locale', 5)->default('sr');
            $table->boolean('is_public')->default(false); // public profile page
            $table->boolean('is_banned')->default(false);
            $table->string('ban_reason', 255)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('listener_password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('listener_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listener_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['listener_id', 'track_id']);
            $table->index('track_id');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->morphs('commentable');
            $table->foreignId('listener_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->string('status', 12)->default('pending')->index(); // pending | approved | rejected
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason')->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::table('articles', fn (Blueprint $table) => $table->boolean('comments_open')->default(true));

        foreach (['listener_messages', 'music_requests'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->foreignId('listener_id')->nullable()->after('id')->constrained()->nullOnDelete());
        }
        Schema::table('votes', fn (Blueprint $table) => $table->foreignId('listener_id')->nullable()->after('track_id')->constrained()->nullOnDelete());

        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 200);
            $table->string('preheader', 200)->nullable();
            $table->longText('body');
            $table->string('locale', 5)->nullable(); // null = all subscribers
            $table->string('status', 12)->default('draft')->index(); // draft | scheduled | sending | sent | failed
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedBigInteger('last_subscriber_id')->default(0); // resumable batching
            $table->text('last_error')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ── Advertising additions ─────────────────────────────────────────────
        Schema::table('advertisements', function (Blueprint $table) {
            $table->string('price_model', 8)->nullable()->after('max_clicks'); // cpm | cpc | flat
            $table->decimal('price', 10, 2)->nullable()->after('price_model');
            $table->decimal('budget', 12, 2)->nullable()->after('price');
        });

        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertiser_id')->constrained()->cascadeOnDelete();
            $table->string('target', 40);                 // e.g. "category:5", "page:3", "section:chart"
            $table->json('label')->nullable();             // "Rubriku podržava" per locale
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('target_url')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('impressions_count')->default(0);
            $table->unsignedInteger('clicks_count')->default(0);
            $table->timestamps();
            $table->index(['target', 'is_active']);
        });

        $now = now();
        $perms = ['community.manage' => ['Nalozi slušalaca i zajednica', 'listeners'], 'comments.moderate' => ['Moderacija komentara', 'listeners'], 'newsletter.send' => ['Newsletter kampanje (slanje)', 'listeners']];
        foreach ($perms as $name => [$label, $group]) {
            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert(['name' => $name, 'label' => $label, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $ids = DB::table('permissions')->whereIn('name', array_keys($perms))->pluck('id', 'name');
        $grant = ['super_admin' => array_keys($perms), 'administrator' => array_keys($perms), 'moderator' => ['comments.moderate']];
        foreach ($grant as $role => $names) {
            foreach (DB::table('roles')->where('name', $role)->pluck('id') as $roleId) {
                foreach ($names as $n) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $ids[$n], 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsorships');
        Schema::table('advertisements', fn (Blueprint $t) => $t->dropColumn(['price_model', 'price', 'budget']));
        Schema::dropIfExists('newsletter_campaigns');
        Schema::table('votes', fn (Blueprint $t) => $t->dropConstrainedForeignId('listener_id'));
        foreach (['listener_messages', 'music_requests'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropConstrainedForeignId('listener_id'));
        }
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn('comments_open'));
        Schema::dropIfExists('comments');
        Schema::dropIfExists('listener_favorites');
        Schema::dropIfExists('listener_password_resets');
        Schema::dropIfExists('listeners');
        DB::table('permissions')->whereIn('name', ['community.manage', 'comments.moderate', 'newsletter.send'])->delete();
    }
};

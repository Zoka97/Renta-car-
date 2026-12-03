<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** EXYU RADIO 1.3 – Premium Admin Control Center: preferences, saved filters, recent pages, notification rules, editorial workflow. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('admin_prefs')->nullable();
        });

        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('page', 60);
            $table->string('name', 80);
            $table->json('query');
            $table->timestamps();
            $table->index(['user_id', 'page']);
        });

        Schema::create('admin_recent_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('url', 500);
            $table->string('title', 160);
            $table->timestamp('visited_at');
            $table->unique(['user_id', 'url']);
        });

        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->string('priority', 10)->default('normal');
            $table->json('channels')->nullable();
            $table->json('role_ids')->nullable();
            $table->json('user_ids')->nullable();
            $table->timestamps();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->string('review_status', 20)->nullable()->index();
        });

        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->string('from_step', 20)->nullable();
            $table->string('to_step', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // New permissions for the editorial workflow and the notification center.
        $now = now();
        foreach ([
            ['articles.review', 'Radni tok – provera članaka', 'content'],
            ['articles.approve', 'Radni tok – odobravanje članaka', 'content'],
            ['notifications.manage', 'Pravila obaveštenja i radni tokovi', 'system'],
        ] as [$name, $label, $group]) {
            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert(['name' => $name, 'label' => $label, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $grant = ['super_admin' => ['articles.review', 'articles.approve', 'notifications.manage'], 'administrator' => ['articles.review', 'articles.approve', 'notifications.manage'], 'editor' => ['articles.review', 'articles.approve']];
        foreach ($grant as $role => $perms) {
            $roleId = DB::table('roles')->where('name', $role)->value('id');
            if (! $roleId) {
                continue;
            }
            foreach (DB::table('permissions')->whereIn('name', $perms)->pluck('id') as $pid) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $pid, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_transitions');
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn('review_status'));
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('admin_recent_pages');
        Schema::dropIfExists('saved_filters');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('admin_prefs'));
    }
};

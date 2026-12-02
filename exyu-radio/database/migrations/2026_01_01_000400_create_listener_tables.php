<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new')->index();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('listener_messages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('greeting');
            $table->string('name', 80);
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('dedicated_to', 120)->nullable();
            $table->text('message');
            $table->string('locale', 5)->default('sr');
            $table->string('status', 20)->default('pending');
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason')->nullable();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('music_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('artist_name', 150);
            $table->string('track_title', 150);
            $table->foreignId('track_id')->nullable()->constrained()->nullOnDelete();
            $table->string('dedicated_to', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 5)->default('sr');
            $table->string('status', 20)->default('pending');
            $table->boolean('is_fulfilled')->default(false)->index();
            $table->timestamp('fulfilled_at')->nullable();
            $table->foreignId('fulfilled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason')->nullable();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->morphs('moderatable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->string('note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name', 100)->nullable();
            $table->string('locale', 5)->default('sr');
            $table->string('status', 20)->default('pending')->index();
            $table->string('token', 64)->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'subscribers', 'moderation_logs', 'music_requests', 'listener_messages', 'contact_messages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

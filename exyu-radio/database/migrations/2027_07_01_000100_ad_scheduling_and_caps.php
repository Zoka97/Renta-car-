<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 2.4.0 – advertising: day/hour scheduling, per-visitor daily frequency cap and campaign alerts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->json('days')->nullable()->after('ends_at');                       // ISO weekdays 1–7, null = every day
            $table->unsignedTinyInteger('hour_from')->nullable()->after('days');     // 0–23, null = all day
            $table->unsignedTinyInteger('hour_to')->nullable()->after('hour_from');  // 1–24 (exclusive)
            $table->unsignedSmallInteger('max_per_visitor_day')->nullable()->after('max_clicks');
            $table->json('alerts_sent')->nullable()->after('budget');
        });
    }

    public function down(): void
    {
        Schema::table('advertisements', fn (Blueprint $t) => $t->dropColumn(['days', 'hour_from', 'hour_to', 'max_per_visitor_day', 'alerts_sent']));
    }
};

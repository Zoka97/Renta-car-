<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.6 – sign-in and registration of listeners with a Google account.
 * Non-destructive: only new nullable / defaulted columns; existing accounts are not changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listeners', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique();   // Google account ID ("sub")
            $table->boolean('has_password')->default(true);           // false: account created with Google, no own password yet
        });
    }

    public function down(): void
    {
        Schema::table('listeners', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'has_password']);
        });
    }
};

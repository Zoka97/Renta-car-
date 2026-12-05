<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.14: the homepage already has the magazine and the music facts ("Da li ste znali?") sections, so the
 * "Priče i zanimljivosti" section (type featured) is switched off – not deleted, it can be switched on again
 * in Admin → Početna strana.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('home_sections')) {
            DB::table('home_sections')->where('type', 'featured')->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('home_sections')) {
            DB::table('home_sections')->where('type', 'featured')->update(['is_active' => true, 'updated_at' => now()]);
        }
    }
};

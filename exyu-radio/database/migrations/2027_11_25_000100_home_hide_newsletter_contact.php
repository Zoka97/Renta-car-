<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.8: the newsletter moved to a full-width band above the footer and the contact details are in the footer,
 * so the "Newsletter" and "Kontakt i mreže" homepage sections are switched off (not deleted – they can be
 * switched on again in Admin → Početna strana).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('home_sections')) {
            DB::table('home_sections')->whereIn('type', ['newsletter', 'contact'])->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('home_sections')) {
            DB::table('home_sections')->whereIn('type', ['newsletter', 'contact'])->update(['is_active' => true, 'updated_at' => now()]);
        }
    }
};

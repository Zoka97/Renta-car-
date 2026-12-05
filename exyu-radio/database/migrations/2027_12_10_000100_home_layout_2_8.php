<?php

use App\Services\Home\HomeLayout;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.8.0: new homepage layout + unpublished changes ("pregled pre objave").
 * Safe: adds one nullable column and three sections; replaced sections are only switched off.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('home_sections') && ! Schema::hasColumn('home_sections', 'draft')) {
            Schema::table('home_sections', fn (Blueprint $t) => $t->json('draft')->nullable()->after('settings'));
        }
        if (Schema::hasTable('home_sections') && \App\Models\HomeSection::exists()) {
            HomeLayout::apply();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('home_sections')) {
            HomeLayout::revert();
            if (Schema::hasColumn('home_sections', 'draft')) {
                Schema::table('home_sections', fn (Blueprint $t) => $t->dropColumn('draft'));
            }
        }
    }
};

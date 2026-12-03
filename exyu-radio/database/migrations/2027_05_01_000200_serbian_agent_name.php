<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 2.2.0: the admin source language is Serbian – rename the SEO agent if it still has its original English name. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_agents')) {
            DB::table('ai_agents')->where('name', 'AI SEO & Website Manager')->update(['name' => 'AI SEO i menadžer sajta']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_agents')) {
            DB::table('ai_agents')->where('name', 'AI SEO i menadžer sajta')->update(['name' => 'AI SEO & Website Manager']);
        }
    }
};

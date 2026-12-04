<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Audit 2.5.0, BUG-10: indexes for columns used in lookups (provider sync, licensing, newsletter resume). */
return new class extends Migration
{
    private const INDEXES = [
        'tracks' => 'external_id',
        'jingles' => 'external_id',
        'request_queue' => 'external_id',
        'licenses' => 'installation_id',
        'license_activations' => 'installation_id',
        'license_events' => 'installation_id',
        'newsletter_campaigns' => 'last_subscriber_id',
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $column) {
            if (Schema::hasColumn($table, $column) && ! Schema::hasIndex($table, [$column])) {
                Schema::table($table, fn (Blueprint $t) => $t->index($column));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $column) {
            if (Schema::hasIndex($table, [$column])) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex([$column]));
            }
        }
    }
};

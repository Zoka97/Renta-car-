<?php

use App\Services\ArchiveSearch;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.2 – public music archive search: a normalised search key (no diacritics, đ → dj, lower case, name + aliases)
 * for artists and albums, so "corba", "Čorba" and "CORBA" find the same entry. Additive; backfilled here.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['artists', 'albums'] as $t) {
            if (! Schema::hasColumn($t, 'search_key')) {
                Schema::table($t, fn (Blueprint $b) => $b->string('search_key', 500)->nullable());
            }
        }
        DB::table('artists')->select(['id', 'name', 'aliases'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                DB::table('artists')->where('id', $r->id)->update(['search_key' => ArchiveSearch::key($r->name, $r->aliases)]);
            }
        });
        if (! Schema::hasColumn('tracks', 'search_credits')) {
            Schema::table('tracks', fn (Blueprint $b) => $b->string('search_credits', 500)->nullable());
        }
        DB::table('tracks')->where(fn ($q) => $q->whereNotNull('composer')->orWhereNotNull('lyricist')->orWhereNotNull('arranger')->orWhereNotNull('aliases'))
            ->select(['id', 'composer', 'lyricist', 'arranger', 'aliases'])->orderBy('id')->chunkById(500, function ($rows) {
                foreach ($rows as $r) {
                    DB::table('tracks')->where('id', $r->id)->update(['search_credits' => ArchiveSearch::credits($r->composer, $r->lyricist, $r->arranger, $r->aliases)]);
                }
            });
        DB::table('albums')->select(['id', 'title'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                DB::table('albums')->where('id', $r->id)->update(['search_key' => ArchiveSearch::key($r->title)]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('tracks', 'search_credits')) {
            Schema::table('tracks', fn (Blueprint $b) => $b->dropColumn('search_credits'));
        }
        foreach (['artists', 'albums'] as $t) {
            if (Schema::hasColumn($t, 'search_key')) {
                Schema::table($t, fn (Blueprint $b) => $b->dropColumn('search_key'));
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Retro Pop & Rock 1.1 replaces its colour settings with palette roles. Colours saved under the
 * old keys are removed so the new default palette (Vintage Rock) applies consistently; fonts,
 * logos, images, player style and effects are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('themes')->where('slug', 'retro-pop-rock')->first();
        if (! $row) {
            return;
        }
        $settings = json_decode((string) $row->settings, true) ?: [];
        if (! array_key_exists('yellow', $settings) && ! array_key_exists('red', $settings)) {
            return;
        }
        foreach (['accent', 'red', 'yellow', 'cream', 'navy', 'background', 'surface'] as $old) {
            unset($settings[$old]);
        }
        DB::table('themes')->where('id', $row->id)->update(['settings' => json_encode($settings), 'updated_at' => now()]);
    }

    public function down(): void {}
};

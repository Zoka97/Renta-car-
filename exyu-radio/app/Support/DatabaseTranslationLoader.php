<?php

namespace App\Support;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\FileLoader;

/** JSON-file translations, overridable from the CMS (Admin → Prevodi interfejsa). */
class DatabaseTranslationLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null)
    {
        $lines = parent::load($locale, $group, $namespace);
        if ($group === '*' && $namespace === '*' && Installer::isInstalled()) {
            try {
                $db = Cache::rememberForever("exyu.translations.$locale", fn () => Translation::where('locale', $locale)->whereNotNull('value')->pluck('value', 'key')->all());
                $lines = array_merge($lines, array_filter($db, fn ($v) => $v !== ''));
            } catch (\Throwable) {
            }
        }

        return $lines;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Interface strings (buttons, labels, form messages). Source text is Serbian; each locale has a file
 * default in lang/{locale}.json that can be overridden here without touching code.
 */
class TranslationController extends Controller
{
    private function fileStrings(string $locale): array
    {
        $path = lang_path("$locale.json");

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
    }

    public function index(Request $request)
    {
        $files = [];
        foreach (locales() as $l) {
            $files[$l] = $this->fileStrings($l);
        }
        $db = Translation::all()->groupBy('locale')->map(fn ($g) => $g->pluck('value', 'key')->all());
        $keys = collect(array_keys($files['en'] ?? []))->merge(Translation::pluck('key'))->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        if ($q = trim((string) $request->query('q'))) {
            $keys = $keys->filter(function ($k) use ($q, $files, $db) {
                $hay = $k;
                foreach (locales() as $l) {
                    $hay .= ' '.($db[$l][$k] ?? '').' '.($files[$l][$k] ?? '');
                }

                return mb_stripos($hay, $q) !== false;
            });
        }
        if ($request->query('filter') === 'overridden') {
            $keys = $keys->filter(fn ($k) => collect(locales())->contains(fn ($l) => filled($db[$l][$k] ?? null)));
        }
        $page = max(1, (int) $request->query('page', 1));
        $per = 40;
        $paged = new \Illuminate\Pagination\LengthAwarePaginator($keys->forPage($page, $per)->values(), $keys->count(), $per, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.translations.index', ['keys' => $paged, 'files' => $files, 'db' => $db]);
    }

    public function update(Request $request)
    {
        $request->validate(['t' => 'required|array', 't.*' => 'array', 't.*.*' => 'nullable|string|max:5000', 'k' => 'required|array', 'k.*' => 'string|max:255']);
        foreach ((array) $request->input('k') as $idx => $key) {
            foreach (locales() as $l) {
                $value = $request->input("t.$idx.$l");
                $default = $this->fileStrings($l)[$key] ?? ($l === config('exyu.default_locale') ? $key : null);
                if ($value === null || trim($value) === '' || $value === $default) {
                    Translation::where(['locale' => $l, 'key' => $key])->delete();
                } else {
                    Translation::updateOrCreate(['locale' => $l, 'key' => $key], ['value' => $value]);
                }
            }
        }
        foreach (locales() as $l) {
            Cache::forget("exyu.translations.$l");
        }

        return back()->with('success', __('Prevodi su sačuvani.'));
    }
}

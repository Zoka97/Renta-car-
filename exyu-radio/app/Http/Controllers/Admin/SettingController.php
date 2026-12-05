<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    public function edit(?string $group = null)
    {
        $schema = config('exyu_settings');
        $group ??= auth()->user()->hasPermission('settings.manage') ? array_key_first($schema) : 'seo';
        abort_unless(isset($schema[$group]), 404);
        $this->authorizeGroup($group);

        return view('admin.settings.edit', ['schema' => $schema, 'group' => $group, 'fields' => $schema[$group]['fields']]);
    }

    private function authorizeGroup(string $group): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('settings.manage') || ($group === 'seo' && $u->hasPermission('seo.manage')), 403);
    }

    private function rule(array $f): array
    {
        return match ($f['type']) {
            'number' => ['nullable', 'numeric', 'min:'.($f['min'] ?? 0), 'max:'.($f['max'] ?? 1000000)],
            'bool' => ['nullable', 'boolean'],
            'email' => ['nullable', 'email', 'max:191'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'media' => ['nullable', 'integer', 'exists:media,id'],
            'select' => ['nullable', 'in:'.implode(',', array_keys($f['options'] ?? []))],
            'translatable', 'translatable_textarea' => ['nullable', 'array'],
            'textarea' => ['nullable', 'string', 'max:50000'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            default => ['nullable', 'string', 'max:2000'],
        };
    }

    public function update(Request $request, string $group, Settings $settings)
    {
        $schema = config("exyu_settings.$group");
        abort_unless($schema, 404);
        $this->authorizeGroup($group);
        $rules = [];
        $names = [];
        foreach ($schema['fields'] as $key => $f) {
            $input = str_replace('.', '__', $key);
            $names[$key] = $input;
            $rules[$input] = $this->rule($f);
            if (in_array($f['type'], ['translatable', 'translatable_textarea'], true)) {
                $rules[$input.'.*'] = ['nullable', 'string', 'max:5000'];
            }
        }
        $request->validate($rules);

        $values = [];
        foreach ($schema['fields'] as $key => $f) {
            if (! empty($f['owner_only']) && ! auth()->user()->isSuperAdmin()) {
                continue; // 2.7.7: e.g. the footer signature – only a Super Admin may change it
            }
            $in = $names[$key];
            $v = $request->input($in);
            switch ($f['type']) {
                case 'bool':
                    $v = $request->boolean($in);
                    break;
                case 'number':
                    $v = $v === null || $v === '' ? null : $v + 0;
                    break;
                case 'media':
                    $v = $v ? (int) $v : null;
                    break;
                case 'password':
                    if ($request->boolean($in.'_clear')) {
                        $v = null;
                    } elseif (blank($v)) {
                        continue 2; // keep the stored secret
                    } else {
                        $v = Crypt::encryptString($v);
                    }
                    break;
                case 'translatable':
                case 'translatable_textarea':
                    $v = array_map(fn ($x) => trim((string) $x), array_intersect_key((array) $v, array_flip(locales())));
                    break;
                case 'textarea':
                    $v = (string) $v;
                    if ($key === 'theme.custom_css') {
                        $v = str_ireplace(['</style', '<script', 'expression(', 'javascript:'], '', $v);
                    }
                    break;
                default:
                    $v = is_string($v) ? trim($v) : $v;
            }
            if ($key === 'site.timezone' && $v && ! in_array($v, timezone_identifiers_list(), true)) {
                return back()->withInput()->withErrors([$in => __('Nepoznata vremenska zona (npr. Europe/Belgrade).')]);
            }
            $values[$key] = $v;
        }
        $settings->setMany($values, $group);
        flush_menu_cache();
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');

        return back()->with('success', __('Podešavanja su sačuvana.'));
    }

    public function testMail(Request $request)
    {
        $request->validate(['to' => 'required|email']);
        try {
            Mail::raw('Ovo je probna poruka sa sajta '.setting('site.name', 'EXYU RADIO').'. Ako ste je primili, slanje emaila radi.', function ($m) use ($request) {
                $m->to($request->input('to'))->subject('Probna poruka – '.setting('site.name', 'EXYU RADIO'));
            });
        } catch (\Throwable $e) {
            return back()->with('error', __('Slanje nije uspelo: :e', ['e' => mb_substr($e->getMessage(), 0, 300)]));
        }
        $driver = config('mail.default');

        return back()->with('success', $driver === 'log'
            ? __('SMTP nije uključen – poruka je upisana u storage/logs/laravel.log (mailer „log“). Uključite SMTP u ovim podešavanjima.')
            : __('Probna poruka je poslata na :request.', ['request' => $request->input('to')]));
    }
}

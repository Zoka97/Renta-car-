<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Switches the language of the Control Center for the current admin (does not change the public site). */
class AdminLanguageController extends Controller
{
    public function update(Request $request)
    {
        $locale = $request->validate(['locale' => ['required', Rule::in(array_keys(config('exyu.admin_locales')))]])['locale'];
        $request->session()->put('admin_locale', $locale);
        $request->user()?->forceFill(['admin_locale' => $locale])->save();

        return back();
    }
}

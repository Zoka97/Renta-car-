<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\HomeSection;
use App\Models\MusicFact;
use App\Services\SeoManager;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** "/" → preferred language. */
    public function root(Request $request)
    {
        $locale = config('exyu.default_locale');
        if (setting('site.default_locale_redirect', true)) {
            $pref = $request->getPreferredLanguage(locales());
            if ($pref && in_array($pref, locales(), true)) {
                $locale = $pref;
            }
        }

        return redirect(lroute('home', [], $locale), 302)->header('Vary', 'Accept-Language');
    }

    public function index(SeoManager $seo)
    {
        $seo->title(tsetting('seo.default_title'))->description(tsetting('seo.default_description'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('home', [], $l)])->all());
        $seo->title = null; // homepage uses the full default title
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'WebSite', 'url' => url('/'), 'name' => setting('site.name', 'EXYU RADIO'),
            'inLanguage' => config('exyu.locales.'.app()->getLocale().'.hreflang'),
            'potentialAction' => ['@type' => 'SearchAction', 'target' => lroute('search').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
        ]);

        // 2.8.0: an administrator previewing unpublished homepage changes sees the drafts applied.
        $preview = request()->session()->get('home_preview') && auth()->user()?->can('homepage.manage');
        $sections = $preview
            ? HomeSection::orderBy('sort_order')->get()->map->withDraft()->where('is_active', true)->sortBy('sort_order')->values()
            : HomeSection::where('is_active', true)->orderBy('sort_order')->get();

        return view('site.home', compact('sections', 'preview'));
    }

    public function facts(SeoManager $seo)
    {
        $seo->title(__('ExYu muzičke zanimljivosti'))->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Zanimljivosti'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('facts', [], $l)])->all());
        $facts = MusicFact::where('is_active', true)->orderBy('sort_order')->orderByDesc('id')->paginate(24);

        return view('site.facts', compact('facts'));
    }
}

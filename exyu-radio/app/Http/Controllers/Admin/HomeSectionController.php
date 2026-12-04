<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdPlacement;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomeSection;
use App\Services\HtmlSanitizer;
use App\Support\BlockSanitizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomeSectionController extends Controller
{
    /** Which extra settings each section type offers. */
    public const OPTIONS = [
        'player' => ['live' => 'bool', 'cover' => 'bool', 'artist' => 'bool', 'next' => 'bool', 'vu' => 'bool', 'eq' => 'bool'],
        'now_playing' => ['show_current' => 'bool', 'show_next' => 'bool', 'show_history' => 'bool', 'skip_current' => 'bool'],
        'hero' => ['show_logo' => 'bool', 'show_slogan' => 'bool', 'show_live' => 'bool', 'show_current' => 'bool', 'show_next' => 'bool', 'show_listeners' => 'bool'],
        'generations' => ['count' => 'int', 'd1970' => 'bool', 'd1980' => 'bool', 'd1990' => 'bool', 'show_albums' => 'bool'],
        'popular' => ['count' => 'int', 'days' => 'int', 'show_artists' => 'bool', 'show_played' => 'bool', 'show_voted' => 'bool'],
        'featured' => ['count' => 'int', 'facts_count' => 'int'],
        'request_cta' => ['show_form' => 'bool'],
        'live_feed' => ['count' => 'int'],
        'facts' => ['count' => 'int'],
        'latest_articles' => ['count' => 'int', 'category_id' => 'category'],
        'chart' => ['count' => 'int'],
        'ad' => ['placement' => 'placement'],
        'gallery' => ['gallery_id' => 'gallery'],
    ];

    public const CONTENT = ['text' => 'html', 'requests' => 'html', 'cta' => 'button'];

    public function index()
    {
        return view('admin.homepage.index', ['sections' => HomeSection::orderBy('sort_order')->get(), 'types' => config('exyu.home_section_types')]);
    }

    public function reorder(Request $request)
    {
        $request->validate(['order' => 'required|array', 'order.*' => 'integer']);
        foreach (array_values($request->input('order')) as $i => $id) {
            HomeSection::whereKey($id)->update(['sort_order' => $i]);
        }

        return response()->json(['ok' => true]);
    }

    public function store(Request $request)
    {
        $request->validate(['type' => ['required', Rule::in(array_keys(config('exyu.home_section_types')))]]);
        $s = HomeSection::create([
            'type' => $request->type, 'title' => array_fill_keys(locales(), config('exyu.home_section_types.'.$request->type)),
            'is_active' => false, 'sort_order' => (int) HomeSection::max('sort_order') + 1, 'settings' => [],
        ]);

        return redirect()->route('admin.homepage.edit', $s)->with('success', __('Sekcija je dodata (neaktivna). Podesite je i uključite.'));
    }

    public function edit(HomeSection $section)
    {
        return view('admin.homepage.edit', [
            'section' => $section,
            'typeLabel' => config('exyu.home_section_types.'.$section->type, $section->type),
            'options' => self::OPTIONS[$section->type] ?? [],
            'contentType' => self::CONTENT[$section->type] ?? null,
            'categories' => Category::orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all(),
            'galleries' => Gallery::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('title')])->all(),
            'placements' => AdPlacement::pluck('name', 'code')->all(),
        ]);
    }

    public function update(Request $request, HomeSection $section)
    {
        $request->validate([
            'title' => 'nullable|array', 'title.*' => 'nullable|string|max:191',
            'subtitle' => 'nullable|array', 'subtitle.*' => 'nullable|string|max:500',
            'content' => 'nullable|array',
            'settings' => 'nullable|array',
            'settings.count' => 'nullable|integer|min:1|max:50',
            'settings.days' => 'nullable|integer|min:1|max:365',
            'settings.facts_count' => 'nullable|integer|min:0|max:12',
            'settings.category_id' => 'nullable|exists:categories,id',
            'settings.gallery_id' => 'nullable|exists:galleries,id',
            'settings.placement' => 'nullable|exists:ad_placements,code',
        ]);
        $settings = [];
        foreach (self::OPTIONS[$section->type] ?? [] as $key => $kind) {
            $v = $request->input("settings.$key");
            $settings[$key] = match ($kind) {
                'bool' => $request->boolean("settings.$key"),
                'int', 'category', 'gallery' => $v === null || $v === '' ? null : (int) $v,
                default => $v ?: null,
            };
        }
        $content = null;
        $kind = self::CONTENT[$section->type] ?? null;
        foreach (locales() as $loc) {
            if ($kind === 'html') {
                $content[$loc] = ['html' => app(HtmlSanitizer::class)->clean((string) $request->input("content.$loc.html"))];
            } elseif ($kind === 'button') {
                $content[$loc] = ['label' => mb_substr(trim((string) $request->input("content.$loc.label")), 0, 100), 'url' => BlockSanitizer::safeUrl($request->input("content.$loc.url"))];
            }
        }
        $section->fill([
            'title' => array_map('trim', array_intersect_key((array) $request->input('title', []), array_flip(locales()))),
            'subtitle' => array_map('trim', array_intersect_key((array) $request->input('subtitle', []), array_flip(locales()))),
            'content' => $content,
            'settings' => $settings,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return back()->with('success', __('Sekcija je sačuvana.'));
    }

    public function toggle(HomeSection $section)
    {
        $section->update(['is_active' => ! $section->is_active]);

        return back()->with('success', __('Sekcija je :section.', ['section' => ($section->is_active ? __('uključena') : __('isključena'))]));
    }

    public function destroy(HomeSection $section)
    {
        $section->delete();

        return redirect()->route('admin.homepage.index')->with('success', __('Sekcija je uklonjena.'));
    }
}

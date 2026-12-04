<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesContent;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\PageController as SitePage;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\PageRevision;
use App\Services\SeoManager;
use App\Support\BlockSanitizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    use ManagesContent;

    public const TEMPLATES = ['default' => 'Standardna (uži tekst)', 'full-width' => 'Puna širina', 'landing' => 'Landing (bez naslova, samo blokovi)'];

    public function index(Request $request)
    {
        $pages = Page::query()->with('parent', 'author')
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->whereTranslationLike('title', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->boolean('trashed'), fn ($q) => $q->onlyTrashed())
            ->orderByDesc('updated_at')->paginate(30)->withQueryString();

        return view('admin.pages.index', ['pages' => $pages, 'trashedCount' => Page::onlyTrashed()->count()]);
    }

    /** Design → Page Builder: start a new page in the drag & drop builder or continue a recent one. */
    public function builder()
    {
        return view('admin.pages.builder', [
            'recent' => Page::latest('updated_at')->limit(8)->get(),
            'blockTypes' => config('exyu.page_block_types'),
            'canHome' => auth()->user()->hasPermission('homepage.manage'),
        ]);
    }

    public function create()
    {
        return $this->form(new Page(['status' => 'draft', 'template' => 'default', 'show_in_sitemap' => true]));
    }

    public function edit(Page $page)
    {
        return $this->form($page);
    }

    private function form(Page $page)
    {
        return view('admin.pages.form', [
            'page' => $page,
            'parents' => Page::when($page->exists, fn ($q) => $q->whereKeyNot($page->id))->get()->mapWithKeys(fn ($p) => [$p->id => $p->t('title')]),
            'blocks' => BlockSanitizer::forEditor($page->blocks ?: array_fill_keys(locales(), [])),
            'blockTypes' => collect(config('exyu.page_block_types'))->when(! auth()->user()->hasPermission('settings.manage'), fn ($c) => $c->except('html')),
            'galleries' => Gallery::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('title')]),
            'categories' => Category::orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->t('name')]),
            'placements' => \App\Models\AdPlacement::pluck('name', 'code'),
            'seo' => $this->seoValues($page->exists ? $page : null),
            'customFields' => CustomField::for('page'),
            'autosave' => $page->exists ? $page->revisions()->where('is_autosave', true)->where('user_id', auth()->id())->where('created_at', '>', $page->updated_at)->first() : null,
            'revisionsCount' => $page->exists ? $page->revisions()->count() : 0,
        ]);
    }

    private function rules(?Page $page): array
    {
        return $this->baseRules() + [
            'blocks' => 'nullable|string|max:2000000',
            'template' => ['required', Rule::in(array_keys(self::TEMPLATES))],
            'parent_id' => ['nullable', 'exists:pages,id', Rule::notIn([$page?->id])],
            'show_in_sitemap' => 'nullable|boolean',
        ];
    }

    private function fill(Page $page, Request $request): void
    {
        $this->fillCommon($page, $request, 'page', $request->user()->hasPermission('pages.publish'));
        $page->blocks = BlockSanitizer::clean($request->input('blocks', '{}'), $request->user()->hasPermission('settings.manage'), (array) ($page->getOriginal('blocks') ?? []));
        $page->template = $request->input('template');
        $page->parent_id = $request->input('parent_id') ?: null;
        $page->show_in_sitemap = $request->boolean('show_in_sitemap');
        if ($page->parent_id && $this->createsCycle($page)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => __('Stranica ne može biti podstranica sopstvene podstranice.')]);
        }
    }

    private function createsCycle(Page $page): bool
    {
        $seen = [$page->id];
        $p = Page::find($page->parent_id);
        while ($p) {
            if (in_array($p->id, $seen, true)) {
                return true;
            }
            $seen[] = $p->id;
            $p = $p->parent_id ? Page::find($p->parent_id) : null;
        }

        return false;
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(null));
        $page = new Page(['author_id' => $request->user()->id, 'version' => 1]);
        $this->fill($page, $request);
        $page->save();
        $this->saveSeoFrom($page, $request);
        $page->createRevision($request->input('revision_note') ?: 'Kreirana stranica');
        flush_menu_cache();

        return redirect()->route('admin.pages.edit', $page)->with('success', __('Stranica je kreirana.'));
    }

    public function update(Request $request, Page $page)
    {
        $request->validate($this->rules($page));
        $this->fill($page, $request);
        $page->version = (int) $page->version + 1;
        $page->save();
        $this->saveSeoFrom($page, $request);
        $page->createRevision($request->input('revision_note') ?: null);
        flush_menu_cache();

        return back()->with('success', __('Stranica je sačuvana (verzija :version).', ['version' => $page->version]));
    }

    public function destroy(Request $request, Page $page)
    {
        if ($request->boolean('force') || $page->trashed()) {
            abort_if($page->is_system, 403, __('Sistemska stranica se ne može trajno obrisati.'));
            $page->forceDelete();

            return back()->with('success', __('Stranica je trajno obrisana.'));
        }
        if ($page->is_system) {
            return back()->with('error', __('Sistemske stranice (npr. politika privatnosti) ne mogu se brisati – možete ih sakriti postavljanjem na „Nacrt“.'));
        }
        $page->delete();
        flush_menu_cache();

        return redirect()->route('admin.pages.index')->with('success', __('Stranica je premeštena u korpu.'));
    }

    public function untrash(int $id)
    {
        Page::onlyTrashed()->findOrFail($id)->restore();

        return back()->with('success', __('Stranica je vraćena iz korpe (status nije menjan).'));
    }

    public function duplicate(Page $page)
    {
        $copy = $page->replicate(['is_system']);
        $copy->title = collect($page->title)->map(fn ($t) => $t.' (kopija)')->all();
        $copy->slug = collect(locales())->mapWithKeys(fn ($l) => [$l => unique_slug(Page::class, ($page->slug[$l] ?? 'stranica').'-kopija', $l)])->all();
        $copy->status = 'draft';
        $copy->published_at = null;
        $copy->version = 1;
        $copy->author_id = auth()->id();
        $copy->save();
        foreach ($page->seo as $s) {
            $copy->seo()->create($s->only(['locale', 'title', 'description', 'focus_keyword', 'og_title', 'og_description', 'og_image_media_id', 'robots_index', 'robots_follow']));
        }
        $copy->createRevision('Kopija stranice #'.$page->id);

        return redirect()->route('admin.pages.edit', $copy)->with('success', __('Napravljena je kopija (nacrt).'));
    }

    public function autosave(Request $request, Page $page)
    {
        return $this->doAutosave($page, $request, fn (Request $r) => [
            'title' => (array) $r->input('title', []),
            'blocks' => BlockSanitizer::clean($r->input('blocks', '{}'), $r->user()->hasPermission('settings.manage'), (array) ($page->blocks ?? [])),
            'template' => in_array($r->input('template'), array_keys(self::TEMPLATES), true) ? $r->input('template') : $page->template,
        ]);
    }

    public function revisions(Page $page)
    {
        return view('admin.content.revisions', ['item' => $page, 'revisions' => $this->revisionList($page), 'route' => 'pages', 'label' => $page->t('title')]);
    }

    public function restore(Page $page, PageRevision $revision)
    {
        return $this->doRestore($page, $revision);
    }

    public function preview(Request $request, Page $page, string $locale, SeoManager $seo)
    {
        abort_unless(in_array($locale, locales(), true), 404);
        app()->setLocale($locale);
        $request->route()->setParameter('locale', $locale);
        if ($rev = $request->query('revision')) {
            $r = $page->revisions()->findOrFail($rev);
            foreach (['title', 'blocks', 'template'] as $k) {
                if (isset($r->data[$k])) {
                    $page->setAttribute($k, $r->data[$k]);
                }
            }
        }

        return SitePage::render($page, $seo, true);
    }
}

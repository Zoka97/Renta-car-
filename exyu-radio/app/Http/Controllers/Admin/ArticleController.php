<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesContent;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\Gallery;
use App\Models\PageRevision;
use App\Models\Tag;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\SeoManager;
use App\Services\Workflow\ArticleWorkflow;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class ArticleController extends Controller implements HasMiddleware
{
    use ManagesContent;

    public static function middleware(): array
    {
        return [function ($request, $next) {
            abort_unless($request->user()->hasPermission('articles.manage') || $request->user()->hasPermission('articles.manage_own'), 403);

            return $next($request);
        }];
    }

    private function canManageAll(): bool
    {
        return auth()->user()->hasPermission('articles.manage');
    }

    private function authorizeArticle(Article $article): void
    {
        abort_unless($this->canManageAll() || $article->author_id === auth()->id(), 403, __('Možete uređivati samo sopstvene članke.'));
    }

    public function index(Request $request)
    {
        $articles = Article::query()->with('author', 'categories', 'cover')
            ->when(! $this->canManageAll(), fn ($q) => $q->where('author_id', auth()->id()))
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->whereTranslationLike('title', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('category'), fn ($q, $c) => $q->whereHas('categories', fn ($w) => $w->where('categories.id', $c)))
            ->when($request->query('author'), fn ($q, $a) => $q->where('author_id', $a))
            ->when($request->query('translation'), fn ($q, $l) => $q->where(fn ($w) => $w->whereNull("translation_status->$l")->orWhere("translation_status->$l", '!=', 'published')))
            ->when($request->boolean('trashed'), fn ($q) => $q->onlyTrashed())
            ->orderByDesc($request->query('sort') === 'views' ? 'views' : 'updated_at')
            ->paginate(25)->withQueryString();

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => Category::orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->t('name')]),
            'authors' => User::whereHas('articles')->orderBy('name')->pluck('name', 'id'),
            'trashedCount' => Article::onlyTrashed()->when(! $this->canManageAll(), fn ($q) => $q->where('author_id', auth()->id()))->count(),
        ]);
    }

    public function create()
    {
        return $this->form(new Article(['status' => 'draft', 'author_id' => auth()->id()]));
    }

    public function edit(Article $article)
    {
        $this->authorizeArticle($article);

        return $this->form($article);
    }

    private function form(Article $article)
    {
        return view('admin.articles.form', [
            'article' => $article,
            'categories' => Category::orderBy('sort_order')->get(),
            'selectedCategories' => old('categories', $article->exists ? $article->categories()->pluck('categories.id')->all() : []),
            'tagsValue' => old('tags', $article->exists ? $article->tags->map(fn ($t) => $t->t('name', config('exyu.default_locale')))->join(', ') : ''),
            'tagSuggestions' => Tag::orderBy('id', 'desc')->limit(300)->get()->map(fn ($t) => $t->t('name', config('exyu.default_locale'))),
            'galleries' => Gallery::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('title')])->all(),
            'authors' => $this->canManageAll() ? User::whereHas('roles')->orderBy('name')->pluck('name', 'id')->all() : null,
            'seo' => $this->seoValues($article->exists ? $article : null),
            'customFields' => CustomField::for('article'),
            'workflowActions' => $article->exists ? app(ArticleWorkflow::class)->available($article, auth()->user()) : [],
            'workflowHistory' => $article->exists ? \App\Models\WorkflowTransition::with('user')->where('subject_type', $article->getMorphClass())->where('subject_id', $article->id)->latest('id')->limit(8)->get() : collect(),
            'canPublish' => app(ArticleWorkflow::class)->canPublish($article, auth()->user()),
            'autosave' => $article->exists ? $article->revisions()->where('is_autosave', true)->where('user_id', auth()->id())->where('created_at', '>', $article->updated_at)->first() : null,
        ]);
    }

    private function rules(): array
    {
        return $this->baseRules() + [
            'excerpt' => 'nullable|array', 'excerpt.*' => 'nullable|string|max:1000',
            'body' => 'nullable|array', 'body.*' => 'nullable|string|max:1000000',
            'cover_media_id' => 'nullable|exists:media,id',
            'gallery_id' => 'nullable|exists:galleries,id',
            'author_id' => 'nullable|exists:users,id',
            'categories' => 'nullable|array', 'categories.*' => 'integer|exists:categories,id',
            'tags' => 'nullable|string|max:2000',
            'is_featured' => 'nullable|boolean',
            'comments_open' => 'nullable|boolean',
        ];
    }

    private function fill(Article $article, Request $request): void
    {
        $this->fillCommon($article, $request, 'article', app(ArticleWorkflow::class)->canPublish($article, $request->user()));
        $san = app(HtmlSanitizer::class);
        $article->excerpt = array_map(fn ($v) => trim(strip_tags((string) $v)), array_intersect_key((array) $request->input('excerpt', []), array_flip(locales())));
        $article->body = array_map(fn ($v) => $san->clean((string) $v), array_intersect_key((array) $request->input('body', []), array_flip(locales())));
        $article->cover_media_id = $request->input('cover_media_id') ?: null;
        $article->gallery_id = $request->input('gallery_id') ?: null;
        $article->is_featured = $request->boolean('is_featured');
        if ($request->has('comments_open')) {
            $article->comments_open = $request->boolean('comments_open');
        }
        if ($this->canManageAll() && $request->filled('author_id')) {
            $article->author_id = (int) $request->input('author_id');
        } elseif (! $article->exists) {
            $article->author_id = auth()->id();
        }
    }

    private function syncRelations(Article $article, Request $request): void
    {
        $article->categories()->sync((array) $request->input('categories', []));
        $ids = [];
        $def = config('exyu.default_locale');
        foreach (array_unique(array_filter(array_map('trim', explode(',', (string) $request->input('tags'))))) as $name) {
            $name = mb_substr($name, 0, 100);
            $tag = Tag::whereTranslation('name', $name, $def)->first();
            if (! $tag) {
                $tag = Tag::create(['name' => array_fill_keys(locales(), $name), 'slug' => collect(locales())->mapWithKeys(fn ($l) => [$l => unique_slug(Tag::class, $name, $l)])->all()]);
            }
            $ids[] = $tag->id;
        }
        $article->tags()->sync(array_slice($ids, 0, 30));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());
        $article = new Article(['version' => 1]);
        $this->fill($article, $request);
        $article->save();
        $this->syncRelations($article, $request);
        $this->saveSeoFrom($article, $request);
        $article->createRevision($request->input('revision_note') ?: 'Kreiran članak');
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        foreach (locales() as $l) {
            \Illuminate\Support\Facades\Cache::forget("exyu.feed.$l");
        }

        return redirect()->route('admin.articles.edit', $article)->with('success', __('Članak je kreiran.'));
    }

    public function update(Request $request, Article $article)
    {
        $this->authorizeArticle($article);
        $request->validate($this->rules());
        $this->fill($article, $request);
        $contentChanged = $article->isDirty(['title', 'excerpt', 'body']);
        $article->version = (int) $article->version + 1;
        $article->save();
        app(ArticleWorkflow::class)->afterEdit($article, $request->user(), $contentChanged);
        $this->syncRelations($article, $request);
        $this->saveSeoFrom($article, $request);
        $article->createRevision($request->input('revision_note') ?: null);
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        foreach (locales() as $l) {
            \Illuminate\Support\Facades\Cache::forget("exyu.feed.$l");
        }

        return back()->with('success', __('Članak je sačuvan (verzija :version).', ['version' => $article->version]));
    }

    public function destroy(Request $request, Article $article)
    {
        $this->authorizeArticle($article);
        if ($request->boolean('force') || $article->trashed()) {
            abort_unless($this->canManageAll(), 403);
            $article->forceDelete();

            return back()->with('success', __('Članak je trajno obrisan.'));
        }
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', __('Članak je premešten u korpu.'));
    }

    public function untrash(int $id)
    {
        $a = Article::onlyTrashed()->findOrFail($id);
        $this->authorizeArticle($a);
        $a->restore();

        return back()->with('success', __('Članak je vraćen iz korpe.'));
    }

    public function autosave(Request $request, Article $article)
    {
        $this->authorizeArticle($article);
        $san = app(HtmlSanitizer::class);

        return $this->doAutosave($article, $request, fn (Request $r) => [
            'title' => (array) $r->input('title', []),
            'excerpt' => array_map(fn ($v) => strip_tags((string) $v), (array) $r->input('excerpt', [])),
            'body' => array_map(fn ($v) => $san->clean((string) $v), (array) $r->input('body', [])),
        ]);
    }

    /** Bulk actions on the article list (each article is checked separately: ownership, publish permission, workflow). */
    public function bulk(Request $request, ArticleWorkflow $workflow)
    {
        $data = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'integer', 'action' => 'required|in:publish,draft,feature,unfeature,trash']);
        $done = 0;
        $skipped = 0;
        foreach (Article::whereIn('id', $data['ids'])->get() as $a) {
            if (! $this->canManageAll() && $a->author_id !== auth()->id()) {
                $skipped++;

                continue;
            }
            switch ($data['action']) {
                case 'publish':
                    if (! $workflow->canPublish($a, $request->user())) {
                        $skipped++;

                        continue 2;
                    }
                    $a->status = 'published';
                    $a->published_at ??= now();
                    break;
                case 'draft':
                    if (! $request->user()->hasPermission('articles.publish') && $a->status !== 'draft') {
                        $skipped++;

                        continue 2;
                    }
                    $a->status = 'draft';
                    break;
                case 'feature': $a->is_featured = true;
                    break;
                case 'unfeature': $a->is_featured = false;
                    break;
                case 'trash': $a->delete();
                    $done++;

                    continue 2;
            }
            $a->save();
            $done++;
        }
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        foreach (locales() as $l) {
            \Illuminate\Support\Facades\Cache::forget("exyu.feed.$l");
        }
        \App\Support\Audit::log('articles_bulk_'.$data['action'], null, sr_text('Masovna radnja nad člancima: :action (:done)', ['action' => $data['action'], 'done' => $done]));

        return back()->with($skipped ? 'warning' : 'success', "Izvršeno: $done".($skipped ? ", preskočeno: $skipped (nema dozvole ili članak još nije odobren)." : '.'));
    }

    /** Editorial workflow step (submit / review / request changes / approve). */
    public function workflow(Request $request, Article $article, ArticleWorkflow $workflow)
    {
        $data = $request->validate(['action' => 'required|in:'.implode(',', array_keys(ArticleWorkflow::ACTIONS)), 'note' => 'nullable|string|max:500']);
        if ($data['action'] === 'submit') {
            $this->authorizeArticle($article);
        }
        $workflow->transition($article, $request->user(), $data['action'], $data['note'] ?? null);

        return back()->with('success', __('Radni tok: :article.', ['article' => ArticleWorkflow::stateLabel($article->review_status)]));
    }

    public function revisions(Article $article)
    {
        $this->authorizeArticle($article);

        return view('admin.content.revisions', ['item' => $article, 'revisions' => $this->revisionList($article), 'route' => 'articles', 'label' => $article->t('title')]);
    }

    public function restore(Article $article, PageRevision $revision)
    {
        $this->authorizeArticle($article);

        return $this->doRestore($article, $revision);
    }

    public function preview(Request $request, Article $article, string $locale, SeoManager $seo)
    {
        $this->authorizeArticle($article);
        abort_unless(in_array($locale, locales(), true), 404);
        app()->setLocale($locale);
        if ($rev = $request->query('revision')) {
            $r = $article->revisions()->findOrFail($rev);
            foreach (['title', 'excerpt', 'body'] as $k) {
                if (isset($r->data[$k])) {
                    $article->setAttribute($k, $r->data[$k]);
                }
            }
        }
        $article->load(['cover', 'categories', 'tags', 'author.avatar', 'gallery.media']);
        $seo->fromModel($article, $article->t('title'), $article->t('excerpt'));
        $seo->noindex();

        return view('site.article', ['article' => $article, 'related' => collect(), 'preview' => true]);
    }
}

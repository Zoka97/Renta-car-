<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Services\SeoManager;

class ArticleController extends Controller
{
    private function base()
    {
        return Article::visibleIn()->with(['cover', 'categories.image', 'author'])->latest('published_at');
    }

    public function index(SeoManager $seo)
    {
        $seo->title(__('ExYu muzički magazin'))->description(__('Priče o ExYu muzici: legendarni izvođači, kultni albumi, koncerti, festivali i zanimljivosti iz osamdesetih, devedesetih i dvehiljaditih.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Magazin'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('magazine', [], $l)])->all());

        $featured = request('page', 1) == 1 ? $this->base()->where('is_featured', true)->first() : null;
        $articles = $this->base()->when($featured, fn ($q) => $q->whereKeyNot($featured->id))->paginate((int) setting('cms.articles_per_page', 12));
        $categories = Category::where('is_active', true)->whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('site.magazine', compact('articles', 'featured', 'categories'));
    }

    public function category(string $slug, SeoManager $seo)
    {
        $category = Category::where('is_active', true)->whereTranslation('slug', $slug)->firstOrFail();
        $seo->fromModel($category, $category->t('name'), $category->t('description') ?: __('Članci u kategoriji :name', ['name' => $category->t('name')]))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Magazin'), lroute('magazine'));
        if ($category->parent) {
            $seo->breadcrumb($category->parent->t('name'), $category->parent->url());
        }
        $seo->breadcrumb($category->t('name'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $category->url($l)])->all());

        view()->share('sponsorTarget', 'category:'.$category->id);
        $articles = $this->base()->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $category->descendantIds()))->paginate((int) setting('cms.articles_per_page', 12));
        $categories = Category::where('is_active', true)->whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('site.magazine', ['articles' => $articles, 'featured' => null, 'categories' => $categories, 'category' => $category]);
    }

    public function tag(string $slug, SeoManager $seo)
    {
        $tag = Tag::whereTranslation('slug', $slug)->firstOrFail();
        $seo->title('#'.$tag->t('name'))->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Magazin'), lroute('magazine'))->breadcrumb('#'.$tag->t('name'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => $tag->url($l)])->all());
        $articles = $this->base()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))->paginate((int) setting('cms.articles_per_page', 12));
        $categories = Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get();

        return view('site.magazine', ['articles' => $articles, 'featured' => null, 'categories' => $categories, 'tag' => $tag]);
    }

    public function show(string $slug, SeoManager $seo)
    {
        $locale = app()->getLocale();
        $article = Article::visibleIn()->whereTranslation('slug', $slug)->with(['cover', 'categories.image', 'tags', 'author.avatar', 'gallery.media', 'seo'])->first();
        if (! $article) {
            // Slug may belong to the other language – redirect to the right URL if the translation is visible.
            $other = Article::published()->where(function ($q) use ($slug) {
                foreach (locales() as $l) {
                    $q->orWhere("slug->$l", $slug);
                }
            })->first();
            abort_unless($other && $other->isVisibleIn($locale), 404);

            return redirect($other->url($locale), 301);
        }
        Article::whereKey($article->id)->increment('views');

        $seo->fromModel($article, $article->t('title'), $article->t('excerpt') ?: strip_tags((string) $article->t('body')));
        $seo->type = 'article';
        $seo->publishedTime = $article->published_at?->toIso8601String();
        if (! $seo->image && $article->cover) {
            $seo->image = $article->cover->url();
        }
        $seo->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Magazin'), lroute('magazine'));
        if ($cat = $article->categories->first()) {
            $seo->breadcrumb($cat->t('name'), $cat->url());
        }
        $seo->breadcrumb($article->t('title'))
            ->alternates(collect(locales())->filter(fn ($l) => $article->isVisibleIn($l))->mapWithKeys(fn ($l) => [$l => $article->url($l)])->all())
            ->addSchema($seo->articleSchema($article));

        $related = Article::visibleIn()->with('cover', 'categories')->whereKeyNot($article->id)
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $article->categories->pluck('id')))
            ->latest('published_at')->take(3)->get();
        if ($related->count() < 3) { // 2.6.0: always a few further reads, the newest ones when the category has too few
            $related = $related->merge(Article::visibleIn()->with('cover', 'categories')->whereKeyNot($article->id)->whereNotIn('id', $related->pluck('id'))
                ->latest('published_at')->take(3 - $related->count())->get());
        }

        return view('site.article', compact('article', 'related'));
    }
}

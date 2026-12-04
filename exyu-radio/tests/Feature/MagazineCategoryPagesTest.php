<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Tests\TestCase;

/** Regression for BUG-01 (audit 2.5.0): every magazine category and tag page renders in both languages. */
class MagazineCategoryPagesTest extends TestCase
{
    public function test_every_category_page_renders_in_all_locales(): void
    {
        if (Category::where('is_active', true)->doesntExist()) {
            Category::create(['name' => ['sr' => 'Istorija', 'en' => 'History'], 'slug' => ['sr' => 'istorija', 'en' => 'history'], 'is_active' => true]);
        }
        foreach (Category::where('is_active', true)->get() as $category) {
            foreach (locales() as $locale) {
                $this->get($category->url($locale))->assertOk()->assertSee($category->t('name', $locale), false);
            }
        }
    }

    public function test_tag_page_shows_the_tag_name(): void
    {
        $tag = Tag::create(['name' => ['sr' => 'Novi talas', 'en' => 'New wave'], 'slug' => ['sr' => 'novi-talas', 'en' => 'new-wave']]);
        foreach (['sr' => '#Novi talas', 'en' => '#New wave'] as $locale => $heading) {
            $html = $this->get($tag->url($locale))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<h1[^>]*>\s*'.preg_quote($heading, '~').'\s*</h1>~u', $html);
        }
    }

    public function test_magazine_index_still_renders(): void
    {
        $this->get(lroute('magazine'))->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\HomeSection;
use App\Models\Page;
use Tests\TestCase;

class CmsTest extends TestCase
{
    private function pagePayload(array $blocks, string $status = 'published'): array
    {
        return [
            'title' => ['sr' => 'O nama', 'en' => 'About us'], 'slug' => ['sr' => 'test-strana', 'en' => 'test-page'],
            'status' => $status, 'template' => 'default',
            'blocks' => json_encode(['sr' => $blocks, 'en' => []]),
            'seo' => ['sr' => ['title' => 'O nama | EXYU', 'description' => 'Opis stranice']],
        ];
    }

    public function test_page_builder_creates_page_and_sanitizes_blocks(): void
    {
        $this->actingAsAdmin('editor');
        $this->post('/admin/pages', $this->pagePayload([
            ['id' => 'a1', 'type' => 'heading', 'data' => ['text' => 'Naša priča', 'level' => 'h2']],
            ['id' => 'a2', 'type' => 'text', 'data' => ['html' => '<p>Zdravo<script>alert(1)</script></p>']],
            ['id' => 'a3', 'type' => 'html', 'data' => ['html' => '<iframe src="https://evil.test"></iframe>']],
            ['id' => 'a4', 'type' => 'button', 'data' => ['label' => 'Klik', 'url' => 'javascript:alert(1)']],
        ]))->assertRedirect();

        $page = Page::where('slug->sr', 'test-strana')->firstOrFail();
        $types = collect($page->blocks['sr'])->pluck('type')->all();
        $this->assertSame(['heading', 'text', 'button'], $types, 'html block must be dropped for editors');
        $this->assertStringNotContainsString('<script', $page->blocks['sr'][1]['data']['html']);
        $this->assertSame('', $page->blocks['sr'][2]['data']['url']);
        $this->assertSame(1, $page->revisions()->count());

        $this->get('/sr/test-strana')->assertOk()->assertSee('Naša priča')->assertSee('<title>O nama | EXYU', false)->assertDontSee('alert(1)', false);
    }

    public function test_admin_may_use_html_block(): void
    {
        $this->actingAsAdmin('super_admin');
        $this->post('/admin/pages', $this->pagePayload([['id' => 'h1', 'type' => 'html', 'data' => ['html' => '<div class="x">Widget</div>']]]))->assertRedirect();
        $this->assertSame('html', Page::where('slug->sr', 'test-strana')->first()->blocks['sr'][0]['type']);
    }

    public function test_revisions_and_restore(): void
    {
        $this->actingAsAdmin();
        $this->post('/admin/pages', $this->pagePayload([['id' => 'a', 'type' => 'heading', 'data' => ['text' => 'Prva verzija']]]));
        $page = Page::where('slug->sr', 'test-strana')->first();
        $this->put("/admin/pages/{$page->id}", $this->pagePayload([['id' => 'a', 'type' => 'heading', 'data' => ['text' => 'Druga verzija']]]))->assertRedirect();
        $this->get('/sr/test-strana')->assertSee('Druga verzija');

        $first = $page->revisions()->reorder('id')->first();
        $this->post("/admin/pages/{$page->id}/revisions/{$first->id}")->assertRedirect();
        $this->get('/sr/test-strana')->assertSee('Prva verzija')->assertDontSee('Druga verzija');
        $this->assertGreaterThanOrEqual(3, $page->revisions()->count());
    }

    public function test_autosave_does_not_publish_changes(): void
    {
        $this->actingAsAdmin();
        $this->post('/admin/pages', $this->pagePayload([['id' => 'a', 'type' => 'heading', 'data' => ['text' => 'Objavljeno']]]));
        $page = Page::where('slug->sr', 'test-strana')->first();
        $this->postJson("/admin/pages/{$page->id}/autosave", $this->pagePayload([['id' => 'a', 'type' => 'heading', 'data' => ['text' => 'Neobjavljena skica']]]))->assertOk();
        $this->get('/sr/test-strana')->assertSee('Objavljeno')->assertDontSee('Neobjavljena skica');
        $this->assertTrue($page->revisions()->where('is_autosave', true)->exists());
    }

    public function test_user_without_publish_permission_creates_drafts_only(): void
    {
        $role = \App\Models\Role::create(['name' => 'author', 'label' => 'Autor', 'requires_2fa' => true]);
        $role->permissions()->sync(\App\Models\Permission::whereIn('name', ['dashboard.view', 'articles.manage_own'])->pluck('id'));
        $this->actingAsAdmin('author');
        $this->post('/admin/articles', ['title' => ['sr' => 'Moj tekst'], 'status' => 'published', 'body' => ['sr' => '<p>x</p>']])->assertRedirect();
        $this->assertSame('draft', Article::first()->status);
        $this->get('/sr/magazin/moj-tekst')->assertNotFound();
    }

    public function test_homepage_sections_are_seeded_and_toggleable(): void
    {
        $this->assertSame(array_keys(config('exyu.home_section_types')) !== [], HomeSection::count() >= 11);
        $this->actingAsAdmin();
        $section = HomeSection::where('type', 'facts')->first() ?? HomeSection::first();
        $this->post("/admin/homepage/{$section->id}/toggle")->assertRedirect();
        $this->assertNotSame((bool) $section->is_active, (bool) $section->fresh()->is_active);

        $ids = HomeSection::orderBy('sort_order')->pluck('id')->reverse()->values()->all();
        $this->postJson('/admin/homepage/reorder', ['order' => $ids])->assertOk();
        $this->assertSame($ids[0], HomeSection::orderBy('sort_order')->value('id'));
    }

    public function test_player_elements_can_be_switched_off(): void
    {
        $this->get('/sr')->assertSee('LIVE · ON AIR')->assertSee('equalizer(20)', false);
        $this->actingAsAdmin();
        $player = HomeSection::where('type', 'player')->firstOrFail();
        $this->put("/admin/homepage/{$player->id}", ['title' => ['sr' => 'Uživo'], 'settings' => ['cover' => 1, 'artist' => 1, 'next' => 1, 'vu' => 1]])->assertRedirect();
        $this->assertFalse($player->fresh()->setting('live'));
        $this->assertFalse($player->fresh()->setting('eq'));
        $hero = HomeSection::where('type', 'hero')->firstOrFail();
        $this->put("/admin/homepage/{$hero->id}", ['settings' => ['show_logo' => 1, 'show_current' => 1]])->assertRedirect();
        $this->assertFalse($hero->fresh()->setting('show_live'));
        $this->get('/sr')->assertDontSee('LIVE · ON AIR')->assertDontSee('equalizer(20)', false);
    }

    public function test_menus_settings_and_translation_overrides_are_editable(): void
    {
        $this->actingAsAdmin();
        $this->get('/admin/menus')->assertOk();
        $this->get('/admin/settings/general')->assertOk();
        $this->put('/admin/settings/general', ['site__name' => 'EXYU RADIO TEST'])->assertRedirect();
        $this->assertSame('EXYU RADIO TEST', setting('site.name'));
        $this->get('/sr')->assertSee('EXYU RADIO TEST');
    }
}

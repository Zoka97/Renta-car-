<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_root_redirects_to_a_locale(): void
    {
        $this->get('/', ['Accept-Language' => 'en-US,en;q=0.9'])->assertRedirect('/en');
        $this->get('/', ['Accept-Language' => 'sr-RS'])->assertRedirect('/sr');
    }

    public function test_homepage_renders_in_both_languages_with_hreflang(): void
    {
        $this->get('/sr')->assertOk()->assertSee('hreflang="en"', false)->assertSee('hreflang="sr-Latn"', false)->assertSee('hreflang="x-default"', false);
        $this->get('/en')->assertOk()->assertSee('<html lang="en"', false);
    }

    public function test_player_never_shows_fake_live_status_without_stream(): void
    {
        $this->get('/api/v1/now-playing')->assertOk()->assertJsonPath('live', false)->assertJsonPath('title', null);
    }

    public function test_seo_endpoints(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: ', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false)->assertSee('xhtml:link', false);
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonStructure(['name', 'icons', 'start_url']);
    }

    public function test_published_draft_and_scheduled_articles(): void
    {
        $make = fn (string $slug, string $status, $at) => Article::create(['title' => ['sr' => "Naslov $slug", 'en' => "Title $slug"], 'slug' => ['sr' => $slug, 'en' => $slug], 'body' => ['sr' => '<p>Tekst</p>'], 'status' => $status, 'published_at' => $at, 'version' => 1]);
        $make('objavljen', 'published', now()->subHour());
        $make('nacrt', 'draft', null);
        $make('zakazan', 'scheduled', now()->addDay());

        $this->get('/sr/magazin/objavljen')->assertOk()->assertSee('Naslov objavljen')->assertSee('application/ld+json', false);
        $this->get('/sr/magazin/nacrt')->assertNotFound();
        $this->get('/sr/magazin/zakazan')->assertNotFound();
        $this->get('/sr/magazin')->assertOk()->assertSee('Naslov objavljen')->assertDontSee('Naslov nacrt')->assertDontSee('Naslov zakazan');

        $this->travel(2)->days();
        $this->get('/sr/magazin/zakazan')->assertOk();
    }

    public function test_redirect_manager_and_404_monitor(): void
    {
        Redirect::create(['from_path' => '/stari-link', 'to_url' => '/sr', 'status_code' => 301, 'is_active' => true]);
        $this->get('/stari-link')->assertStatus(301)->assertRedirect('/sr');

        $this->get('/sr/ne-postoji-ovo')->assertNotFound();
        $this->get('/sr/ne-postoji-ovo')->assertNotFound();
        $this->assertSame(2, NotFoundLog::where('path', '/sr/ne-postoji-ovo')->value('hits'));
    }

    public function test_security_headers(): void
    {
        $r = $this->get('/sr');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNotEmpty($r->headers->get('Content-Security-Policy'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Artist;
use App\Models\Festival;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\Vote;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Regression tests for audit 2.5.0 phase 3 (P3). */
class AuditFixesPhase3Test extends TestCase
{
    public function test_bug10_lookup_columns_are_indexed(): void
    {
        foreach (['tracks' => 'external_id', 'jingles' => 'external_id', 'request_queue' => 'external_id', 'licenses' => 'installation_id',
            'license_activations' => 'installation_id', 'license_events' => 'installation_id', 'newsletter_campaigns' => 'last_subscriber_id'] as $table => $col) {
            $this->assertTrue(Schema::hasIndex($table, [$col]), "$table.$col");
        }
    }

    public function test_bug12_api_answers_json_without_accept_header(): void
    {
        $r = $this->get('/api/v1/me');
        $r->assertStatus(401);
        $this->assertStringContainsString('application/json', (string) $r->headers->get('Content-Type'));
        $this->get('/api/v1/ne-postoji')->assertStatus(404)->assertJsonStructure(['message']);
    }

    public function test_bug13_validation_messages_use_field_labels(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAsAdmin();
        $this->post('/admin/festival-editions', [])->assertSessionHasErrors(['festival_id' => 'Polje Festival je obavezno.']);
        $msgs = session('errors')->all();
        foreach ($msgs as $m) {
            $this->assertDoesNotMatchRegularExpression('/\b[a-z]+_[a-z_]+\b|\.sr\b/', $m, "raw field name in: $m");
        }
    }

    public function test_bug14_help_links_open_in_the_help_viewer(): void
    {
        $this->actingAsAdmin();
        $html = $this->get('/admin/help/BACKUP-RESTORE')->assertOk()->getContent();
        $this->assertStringNotContainsString('href="STAGING.md"', $html);
        $this->assertStringContainsString('href="'.route('admin.help', 'STAGING').'"', $html);
        $this->get('/admin/help/INSTALL-cPanel')->assertOk();
    }

    public function test_bug16_track_in_use_needs_confirmation_to_delete(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAsAdmin();
        $a = Artist::create(['name' => 'Azra', 'slug' => 'azra-'.uniqid(), 'kind' => 'band']);
        $used = Track::create(['artist_id' => $a->id, 'title' => 'Balkan', 'slug' => uniqid('b')]);
        $playlist = Playlist::create(['name' => 'Jutarnji program']);
        $playlist->items()->create(['track_id' => $used->id, 'position' => 1]);
        $free = Track::create(['artist_id' => $a->id, 'title' => 'Uzbuna', 'slug' => uniqid('u')]);

        $this->delete("/admin/tracks/{$used->id}")->assertRedirect(route('admin.tracks.edit', $used))->assertSessionHas('error');
        $this->assertNotNull($used->fresh());
        $this->get("/admin/tracks/{$used->id}/edit")->assertOk()->assertSee('Brisanje pesme')->assertSee('confirm_cascade', false);

        $this->delete("/admin/tracks/{$used->id}", ['confirm_cascade' => 1])->assertRedirect(route('admin.tracks.index'));
        $this->assertNull($used->fresh());
        $this->delete("/admin/tracks/{$free->id}")->assertRedirect(route('admin.tracks.index'));
        $this->assertNull($free->fresh());
    }

    public function test_bug19_magazine_rss_feed(): void
    {
        Article::create(['title' => ['sr' => 'Novi talas & stari zvuk', 'en' => 'New wave'], 'slug' => ['sr' => 'novi-talas', 'en' => 'new-wave'], 'excerpt' => ['sr' => 'Kratko <b>o</b> sceni'],
            'status' => 'published', 'published_at' => now()->subHour(), 'version' => 1]);
        $r = $this->get('/feed/sr.xml')->assertOk();
        $this->assertStringContainsString('application/rss+xml', (string) $r->headers->get('Content-Type'));
        $xml = simplexml_load_string($r->getContent());
        $this->assertNotFalse($xml, 'valid XML');
        $this->assertSame('Novi talas & stari zvuk', (string) $xml->channel->item[0]->title);
        $this->assertStringContainsString('/sr/', (string) $xml->channel->item[0]->link);
        $this->get('/feed/xx.xml')->assertNotFound();
        $this->get('/sr')->assertSee(route('feed', 'sr'), false)->assertDontSee('application/rss+xml" title="EXYU RADIO" href="'.url('/sitemap.xml'), false);
    }

    public function test_bug20_signed_in_admin_opening_login_goes_to_the_control_center(): void
    {
        $this->actingAsAdmin();
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_bug21_branded_405_page(): void
    {
        $this->get('/admin/login/xx')->assertStatus(404);
        $r = $this->put('/robots.txt');
        $r->assertStatus(405)->assertSee('Ova radnja nije dozvoljena na ovoj adresi.');
    }

    public function test_bug17_installer_sets_secure_cookie_for_https(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/InstallController.php'));
        $this->assertStringContainsString("request()->isSecure() ? ['SESSION_SECURE_COOKIE' => 'true']", $src);
    }
}

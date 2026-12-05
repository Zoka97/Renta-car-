<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Listener;
use App\Models\ListenerMessage;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\Legal\LegalPages;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** 2.7.7: legal pages generated from the operator type, the new footer (each extra switchable), consent links and content reports. */
class LegalPagesAndFooterTest extends TestCase
{
    private function legal(array $values): void
    {
        $s = app(Settings::class);
        foreach ($values as $k => $v) {
            $s->set($k, $v, 'legal');
        }
    }

    public function test_six_legal_pages_exist_and_are_only_in_the_footer_menu(): void
    {
        foreach (array_keys(LegalPages::DOCS) as $key) {
            $page = Page::where('system_key', $key)->first();
            $this->assertNotNull($page, $key);
            $this->assertTrue(app(LegalPages::class)->hasBlock($page), $key);
        }
        $ids = Page::whereNotNull('system_key')->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->assertSame(0, MenuItem::whereHas('menu', fn ($q) => $q->where('location', 'header'))->where('type', 'page')->whereIn('target', $ids)->count(), 'Never in the main menu.');
        $this->assertSame(6, MenuItem::whereHas('menu', fn ($q) => $q->where('location', 'footer_legal'))->where('type', 'page')->whereIn('target', $ids)->count());

        $home = $this->get('/sr')->assertOk();
        foreach (['Politika privatnosti', 'Uslovi korišćenja', 'Pravila korišćenja', 'Obrada podataka', 'Kolačići', 'Impresum'] as $t) {
            $home->assertSee($t);
        }
        $this->get('/en/privacy-policy')->assertOk()->assertSee('Who processes your data')->assertSee('Regulation (EU) 2016/679');
    }

    public function test_text_changes_with_the_operator_type(): void
    {
        $this->legal(['legal.entity_type' => 'individual', 'legal.owner_name' => 'Pera Perić', 'legal.address' => 'Novi Sad, Srbija', 'legal.pib' => '123456789', 'legal.privacy_email' => 'privatnost@example.com']);
        $this->get('/sr/politika-privatnosti')->assertOk()
            ->assertSee('samostalno vodi fizičko lice', false)->assertSee('Pera Perić')->assertDontSee('123456789')
            ->assertSee('Zakonom o zaštiti podataka o ličnosti')->assertSee('privatnost@example.com')->assertSee('data-legal-document="privacy"', false);
        $this->get('/sr/impresum')->assertOk()->assertSee('Vlasnik i izdavač (fizičko lice)')->assertDontSee('PIB');

        $this->legal(['legal.entity_type' => 'entrepreneur', 'legal.business_name' => 'Pera Perić PR Radio Nostalgija', 'legal.mb' => '66554433']);
        $this->get('/sr/politika-privatnosti')->assertSee('vodi preduzetnik', false)->assertSee('Pera Perić PR Radio Nostalgija')->assertSee('PIB 123456789');
        $this->get('/sr/impresum')->assertSee('Izdavač (preduzetnik)')->assertSee('66554433')->assertSee('Agencija za privredne registre');

        $this->legal(['legal.entity_type' => 'company', 'legal.business_name' => 'Nostalgija Media d.o.o.', 'legal.representative' => 'Mika Mikić']);
        $this->get('/sr/uslovi-koriscenja')->assertSee('vodi privredno društvo', false)->assertSee('Nostalgija Media d.o.o.')->assertSee('koje zastupa Mika Mikić')->assertSee('Zakonom o elektronskoj trgovini');
        $this->get('/en/imprint')->assertSee('Legal representative')->assertSee('Mika Mikić');
    }

    public function test_documents_follow_the_modules_in_use_and_missing_data_is_reported_to_the_admin(): void
    {
        $this->get('/sr/kolacici')->assertOk()->assertDontSee('_ga')->assertSee('Trenutno sajt ne koristi analitičke ni reklamne kolačiće');
        app(Settings::class)->set('analytics.ga4_id', 'G-TEST123', 'seo');
        $this->get('/sr/kolacici')->assertSee('_ga')->assertSee('Google Analytics 4');
        $this->get('/sr/politika-privatnosti')->assertSee('Google Analytics');

        $this->actingAsAdmin();
        $this->get(route('admin.settings.edit', 'legal'))->assertOk()->assertSee('data-legal-status', false)->assertSee('Ime i prezime');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Pravni tekstovi');
    }

    public function test_edited_starter_page_is_kept_and_untouched_one_is_replaced(): void
    {
        $page = Page::where('system_key', 'terms')->first();
        $page->update(['blocks' => ['sr' => [['id' => 'a1', 'type' => 'text', 'data' => ['html' => '<p>Moj sopstveni tekst uslova.</p>']]], 'en' => []]]);
        $starter = Page::where('system_key', 'cookies')->first();
        $starter->update(['system_key' => null, 'blocks' => ['sr' => [['id' => 'b1', 'type' => 'text', 'data' => ['html' => '<p><strong>Napomena:</strong> ovo je polazni tekst koji treba prilagoditi.</p>']]], 'en' => []]]);

        $r = app(LegalPages::class)->install();
        $this->assertContains('terms', $r['kept']);
        $this->assertContains('cookies', $r['replaced']);
        $this->assertStringContainsString('Moj sopstveni tekst', json_encode(Page::where('system_key', 'terms')->first()->blocks, JSON_UNESCAPED_UNICODE));
        $this->assertTrue(app(LegalPages::class)->hasBlock($starter->fresh()));
        $this->assertGreaterThan(0, $starter->fresh()->revisions()->count(), 'The old text stays in the revision history.');
    }

    public function test_footer_extras_can_each_be_switched_off(): void
    {
        $html = $this->get('/sr')->assertOk()->getContent();
        foreach (['data-footer-install', 'data-install-android', 'data-install-ios', 'data-footer-live', 'data-cookie-settings', 'data-back-to-top', 'data-footer-signature', 'footer-anim', 'Napravljeno sa'] as $m) {
            $this->assertStringContainsString($m, $html, $m);
        }
        $s = app(Settings::class);
        foreach (['footer.live_badge', 'footer.cookie_settings', 'footer.back_to_top', 'footer.animations', 'footer.newsletter', 'footer.pwa_install'] as $k) {
            $s->set($k, false, 'legal');
        }
        $s->set('footer.signature', ['sr' => '', 'en' => ''], 'legal');
        $html = $this->get('/sr')->assertOk()->getContent();
        foreach (['data-footer-live', 'data-cookie-settings', 'data-back-to-top', 'data-footer-signature', 'data-footer-newsletter', 'data-footer-install'] as $m) {
            $this->assertStringNotContainsString($m, $html, $m);
        }
        $this->assertStringContainsString('footer-static', $html);
    }

    /** 2.7.9: signature, then copyright, then cookie settings – centred, in that order. */
    public function test_footer_bottom_is_centred_in_order(): void
    {
        $html = $this->get('/sr')->assertOk()->getContent();
        $bottom = substr($html, strpos($html, 'data-footer-bottom'));
        $this->assertStringContainsString('text-center', substr($html, strpos($html, 'data-footer-bottom') - 200, 400));
        $sig = strpos($bottom, 'data-footer-signature');
        $copy = strpos($bottom, 'data-footer-copyright');
        $cookies = strpos($bottom, 'data-cookie-settings');
        $this->assertTrue($sig < $copy && $copy < $cookies);
    }

    public function test_only_a_super_admin_can_change_the_signature(): void
    {
        $this->actingAsAdmin('administrator');
        $this->put(route('admin.settings.update', 'legal'), ['legal__entity_type' => 'individual', 'footer__signature' => ['sr' => 'Tuđi potpis', 'en' => 'x']])->assertSessionHas('success');
        $this->assertStringContainsString('Zoran K.', tsetting('footer.signature'));

        $this->actingAsAdmin();
        $this->put(route('admin.settings.update', 'legal'), ['legal__entity_type' => 'company', 'footer__signature' => ['sr' => 'Sa ❤ · Zoran K.', 'en' => 'With ❤ · Zoran K.']])->assertSessionHas('success');
        $this->assertSame('Sa ❤ · Zoran K.', setting('footer.signature')['sr']);
        $this->assertSame('company', setting('legal.entity_type'));
        $this->get('/sr')->assertSee('footer-heart', false);
    }

    public function test_registration_records_consent_and_shows_links(): void
    {
        $this->get(lroute('account.register', [], 'sr'))->assertOk()->assertSee('data-consent-links', false);
        app(Settings::class)->set('legal.consent_links', false, 'legal');
        $this->get(lroute('account.register', [], 'sr'))->assertDontSee('data-consent-links', false);
    }

    public function test_listener_can_report_a_comment_and_moderator_removes_it(): void
    {
        Mail::fake();
        $l = Listener::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'Lozinka123']);
        $article = Article::create(['title' => ['sr' => 'Članak'], 'slug' => ['sr' => 'clanak'], 'body' => ['sr' => '<p>x</p>'], 'status' => 'published', 'published_at' => now()->subDay()]);
        $c = Comment::create(['commentable_type' => Article::class, 'commentable_id' => $article->id, 'listener_id' => $l->id, 'body' => 'Ružan komentar', 'status' => 'approved']);
        $this->get($article->url())->assertOk()->assertSee('data-report-button', false);

        $this->postJson(route('report.store'), ['type' => 'comment', 'id' => $c->id, 'reason' => 'insult', 'details' => 'Vređa', 'email' => 'prijava@example.com'])->assertOk()->assertJson(['ok' => true]);
        $this->postJson(route('report.store'), ['type' => 'comment', 'id' => $c->id, 'reason' => 'insult'])->assertOk(); // duplicate from the same visitor is ignored
        $this->assertSame(1, ContentReport::count());
        $this->assertTrue($c->fresh()->is_flagged);
        $this->postJson(route('report.store'), ['type' => 'comment', 'id' => $c->id, 'reason' => 'nepostoji'])->assertStatus(422);

        $this->actingAsAdmin();
        $report = ContentReport::first();
        $this->get(route('admin.reports.index'))->assertOk()->assertSee('Ružan komentar')->assertSee('Uvreda ili vulgarnost');
        $this->post(route('admin.reports.resolve', $report), ['action' => 'remove', 'resolution' => 'Uvreda drugog slušaoca.'])->assertSessionHas('success');
        $this->assertSame('rejected', $c->fresh()->status);
        $this->assertSame('removed', $report->fresh()->status);
        $this->get($article->url())->assertDontSee('Ružan komentar');
    }

    public function test_published_message_can_be_reported_and_report_dismissed(): void
    {
        $m = ListenerMessage::create(['type' => 'greeting', 'name' => 'Iva', 'message' => 'Pozdrav iz Splita', 'locale' => 'sr', 'status' => 'approved', 'published_at' => now()]);
        $pending = ListenerMessage::create(['type' => 'greeting', 'name' => 'X', 'message' => 'Neobjavljeno', 'locale' => 'sr', 'status' => 'pending']);
        $this->postJson(route('report.store'), ['type' => 'message', 'id' => $pending->id, 'reason' => 'spam'])->assertNotFound();
        $this->postJson(route('report.store'), ['type' => 'message', 'id' => $m->id, 'reason' => 'spam'])->assertOk();

        $this->actingAsAdmin();
        $this->post(route('admin.reports.resolve', ContentReport::first()), ['action' => 'dismiss'])->assertSessionHas('success');
        $this->assertSame('approved', $m->fresh()->status);
        $this->assertFalse($m->fresh()->is_flagged);

        app(Settings::class)->set('legal.reports', false, 'legal');
        $this->postJson(route('report.store'), ['type' => 'message', 'id' => $m->id, 'reason' => 'spam'])->assertNotFound();
    }

    /** 2.7.8: newsletter is a full-width band above the footer (one per page), homepage newsletter and contact sections are off. */
    public function test_newsletter_band_above_footer_and_homepage_sections_off(): void
    {
        $this->assertSame(0, \App\Models\HomeSection::whereIn('type', ['newsletter', 'contact', 'featured'])->where('is_active', true)->count());
        $this->assertTrue(\App\Models\HomeSection::whereIn('type', ['latest_articles', 'facts'])->where('is_active', true)->count() >= 2, 'Magazine and music facts stay on the homepage.');
        $html = $this->get('/sr')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-footer-newsletter'), 'One newsletter form on the page.');
        $this->assertStringContainsString('data-captcha-inline', $html);
        $this->assertStringNotContainsString('Kontakt podaci uskoro', $html);
        $this->assertStringNotContainsString('Priče i zanimljivosti', $html);
        $this->assertLessThan(strpos($html, 'data-site-footer'), strpos($html, 'data-footer-newsletter'), 'The band is above the footer.');
        $this->get('/sr/politika-privatnosti')->assertSee('data-footer-newsletter', false);
        // 2.7.12: row 1 title | button, row 2 email | spam check; consent under everything.
        $band = substr($html, strpos($html, 'data-footer-newsletter'));
        $title = strpos($band, 'nl-band-title');
        $email = strpos($band, 'nl-band-email');
        $captcha = strpos($band, 'data-captcha-inline');
        $button = strpos($band, 'Prijavi se');
        $consent = strpos($band, 'wire:model="accept"');
        $this->assertTrue($title < $button && $button < $email && $email < $captcha && $captcha < $consent);

        app(Settings::class)->set('footer.newsletter', false, 'legal');
        $this->get('/sr')->assertDontSee('data-footer-newsletter', false);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\NewsletterCampaignMail;
use App\Models\Advertisement;
use App\Models\Advertiser;
use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\Artist;
use App\Models\Comment;
use App\Models\Listener;
use App\Models\ListenerMessage;
use App\Models\NewsletterCampaign;
use App\Models\Sponsorship;
use App\Models\Subscriber;
use App\Models\Track;
use App\Models\Vote;
use App\Notifications\ListenerResetPassword;
use App\Notifications\ListenerVerifyEmail;
use App\Services\ChartService;
use App\Services\Community\NewsletterSender;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('security.captcha_provider', 'none', 'security');
        $this->setting('security.min_form_seconds', 0, 'security');
    }

    private function listener(array $attrs = []): Listener
    {
        $l = Listener::create($attrs + ['name' => 'Ana Slušalac', 'email' => uniqid('ana').'@example.test', 'password' => 'Lozinka123', 'locale' => 'sr']);
        $l->forceFill(['email_verified_at' => array_key_exists('verified', $attrs) && ! $attrs['verified'] ? null : now()])->save();

        return $l;
    }

    private function article(): Article
    {
        return Article::create(['title' => ['sr' => 'Probni članak'], 'slug' => ['sr' => 'probni-clanak'], 'body' => ['sr' => '<p>Tekst</p>'], 'status' => 'published', 'published_at' => now()->subHour(), 'version' => 1]);
    }

    private function track(): Track
    {
        $a = Artist::create(['name' => 'Idoli', 'slug' => uniqid('idoli'), 'kind' => 'band']);

        return Track::create(['artist_id' => $a->id, 'title' => 'Rusija', 'slug' => uniqid('rusija'), 'match_key' => uniqid(), 'is_votable' => true, 'broadcast_rights' => 'cleared']);
    }

    public function test_registration_sends_verification_and_verified_link_activates(): void
    {
        Notification::fake();
        $this->get(lroute('account.register', [], 'sr'))->assertOk()->assertSee('Registracija');
        $this->post(lroute('account.register.post', [], 'sr'), ['name' => 'Marko', 'email' => 'Marko@Example.test', 'password' => 'Lozinka123',
            'password_confirmation' => 'Lozinka123', 'accept' => 1])->assertRedirect(lroute('account', [], 'sr'));
        $l = Listener::where('email', 'marko@example.test')->firstOrFail();
        $this->assertFalse($l->hasVerifiedEmail());
        $this->assertAuthenticatedAs($l, 'listener');
        $this->assertGuest('web'); // listener accounts never touch the admin guard
        Notification::assertSentTo($l, ListenerVerifyEmail::class);

        // Unverified: favourites are refused
        $t = $this->track();
        $this->postJson(lroute('account.favorite', ['track' => $t->id], 'sr'))->assertStatus(403);

        $this->get(ListenerVerifyEmail::url($l))->assertRedirect(lroute('account', [], 'sr'));
        $this->assertTrue($l->fresh()->hasVerifiedEmail());
        // tampered link is rejected
        $this->get(str_replace('/'.$l->id.'/', '/'.($l->id + 1).'/', ListenerVerifyEmail::url($l)))->assertStatus(403);
    }

    public function test_registration_validation_and_closed_registration(): void
    {
        $this->post(lroute('account.register.post', [], 'sr'), ['name' => 'X', 'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors(['name', 'email', 'password', 'accept']);
        $this->setting('community.registration_open', false, 'community');
        $this->get(lroute('account.register', [], 'sr'))->assertOk()->assertSee('zatvorena');
        $this->post(lroute('account.register.post', [], 'sr'), [])->assertForbidden();
    }

    public function test_login_logout_ban_and_throttle(): void
    {
        $l = $this->listener(['email' => 'pera@example.test']);
        $this->post(lroute('account.login.post', [], 'sr'), ['email' => 'pera@example.test', 'password' => 'pogresna1'])->assertSessionHasErrors('email');
        $this->assertGuest('listener');
        $this->post(lroute('account.login.post', [], 'sr'), ['email' => 'pera@example.test', 'password' => 'Lozinka123'])->assertRedirect(lroute('account', [], 'sr'));
        $this->assertAuthenticatedAs($l, 'listener');
        $this->get(route('admin.dashboard'))->assertRedirect(); // no admin access
        $this->post(lroute('account.logout', [], 'sr'))->assertRedirect();
        $this->assertGuest('listener');

        $l->forceFill(['is_banned' => true])->save();
        $this->post(lroute('account.login.post', [], 'sr'), ['email' => 'pera@example.test', 'password' => 'Lozinka123'])->assertSessionHasErrors('email');
        $this->assertGuest('listener');

        for ($i = 0; $i < 6; $i++) {
            $res = $this->post(lroute('account.login.post', [], 'sr'), ['email' => 'nema@example.test', 'password' => 'x']);
        }
        $this->assertStringContainsString('Previše', session('errors')->first('email'));
    }

    public function test_password_reset_flow_without_account_enumeration(): void
    {
        Notification::fake();
        $l = $this->listener(['email' => 'reset@example.test', 'verified' => false]);
        $this->post(lroute('account.forgot.post', [], 'sr'), ['email' => 'nepostoji@example.test'])->assertSessionHas('success');
        $this->post(lroute('account.forgot.post', [], 'sr'), ['email' => 'reset@example.test'])->assertSessionHas('success');
        $token = null;
        Notification::assertSentTo($l, ListenerResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->get(lroute('account.reset', ['token' => $token], 'sr').'?email=reset@example.test')->assertOk();
        $this->post(lroute('account.reset.post', [], 'sr'), ['token' => $token, 'email' => 'reset@example.test', 'password' => 'NovaLozinka9', 'password_confirmation' => 'NovaLozinka9'])
            ->assertRedirect(lroute('account.login', [], 'sr'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NovaLozinka9', $l->fresh()->password));
        $this->assertTrue($l->fresh()->hasVerifiedEmail());
    }

    public function test_profile_favorites_export_and_delete(): void
    {
        $l = $this->listener();
        $t = $this->track();
        $this->actingAs($l, 'listener');
        $this->postJson(lroute('account.favorite', ['track' => $t->id], 'sr'))->assertOk()->assertJson(['favorite' => true, 'count' => 1]);
        $this->get(lroute('account', [], 'sr').'?tab=favorites')->assertOk()->assertSee('Rusija');
        $this->put(lroute('account.update', [], 'sr'), ['name' => 'Ana B.', 'city' => 'Novi Sad', 'bio' => '<b>Volim</b> rok', 'locale' => 'en', 'is_public' => 1])->assertSessionHas('success');
        $l->refresh();
        $this->assertSame('Volim rok', $l->bio);
        $this->get(lroute('listener.profile', ['id' => $l->id], 'sr'))->assertOk()->assertSee('Ana B.')->assertSee('Rusija')->assertDontSee($l->email);

        $json = $this->get(lroute('account.export', [], 'sr'))->streamedContent();
        $this->assertStringContainsString('"Rusija"', $json);

        $this->delete(lroute('account.destroy', [], 'sr'), ['current_password' => 'pogresna', 'confirm' => 1])->assertSessionHasErrors('current_password');
        $this->delete(lroute('account.destroy', [], 'sr'), ['current_password' => 'Lozinka123', 'confirm' => 1])->assertRedirect();
        $this->assertNull(Listener::find($l->id));
        $this->assertSame(0, \DB::table('listener_favorites')->count());
        $this->assertGuest('listener');
    }

    public function test_private_or_unverified_profiles_are_hidden(): void
    {
        $l = $this->listener(['is_public' => false]);
        $this->get(lroute('listener.profile', ['id' => $l->id], 'sr'))->assertNotFound();
    }

    public function test_comments_are_moderated_and_rendered_only_when_approved(): void
    {
        $a = $this->article();
        $this->get($a->url('sr'))->assertOk()->assertSee('Prijavite se');
        $l = $this->listener();
        $this->actingAs($l, 'listener');
        $this->post(lroute('comment.store', ['article' => $a->id], 'sr'), ['body' => 'Odličan tekst o Idolima!'])->assertRedirect();
        $c = Comment::firstOrFail();
        $this->assertSame('pending', $c->status);
        $this->get($a->url('sr'))->assertDontSee('Odličan tekst o Idolima!');

        $admin = $this->actingAsAdmin('moderator');
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('Odličan tekst o Idolima!');
        $this->post(route('admin.comments.moderate'), ['ids' => [$c->id], 'action' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $c->fresh()->status);
        $this->get($a->url('sr'))->assertSee('Odličan tekst o Idolima!');

        // reply + closed comments
        $this->actingAs($l, 'listener');
        $this->post(lroute('comment.store', ['article' => $a->id], 'sr'), ['body' => 'Slažem se', 'parent_id' => $c->id])->assertRedirect();
        $this->assertSame($c->id, Comment::latest('id')->first()->parent_id);
        $a->update(['comments_open' => false]);
        $this->post(lroute('comment.store', ['article' => $a->id], 'sr'), ['body' => 'Još jedan'])->assertNotFound();
    }

    public function test_trusted_listener_comments_publish_directly_but_profanity_waits(): void
    {
        $this->setting('community.trusted_after', 1, 'community');
        $this->setting('moderation.bad_words', 'psovka', 'moderation');
        $a = $this->article();
        $l = $this->listener();
        Comment::create(['commentable_type' => $a->getMorphClass(), 'commentable_id' => $a->id, 'listener_id' => $l->id, 'body' => 'stari', 'status' => 'approved']);
        $this->actingAs($l, 'listener');
        $this->post(lroute('comment.store', ['article' => $a->id], 'sr'), ['body' => 'Novi komentar od poverljivog'])->assertRedirect();
        $this->assertSame('approved', Comment::latest('id')->first()->status);
        $this->post(lroute('comment.store', ['article' => $a->id], 'sr'), ['body' => 'Ovo je psovka u tekstu'])->assertRedirect();
        $last = Comment::latest('id')->first();
        $this->assertSame('pending', $last->status);
        $this->assertTrue($last->is_flagged);
    }

    public function test_messages_and_requests_are_linked_to_the_logged_in_listener(): void
    {
        $l = $this->listener(['city' => 'Niš']);
        $this->actingAs($l, 'listener');
        \Livewire\Livewire::test(\App\Livewire\MessageForm::class)->assertSet('name', 'Ana Slušalac')->assertSet('city', 'Niš')
            ->set('type', 'dedication')->set('dedicated_to', 'Mami')->set('message', 'Za mamu, sa ljubavlju')->set('accept', true)->call('submit')->assertHasNoErrors();
        $m = ListenerMessage::firstOrFail();
        $this->assertSame($l->id, $m->listener_id);
        $m->update(['status' => 'approved', 'published_at' => now()]);
        $this->get(lroute('dedications', [], 'sr'))->assertOk()->assertSee('Za mamu, sa ljubavlju')->assertSee('Mami');
        $this->get(lroute('account', [], 'sr').'?tab=activity')->assertSee('Za mamu, sa ljubavlju');
    }

    public function test_account_votes_are_limited_per_account_and_can_be_required(): void
    {
        $t = $this->track();
        $chart = app(ChartService::class);
        $a = $this->listener();
        $b = $this->listener();
        $req = request();
        $this->assertTrue($chart->vote($t, $req, $a)['ok']);
        $this->assertFalse($chart->vote($t, $req, $a)['ok']);   // same account twice
        $this->assertTrue($chart->vote($t, $req, $b)['ok']);    // another account behind the same IP
        $this->assertSame(2, Vote::whereNotNull('listener_id')->count());

        $this->setting('community.votes_require_account', true, 'community');
        $res = $chart->vote($t, $req, null);
        $this->assertFalse($res['ok']);
        $this->assertSame(2, Vote::count());
        $this->assertSame(2, $chart->ranking('weekly', null, 50)->first()->votes);
    }

    public function test_chart_shows_top_50_toggle(): void
    {
        \Livewire\Livewire::test(\App\Livewire\ChartVote::class)->assertSet('limit', 20)->call('setSize', 50)->assertSet('limit', 50)->call('setSize', 7)->assertSet('limit', 20)->assertSee('Top 50');
    }

    public function test_newsletter_campaign_is_sent_in_batches_with_unsubscribe(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);
        foreach (range(1, 5) as $i) {
            Subscriber::create(['email' => "s$i@example.test", 'locale' => $i === 5 ? 'en' : 'sr', 'status' => 'confirmed', 'token' => Str::random(48), 'confirmed_at' => now()]);
        }
        Subscriber::create(['email' => 'pending@example.test', 'locale' => 'sr', 'status' => 'pending', 'token' => Str::random(48)]);

        $this->actingAsAdmin();
        $this->post(route('admin.newsletter.store'), ['subject' => 'Novosti', 'body' => '<p>Zdravo</p><script>alert(1)</script>', 'locale' => 'sr'])->assertRedirect();
        $c = NewsletterCampaign::firstOrFail();
        $this->assertStringNotContainsString('<script', $c->body);
        $this->get(route('admin.newsletter.show', $c))->assertOk()->assertSee('Novosti');
        $this->post(route('admin.newsletter.send', $c), ['when' => 'now'])->assertSessionHas('success');
        $c->refresh();
        $this->assertSame('sending', $c->status);
        $this->assertSame(4, $c->recipients); // only confirmed + sr
        $this->get(route('admin.newsletter.edit', $c))->assertForbidden();

        $sender = app(NewsletterSender::class);
        $this->assertSame(3, $sender->tick(3));
        $this->assertSame(1, $sender->tick(3));
        $sender->tick(3); // finishes
        $c->refresh();
        $this->assertSame('sent', $c->status);
        $this->assertSame(4, $c->sent_count);
        Mail::assertSent(NewsletterCampaignMail::class, 4);
        Mail::assertNotSent(NewsletterCampaignMail::class, fn ($m) => $m->hasTo('pending@example.test') || $m->hasTo('s5@example.test'));
        Mail::assertSent(NewsletterCampaignMail::class, fn ($m) => str_contains($m->render(), '/newsletter/unsubscribe/'));
    }

    public function test_newsletter_refuses_to_send_without_mail_configuration(): void
    {
        config(['mail.default' => 'log']);
        Subscriber::create(['email' => 'a@example.test', 'locale' => 'sr', 'status' => 'confirmed', 'token' => Str::random(48)]);
        $this->actingAsAdmin();
        $c = NewsletterCampaign::create(['subject' => 'X', 'body' => '<p>x</p>', 'status' => 'draft']);
        $this->post(route('admin.newsletter.send', $c), ['when' => 'now'])->assertSessionHas('error');
        $this->assertSame('draft', $c->fresh()->status);
    }

    public function test_admin_manages_listener_accounts(): void
    {
        $l = $this->listener(['verified' => false]);
        $this->actingAsAdmin();
        $this->get(route('admin.community'))->assertOk();
        $this->get(route('admin.listeners.index'))->assertOk()->assertSee($l->email);
        $this->get(route('admin.listeners.edit', $l))->assertOk()->assertDontSee($l->password);
        $this->post(route('admin.listeners.verify', $l))->assertRedirect();
        $this->assertTrue($l->fresh()->hasVerifiedEmail());
        $this->put(route('admin.listeners.update', $l), ['name' => $l->name, 'is_banned' => 1, 'ban_reason' => 'spam'])->assertRedirect();
        $this->assertTrue($l->fresh()->is_banned);

        $this->actingAsAdmin('editor');
        $this->get(route('admin.listeners.index'))->assertForbidden();
    }

    public function test_ad_budget_stops_campaign_and_report_shows_cost(): void
    {
        $p = AdPlacement::create(['code' => 'test_slot', 'name' => 'Test', 'is_active' => true]);
        $ad = Advertisement::create(['ad_placement_id' => $p->id, 'name' => 'CPM test', 'type' => 'html', 'html_code' => '<b>x</b>', 'is_active' => true, 'device' => 'all',
            'price_model' => 'cpm', 'price' => 500, 'budget' => 10]);
        $this->assertTrue($ad->isRunning());
        $ad->forceFill(['impressions_count' => 19])->save();
        $this->assertTrue($ad->fresh()->isRunning());       // 9.50 spent
        $ad->forceFill(['impressions_count' => 20])->save();
        $this->assertFalse($ad->fresh()->isRunning());      // 10.00 = budget
        $this->assertSame('Budžet potrošen', $ad->fresh()->statusLabel());

        $this->actingAsAdmin();
        $this->get(route('admin.ad-reports.index'))->assertOk()->assertSee('Iznos');
    }

    public function test_sponsorship_is_shown_on_its_section_only_while_running(): void
    {
        $adv = Advertiser::create(['name' => 'Sponzor DOO', 'is_active' => true]);
        $s = Sponsorship::create(['advertiser_id' => $adv->id, 'target' => 'section:dedications', 'label' => ['sr' => 'Posvete podržava'], 'target_url' => 'https://example.com', 'is_active' => true]);
        $this->get(lroute('dedications', [], 'sr'))->assertOk()->assertSee('Posvete podržava')->assertSee('Sponzor DOO');
        $this->assertSame(1, $s->fresh()->impressions_count);
        $this->get(lroute('history', [], 'sr'))->assertDontSee('Sponzor DOO');
        $s->update(['ends_on' => now()->subDay()]);
        $this->get(lroute('dedications', [], 'sr'))->assertDontSee('Sponzor DOO');

        $this->actingAsAdmin();
        $this->get(route('admin.sponsorships.index'))->assertOk()->assertSee('Sponzor DOO');
        $this->get(route('admin.sponsorships.create'))->assertOk();
    }

    public function test_disabled_community_module_hides_everything(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.modules.toggle', 'community'), ['enabled' => 0]);
        $this->get(lroute('account.login', [], 'sr'))->assertNotFound();
        $this->get(route('admin.community'))->assertForbidden();
        $a = $this->article();
        $this->get($a->url('sr'))->assertOk()->assertDontSee('id="comments"', false);
    }
}

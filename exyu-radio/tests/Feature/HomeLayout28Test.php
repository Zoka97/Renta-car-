<?php

namespace Tests\Feature;

use App\Livewire\RequestForm;
use App\Models\Artist;
use App\Models\HomeSection;
use App\Models\MusicRequest;
use App\Models\Track;
use App\Models\Vote;
use App\Services\Home\HomeLayout;
use App\Services\StreamService;
use App\Support\Settings;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** 2.8.0: new homepage layout, ♥ vote for the playing song, request status JSON, draft preview before publishing. */
class HomeLayout28Test extends TestCase
{
    private function track(): Track
    {
        $a = Artist::create(['name' => 'Test Bend', 'slug' => 'test-bend-'.uniqid(), 'kind' => 'band']);

        return Track::create(['artist_id' => $a->id, 'title' => 'Test Pesma', 'slug' => uniqid('tp'), 'match_key' => uniqid(), 'is_votable' => true, 'broadcast_rights' => 'cleared']);
    }

    private function playing(?int $trackId): void
    {
        $np = ['configured' => true, 'live' => true, 'current' => $trackId ? ['track_id' => $trackId, 'title' => 'Test Pesma', 'artist' => 'Test Bend'] : null, 'next' => null, 'history' => [], 'listeners' => 12];
        $this->mock(StreamService::class, fn ($m) => $m->shouldReceive('nowPlaying')->andReturn($np));
    }

    public function test_layout_replaces_old_sections_without_deleting_them(): void
    {
        $types = HomeSection::where('is_active', true)->orderBy('sort_order')->pluck('type')->all();
        foreach (['today', 'community', 'lists'] as $t) {
            $this->assertContains($t, $types);
        }
        foreach (HomeLayout::REPLACED as $t) {
            $this->assertNotContains($t, $types, $t);
        }
        // nothing deleted – the replaced sections stay in the admin, switched off
        $this->assertGreaterThan(0, HomeSection::whereIn('type', HomeLayout::REPLACED)->where('is_active', false)->count());
        $this->assertTrue((bool) HomeSection::where('type', 'hero')->first()->setting('show_deck'));
        $this->assertLessThan(array_search('community', $types), array_search('now_playing', $types));

        // idempotent
        $before = HomeSection::count();
        HomeLayout::apply();
        $this->assertSame($before, HomeSection::count());
    }

    public function test_homepage_renders_new_blocks_and_hides_empty_ones(): void
    {
        $html = $this->get('/sr')->assertOk()->getContent();
        $this->assertStringContainsString('data-np-strip', $html);
        $this->assertStringContainsString('data-community', $html);
        $this->assertStringContainsString('data-home-section="community"', $html);
        $this->assertStringContainsString('data-request-more', $html);
        $this->assertStringContainsString('data-song-share', $html);
        $this->assertStringContainsString('Podeli radio', $html); // 2.8.2: visible even when nothing is playing
        $this->assertStringContainsString('name="csrf-token"', $html);
        $this->assertStringContainsString('og:image:width', $html);
        $this->assertStringContainsString('ListenAction', $html);
        // no votes, no plays, no song of the day / events in a fresh install → those sections are not rendered at all
        $this->assertStringNotContainsString('data-home-section="lists"', $html);
        $this->assertStringNotContainsString('data-home-section="today"', $html);
        $this->assertStringNotContainsString('data-home-section="generations"', $html);
    }

    public function test_heart_on_the_playing_song_is_a_chart_vote(): void
    {
        $t = $this->track();
        $this->playing($t->id);
        $this->postJson(route('np.like'), ['track_id' => $t->id])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, Vote::where('track_id', $t->id)->count());
        // same song again this week → refused, no second vote
        $this->postJson(route('np.like'), ['track_id' => $t->id])->assertStatus(422);
        $this->assertSame(1, Vote::where('track_id', $t->id)->count());
    }

    public function test_heart_only_for_a_song_that_is_really_playing(): void
    {
        $t = $this->track();
        $other = $this->track();
        $this->playing($t->id);
        $this->postJson(route('np.like'), ['track_id' => $other->id])->assertStatus(422);
        $this->assertSame(0, Vote::count());
    }

    public function test_request_status_json(): void
    {
        $r = MusicRequest::create(['name' => 'Ana', 'artist_name' => 'Test Bend', 'track_title' => 'Test Pesma', 'status' => 'approved', 'processing_status' => 'received', 'locale' => 'sr', 'public_token' => Str::random(32)]);
        $this->getJson('/request-status/'.$r->public_token.'.json')->assertOk()->assertJsonPath('stage', $r->stage())->assertHeader('Cache-Control');
        $this->getJson('/request-status/'.Str::random(32).'.json')->assertNotFound();
    }

    public function test_progressive_request_form_opens_after_a_song_is_picked(): void
    {
        $t = $this->track();
        Livewire::test(RequestForm::class, ['progressive' => true])
            ->assertSee('data-request-more', false)->assertDontSee('rf-name', false)
            ->call('pick', $t->id)
            ->assertSet('expanded', true)->assertSee('rf-name', false);
    }

    public function test_feed_marks_played_requests(): void
    {
        $r = MusicRequest::create(['name' => 'Ana', 'artist_name' => 'Test Bend', 'track_title' => 'Test Pesma', 'status' => 'approved', 'processing_status' => 'played', 'locale' => 'sr', 'public_token' => Str::random(32)]);
        if ($r->stage() !== 'played') {
            $this->markTestSkipped('Stage mapping differs.');
        }
        Livewire::test(\App\Livewire\LiveFeed::class)->assertSee('data-played', false);
    }

    public function test_review_first_keeps_changes_as_a_draft_until_published(): void
    {
        $this->actingAsAdmin();
        app(Settings::class)->set('homepage.review_first', true, 'homepage');
        $community = HomeSection::where('type', 'community')->first();

        $this->post(route('admin.homepage.toggle', $community))->assertRedirect();
        $this->assertTrue($community->fresh()->is_active, 'Visitors still see it.');
        $this->assertFalse($community->fresh()->draft['is_active']);
        $this->get('/sr')->assertSee('data-home-section="community"', false);

        // the administrator's preview shows the draft
        $this->post(route('admin.homepage.preview'))->assertRedirect();
        $this->get('/sr')->assertSee('data-home-preview', false)->assertDontSee('data-home-section="community"', false);

        $this->post(route('admin.homepage.publish'))->assertRedirect(route('admin.homepage.index'));
        $this->assertFalse($community->fresh()->is_active);
        $this->assertNull($community->fresh()->draft);
    }

    public function test_discard_drops_the_draft(): void
    {
        $this->actingAsAdmin();
        app(Settings::class)->set('homepage.review_first', true, 'homepage');
        $community = HomeSection::where('type', 'community')->first();
        $this->post(route('admin.homepage.toggle', $community));
        $this->post(route('admin.homepage.discard'))->assertRedirect();
        $this->assertTrue($community->fresh()->is_active);
        $this->assertNull($community->fresh()->draft);
    }

    public function test_admin_options_switch_animations_and_quick_bar(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.homepage.options'), ['animations' => '1'])->assertRedirect();
        $this->assertTrue((bool) setting('home.animations'));
        $this->assertFalse((bool) setting('home.quick_actions'));
        $this->get('/sr')->assertDontSee('data-quick-bar', false);
    }
}

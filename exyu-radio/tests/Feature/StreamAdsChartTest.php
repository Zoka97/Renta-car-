<?php

namespace Tests\Feature;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Models\Artist;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Models\Vote;
use App\Services\AdService;
use App\Services\ChartService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StreamAdsChartTest extends TestCase
{
    private function stream(array $attrs = []): StreamSetting
    {
        $s = StreamSetting::current();
        $s->forceFill(array_merge(['is_enabled' => true, 'stream_type' => 'icecast', 'stream_url' => 'https://radio.example.test/live', 'metadata_url' => 'https://radio.example.test/status-json.xsl'], $attrs))->save();

        return $s;
    }

    public function test_no_stream_means_no_live_and_no_song(): void
    {
        $this->getJson('/api/v1/now-playing')->assertOk()
            ->assertJsonPath('configured', false)->assertJsonPath('live', false)->assertJsonPath('current', null)->assertJsonPath('next', null);
    }

    public function test_real_icecast_metadata_is_read(): void
    {
        $this->stream();
        Http::fake(['radio.example.test/*' => Http::response(['icestats' => ['source' => ['title' => 'Bajaga - Plavi safir', 'listeners' => 42, 'bitrate' => 128, 'listenurl' => 'https://radio.example.test/live']]])]);
        $this->getJson('/api/v1/now-playing')->assertOk()
            ->assertJsonPath('live', true)->assertJsonPath('current.artist', 'Bajaga')->assertJsonPath('current.title', 'Plavi safir');
        $this->assertTrue(TrackHistory::where('track_title', 'Plavi safir')->exists());
    }

    public function test_offline_stream_is_reported_honestly(): void
    {
        $this->stream();
        Http::fake(['radio.example.test/*' => Http::response('', 503)]);
        $this->getJson('/api/v1/now-playing')->assertOk()->assertJsonPath('live', false)->assertJsonPath('current', null);
    }

    public function test_automation_api_requires_token_and_sets_next_song(): void
    {
        $this->stream(['next_track_source' => 'automation_api', 'automation_token_hash' => hash('sha256', 'secret-token')]);
        Http::fake(['radio.example.test/*' => Http::response(['icestats' => ['source' => ['title' => 'X - Y']]])]);
        $this->postJson('/api/v1/automation/now-playing', ['title' => 'Đurđevdan'])->assertUnauthorized();
        $this->postJson('/api/v1/automation/now-playing', ['artist' => 'Bijelo Dugme', 'title' => 'Đurđevdan', 'next_artist' => 'Riblja Čorba', 'next_title' => 'Lutka sa naslovne strane'], ['Authorization' => 'Bearer secret-token'])->assertOk();
        $this->getJson('/api/v1/now-playing')->assertJsonPath('current.title', 'Đurđevdan')->assertJsonPath('next.title', 'Lutka sa naslovne strane');
    }

    public function test_ads_rotation_impressions_clicks_and_ctr_report(): void
    {
        $placement = AdPlacement::where('code', 'sidebar')->firstOrFail();
        $ad = Advertisement::create(['ad_placement_id' => $placement->id, 'name' => 'Kampanja A', 'type' => 'html', 'html_code' => '<b>Reklama</b>', 'target_url' => 'https://sponsor.example.test', 'device' => 'all', 'is_active' => true, 'priority' => 1, 'weight' => 1]);
        Advertisement::create(['ad_placement_id' => $placement->id, 'name' => 'Istekla', 'type' => 'html', 'html_code' => 'x', 'device' => 'all', 'is_active' => true, 'priority' => 5, 'weight' => 1, 'ends_at' => now()->subDay()]);

        $picked = app(AdService::class)->pick('sidebar');
        $this->assertSame($ad->id, $picked->id, 'expired campaigns must not be shown');
        $this->assertSame(1, $ad->fresh()->impressions_count);

        $this->get(app(AdService::class)->clickUrl($ad))->assertRedirect('https://sponsor.example.test');
        $this->get('/ad/'.$ad->id.'/click')->assertForbidden(); // unsigned
        $this->assertSame(1, $ad->fresh()->clicks_count);

        $this->actingAsAdmin('advertising_manager');
        $this->get('/admin/ad-reports')->assertOk()->assertSee('Kampanja A')->assertSee('100,00%');
        $csv = $this->get('/admin/ad-reports/export')->assertOk();
        $this->assertStringContainsString('Kampanja A', $csv->streamedContent());
    }

    public function test_chart_voting_limits_and_snapshot(): void
    {
        $artist = Artist::create(['name' => 'Azra', 'slug' => 'azra']);
        $t1 = Track::create(['artist_id' => $artist->id, 'title' => 'Balkan', 'slug' => 'balkan', 'is_votable' => true]);
        $t2 = Track::create(['artist_id' => $artist->id, 'title' => 'Lijepe žene prolaze kroz grad', 'slug' => 'lijepe-zene', 'is_votable' => false]);
        $chart = app(ChartService::class);

        $this->assertTrue($chart->vote($t1, request())['ok']);
        $this->assertFalse($chart->vote($t1, request())['ok'], 'one vote per track per week');
        $this->assertFalse($chart->vote($t2, request())['ok'], 'non-votable track');
        $this->assertSame(1, Vote::count());

        $ranking = $chart->ranking('weekly');
        $this->assertSame('Balkan', data_get($ranking->first(), 'track.title'));

        $snap = $chart->snapshot('weekly', ChartService::weekKey());
        $this->assertSame(1, $snap->entries()->count());
        $this->get('/sr/top-lista')->assertOk()->assertSee('Balkan');
    }
}

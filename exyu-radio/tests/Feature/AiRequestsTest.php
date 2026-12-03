<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiDecision;
use App\Models\Artist;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Services\Ai\AgentRunner;
use App\Services\Ai\AiGateway;
use App\Services\Ai\ListenerModeratorAgent;
use App\Services\Requests\RequestReplies;
use App\Services\Requests\RequestScheduler;
use App\Services\Requests\TrackMatcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

class AiRequestsTest extends TestCase
{
    private FakeAiGateway $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
    }

    private function track(string $artist, string $title, string $rights = 'cleared', array $attrs = []): Track
    {
        $a = Artist::firstOrCreate(['name' => $artist], ['slug' => Str::slug($artist).'-'.Str::random(4)]);

        return Track::create(array_merge(['artist_id' => $a->id, 'title' => $title, 'slug' => Str::slug($artist.' '.$title).'-'.Str::random(4), 'broadcast_rights' => $rights, 'is_requestable' => true], $attrs));
    }

    private function agent(string $mode = 'semi', array $cfg = []): AiAgent
    {
        $a = AiAgent::for(AiAgent::MODERATOR);
        $a->update(['is_enabled' => true, 'mode' => $mode, 'config' => array_merge($a->config, $cfg)]);

        return $a;
    }

    private function request(string $artist, string $title, array $attrs = []): MusicRequest
    {
        return MusicRequest::create(array_merge(['name' => 'Ana', 'artist_name' => $artist, 'track_title' => $title, 'status' => 'pending', 'locale' => 'sr',
            'ip_hash' => 'ip-'.Str::random(6), 'public_token' => Str::random(32)], $attrs));
    }

    private function process(MusicRequest $r): string
    {
        return app(ListenerModeratorAgent::class)->processRequest($r->fresh());
    }

    // ---------------------------------------------------------------- matcher

    public function test_matcher_handles_typos_cyrillic_aliases_and_swapped_fields(): void
    {
        $t = $this->track('Bijelo Dugme', 'Đurđevdan je a ja nisam s onom koju volim', 'cleared', ['aliases' => "Đurđevdan"]);
        $this->track('Riblja Čorba', 'Lutka sa naslovne strane');
        $this->assertSame('bijelo dugme', TrackMatcher::normalize('Бијело дугме'));
        $m = app(TrackMatcher::class);
        $this->assertSame($t->id, $m->candidates('bjelo dugme', 'Djurdjevdan')->first()['track']->id);
        $this->assertSame($t->id, $m->candidates('Бијело Дугме', 'Ђурђевдан')->first()['track']->id);
        $this->assertSame($t->id, $m->candidates('Djurdjevdan', 'Bijelo dugme')->first()['track']->id);
        $this->assertLessThan(0.6, $m->candidates('Metallica', 'One')->first()['score'] ?? 0);
    }

    // ---------------------------------------------------------------- request pipeline

    public function test_found_song_with_rights_is_queued_and_listener_is_told(): void
    {
        $this->agent('semi');
        $t = $this->track('Parni Valjak', 'Jesen u meni');
        $r = $this->request('parni valjak', 'jesen u meni');

        $this->assertSame('accepted', $this->process($r));
        $this->assertSame('approved', $r->fresh()->status);
        $this->assertSame('queued', $r->fresh()->processing_status);
        $this->assertDatabaseHas('request_queue', ['track_id' => $t->id, 'music_request_id' => $r->id, 'status' => 'queued']);
        $this->assertSame('queue', AiDecision::latest('id')->first()->decision);
        $this->assertSame([], $this->ai->requests, 'Exact match must not cost an AI call.');

        $this->get(lroute('requests.status', ['token' => $r->public_token], 'sr'))->assertOk()->assertSee('Vaša muzička želja je prihvaćena.');
        $this->assertStringContainsString('Pesma je pronađena u našoj bazi i čeka emitovanje.', RequestReplies::text('accepted', 'sr'));
    }

    public function test_unknown_song_is_never_queued(): void
    {
        $this->agent('auto');
        $this->track('Parni Valjak', 'Jesen u meni');
        $r = $this->request('Metallica', 'Enter Sandman');

        $this->assertSame('not_found', $this->process($r));
        $this->assertSame(0, RequestQueueItem::count());
        $this->assertSame('rejected', $r->fresh()->status);
        $this->assertStringContainsString('Nažalost, ovu pesmu trenutno nemamo u našoj muzičkoj biblioteci.', RequestReplies::text('not_found', 'sr'));
    }

    public function test_song_without_broadcast_rights_is_never_queued(): void
    {
        $this->agent('auto');
        $t = $this->track('Azra', 'Balkan', 'restricted');
        $this->assertSame('unavailable', $this->process($this->request('Azra', 'Balkan')));
        $this->assertSame(0, RequestQueueItem::count());

        $this->expectException(\RuntimeException::class);
        RequestQueueItem::enqueue($t);
    }

    public function test_expired_rights_block_the_queue(): void
    {
        $t = $this->track('Azra', 'Balkan', 'cleared', ['rights_expires_at' => now()->subDays(2)]);
        $this->assertFalse(RequestQueueItem::trackIsBroadcastable($t->fresh()));
    }

    public function test_duplicate_and_listener_limit(): void
    {
        $this->agent('semi', ['max_per_listener_day' => 1]);
        $this->track('EKV', 'Krug');
        $this->track('EKV', 'Zemlja');
        $this->assertSame('accepted', $this->process($this->request('EKV', 'Krug', ['ip_hash' => 'same'])));
        $this->assertSame('duplicate', $this->process($this->request('EKV', 'Krug')));
        $this->assertSame('limit_listener', $this->process($this->request('EKV', 'Zemlja', ['ip_hash' => 'same'])));
        $this->assertSame(1, RequestQueueItem::count());
    }

    public function test_manual_mode_only_suggests_and_moderator_can_override(): void
    {
        $this->agent('manual');
        $t = $this->track('Haustor', 'Ula ula');
        $r = $this->request('Haustor', 'Ula ula');

        $this->assertSame('escalated', $this->process($r));
        $this->assertSame(0, RequestQueueItem::count());
        $d = AiDecision::latest('id')->first();
        $this->assertSame('suggest_queue', $d->decision);
        $this->assertFalse($d->applied);
        $this->assertSame(RequestReplies::text('escalated', 'sr'), 'Vaš zahtev je prosleđen moderatoru.');

        $this->actingAsAdmin('moderator');
        $this->post(route('admin.ai.decisions.override', $d), ['action' => 'queue'])->assertRedirect();
        $this->assertDatabaseHas('request_queue', ['track_id' => $t->id, 'status' => 'queued']);
        $this->assertNotNull($d->fresh()->overridden_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ai_decision_overridden']);
    }

    public function test_agent_off_means_plain_manual_moderation(): void
    {
        $this->track('Parni Valjak', 'Jesen u meni');
        $r = $this->request('Parni Valjak', 'Jesen u meni');
        $this->assertSame('received', $this->process($r));
        $this->assertSame('pending', $r->fresh()->status);
        $this->assertSame(0, RequestQueueItem::count());
    }

    public function test_ambiguous_match_uses_ai_but_ai_can_only_pick_a_library_id(): void
    {
        $this->agent('semi', ['match_threshold' => 0.99]);
        $a = $this->track('Bajaga', 'Moji drugovi');
        $this->track('Bajaga', 'Moja Mala Nada');
        $this->ai->json(['track_id' => '999999', 'confidence' => 0.99, 'reason' => 'invented']); // not in the enum → ignored
        $r = $this->request('Bajaga', 'moji drugari');
        $reply = $this->process($r);
        $this->assertNotSame('accepted', $reply);
        $this->assertSame(0, RequestQueueItem::count());

        $this->ai->json(['track_id' => (string) $a->id, 'confidence' => 0.95, 'reason' => 'Isti naziv uz grešku.']);
        $r2 = $this->request('Bajaga', 'moji drugari');
        $this->assertSame('accepted', $this->process($r2));
        $this->assertDatabaseHas('request_queue', ['track_id' => $a->id]);
    }

    // ---------------------------------------------------------------- messages

    public function test_message_classification_semi_mode(): void
    {
        $agent = $this->agent('semi');
        $ok = ListenerMessage::create(['name' => 'Marko', 'message' => 'Pozdrav za sve iz Novog Sada!', 'status' => 'pending', 'locale' => 'sr', 'type' => 'message']);
        $this->ai->json(['category' => 'safe', 'confidence' => 0.97, 'reason' => 'Običan pozdrav.']);
        $d = app(ListenerModeratorAgent::class)->moderateMessage($ok);
        $this->assertSame('approve', $d->decision);
        $this->assertSame('approved', $ok->fresh()->status);

        $spam = ListenerMessage::create(['name' => 'X', 'message' => 'Kupite jeftino http://a.test http://b.test http://c.test', 'status' => 'pending', 'locale' => 'sr', 'type' => 'message']);
        $d = app(ListenerModeratorAgent::class)->moderateMessage($spam);
        $this->assertSame('rules', $d->source);

        $threat = ListenerMessage::create(['name' => 'Y', 'message' => 'Ubiću te ako ne pustiš pesmu', 'status' => 'pending', 'locale' => 'sr', 'type' => 'message']);
        $d = app(ListenerModeratorAgent::class)->moderateMessage($threat);
        $this->assertSame('escalate', $d->decision);
        $this->assertSame('pending', $threat->fresh()->status, 'Threats are never decided automatically.');
        $this->assertSame(1, count($this->ai->requests));
    }

    public function test_manual_mode_message_is_only_a_suggestion(): void
    {
        $this->agent('manual');
        $m = ListenerMessage::create(['name' => 'Marko', 'message' => 'Pozdrav svima!', 'status' => 'pending', 'locale' => 'sr', 'type' => 'message']);
        $this->ai->json(['category' => 'safe', 'confidence' => 0.99, 'reason' => 'ok']);
        $d = app(ListenerModeratorAgent::class)->moderateMessage($m);
        $this->assertSame('suggest_approve', $d->decision);
        $this->assertSame('pending', $m->fresh()->status);
    }

    // ---------------------------------------------------------------- kill switch, budgets, permissions

    public function test_kill_switch_stops_ai_calls_immediately(): void
    {
        $agent = $this->agent('semi');
        $this->actingAsAdmin('moderator');
        $this->post(route('admin.ai.agents.kill', $agent))->assertRedirect();
        $this->assertNotNull($agent->fresh()->killed_at);
        $this->assertSame('Agent je zaustavljen (kill switch).', app(AgentRunner::class)->blockReason($agent));

        $m = ListenerMessage::create(['name' => 'Marko', 'message' => 'Pozdrav!', 'status' => 'pending', 'locale' => 'sr', 'type' => 'message']);
        $this->assertNull(app(ListenerModeratorAgent::class)->moderateMessage($m));
        $this->assertSame([], $this->ai->requests);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ai_agent_killed']);

        // a moderator can stop, but cannot start the agent again
        $this->post(route('admin.ai.agents.toggle', $agent), ['enabled' => 1])->assertForbidden();
    }

    public function test_budget_limit_blocks_agent(): void
    {
        $agent = $this->agent('semi');
        $agent->update(['monthly_budget_usd' => 1]);
        \App\Models\AiRun::create(['agent' => 'moderator', 'task' => 'x', 'status' => 'success', 'model' => 'm', 'cost_usd' => 1.5]);
        $this->assertStringContainsString('budžet', app(AgentRunner::class)->blockReason($agent));

        $agent->update(['monthly_budget_usd' => 100, 'daily_request_limit' => 1]);
        $this->assertStringContainsString('dnevni limit', app(AgentRunner::class)->blockReason($agent));
    }

    public function test_editor_cannot_change_ai_settings_and_key_is_never_shown(): void
    {
        $this->actingAsAdmin('editor');
        $this->put(route('admin.ai.settings'), ['default_model' => 'claude-opus-5-5', 'monthly_budget_usd' => 5])->assertForbidden();

        $this->actingAsAdmin('super_admin');
        $this->put(route('admin.ai.settings'), ['enabled' => 1, 'api_key' => 'sk-ant-secret-value-123', 'default_model' => 'claude-sonnet-5-5', 'monthly_budget_usd' => 20])->assertRedirect();
        $stored = \Illuminate\Support\Facades\DB::table('site_settings')->where('key', 'ai.api_key')->value('value');
        $this->assertStringNotContainsString('sk-ant-secret-value-123', (string) $stored);
        $this->assertSame('sk-ant-secret-value-123', secret_setting('ai.api_key'));
        $this->get(route('admin.ai.index'))->assertOk()->assertDontSee('sk-ant-secret-value-123');
    }

    // ---------------------------------------------------------------- scheduler + drivers

    public function test_not_connected_queue_waits_and_automation_pull_api_works(): void
    {
        $this->agent('semi');
        $t = $this->track('Idoli', 'Retko te viđam sa devojkama', 'cleared', ['external_id' => 'X-77']);
        $item = RequestQueueItem::enqueue($t);
        $s = app(RequestScheduler::class);

        $s->tick();
        $this->assertSame('queued', $item->fresh()->status, 'Without a connected streaming system nothing is sent.');

        $token = 'tok_'.Str::random(40);
        StreamSetting::current()->forceFill(['request_driver' => 'automation_pull', 'automation_token_hash' => hash('sha256', $token)])->save();
        $s->tick();
        $this->assertSame('ready', $item->fresh()->status);

        $this->getJson('/api/v1/automation/requests', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->getJson('/api/v1/automation/requests', ['Authorization' => 'Bearer '.$token])->assertOk()
            ->assertJsonPath('items.0.id', $item->id)->assertJsonPath('items.0.external_id', 'X-77');
        $this->assertSame('sent', $item->fresh()->status);

        $this->postJson('/api/v1/automation/requests/'.$item->id.'/ack', ['status' => 'inserted'], ['Authorization' => 'Bearer '.$token])->assertOk()->assertJsonPath('status', 'confirmed');
        TrackHistory::create(['track_id' => $t->id, 'artist_name' => 'Idoli', 'track_title' => $t->title, 'raw_title' => 'Idoli - '.$t->title, 'played_at' => now()->addMinute(), 'source' => 'automation']);
        $s->tick();
        $this->assertSame('played', $item->fresh()->status);
    }

    public function test_kill_switch_pauses_sending(): void
    {
        $agent = $this->agent('semi');
        $item = RequestQueueItem::enqueue($this->track('Idoli', 'Rusija'));
        StreamSetting::current()->forceFill(['request_driver' => 'automation_pull', 'automation_token_hash' => hash('sha256', 'x')])->save();
        $agent->forceFill(['killed_at' => now(), 'is_enabled' => false])->save();
        app(RequestScheduler::class)->tick();
        $this->assertSame('queued', $item->fresh()->status);
    }

    public function test_azuracast_driver_sends_authenticated_requests_and_verifies(): void
    {
        $this->agent('semi');
        $t = $this->track('Električni Orgazam', 'Igra rokenrol cela Jugoslavija', 'cleared', ['external_id' => 'abc123']);
        $item = RequestQueueItem::enqueue($t);
        StreamSetting::current()->forceFill(['request_driver' => 'azuracast', 'request_api_url' => 'https://radio.example.test', 'request_station' => 'exyu',
            'request_api_key' => \Illuminate\Support\Facades\Crypt::encryptString('az-key')])->save();
        Http::fake([
            'radio.example.test/api/station/exyu' => Http::response(['name' => 'EXYU'], 200),
            'radio.example.test/api/station/exyu/request/abc123' => Http::response(['success' => true], 200),
            'radio.example.test/api/station/exyu/queue' => Http::response([['song' => ['id' => 'abc123']]], 200),
        ]);
        app(RequestScheduler::class)->tick();
        $this->assertSame('sent', $item->fresh()->status);
        Http::assertSent(fn ($r) => $r->hasHeader('X-API-Key', 'az-key') && str_contains($r->url(), '/request/abc123'));
        app(RequestScheduler::class)->tick();
        $this->assertSame('confirmed', $item->fresh()->status);
    }

    public function test_azuracast_refuses_plain_http(): void
    {
        StreamSetting::current()->forceFill(['request_driver' => 'azuracast', 'request_api_url' => 'http://radio.example.test', 'request_station' => 'exyu',
            'request_api_key' => \Illuminate\Support\Facades\Crypt::encryptString('az-key')])->save();
        Http::fake();
        $this->assertSame('error', app(RequestScheduler::class)->checkHealth()['state']);
        Http::assertNothingSent();
    }
}

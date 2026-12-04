<?php

namespace Tests\Feature;

use App\Livewire\Admin\ModerationQueue;
use App\Livewire\MessageForm;
use App\Livewire\RequestForm;
use App\Models\ListenerMessage;
use App\Models\ModerationLog;
use App\Models\MusicRequest;
use Livewire\Livewire;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    private function submitMessage(array $data, ?int $answer = null)
    {
        $c = Livewire::test(MessageForm::class)->set('issued', time() - 30);
        $answer ??= session('captcha.message')['answer'];

        return $c->set(array_merge(['name' => 'Marko', 'city' => 'Novi Sad', 'message' => 'Pozdrav za sve slušaoce!', 'accept' => true], $data))
            ->set('captcha_answer', (string) $answer)->call('submit');
    }

    public function test_message_goes_to_moderation_and_is_published_after_approval(): void
    {
        $this->submitMessage([])->assertHasNoErrors()->assertSet('sent', true);
        $msg = ListenerMessage::firstOrFail();
        $this->assertSame('pending', $msg->status);
        $this->get('/sr/poruke')->assertDontSee('Pozdrav za sve slušaoce!');

        $admin = $this->actingAsAdmin('moderator');
        Livewire::actingAs($admin)->test(ModerationQueue::class, ['type' => 'messages'])
            ->assertSee('Pozdrav za sve slušaoce!')
            ->call('setStatus', $msg->id, 'approved');

        $this->assertSame('approved', $msg->fresh()->status);
        $this->assertTrue(ModerationLog::where('moderatable_id', $msg->id)->exists());
        $this->get('/sr/poruke')->assertSee('Pozdrav za sve slušaoce!');
    }

    public function test_wrong_captcha_and_honeypot_are_rejected(): void
    {
        $this->submitMessage([], 999)->assertHasErrors('captcha_answer');
        $this->submitMessage(['website' => 'http://spam.test'])->assertHasErrors('captcha_answer');
        $this->assertSame(0, ListenerMessage::count());
    }

    public function test_profanity_is_flagged(): void
    {
        $this->submitMessage(['message' => 'Ovo je smeće od pesme'])->assertHasNoErrors();
        $msg = ListenerMessage::firstOrFail();
        $this->assertTrue($msg->is_flagged);
        $this->assertSame('pending', $msg->status);
    }

    public function test_profanity_can_be_blocked(): void
    {
        $this->setting('moderation.profanity_action', 'block', 'moderation');
        $this->submitMessage(['message' => 'Ovo je smeće od pesme'])->assertHasErrors('message');
        $this->assertSame(0, ListenerMessage::count());
    }

    public function test_rate_limit(): void
    {
        $this->setting('security.form_rate_per_minute', 2, 'security');
        $this->submitMessage([])->assertHasNoErrors();
        $this->submitMessage(['message' => 'Druga poruka ovde'])->assertHasNoErrors();
        $this->submitMessage(['message' => 'Treća poruka ovde'])->assertHasErrors('captcha_answer');
        $this->assertSame(2, ListenerMessage::count());
    }

    public function test_song_request_and_bulk_actions(): void
    {
        $c = Livewire::test(RequestForm::class)->set('issued', time() - 30);
        $c->set(['name' => 'Ana', 'artist_name' => 'Bijelo Dugme', 'track_title' => 'Đurđevdan', 'accept' => true])
            ->set('captcha_answer', (string) session('captcha.request')['answer'])->call('submit')->assertHasNoErrors();
        $req = MusicRequest::firstOrFail();
        $this->assertSame('pending', $req->status);

        $admin = $this->actingAsAdmin('moderator');
        Livewire::actingAs($admin)->test(ModerationQueue::class, ['type' => 'requests'])
            ->set('selected', [(string) $req->id])->call('bulk', 'approved')
            ->call('toggleFulfilled', $req->id);
        $this->assertSame('approved', $req->fresh()->status);
        $this->assertTrue($req->fresh()->is_fulfilled);
    }

    public function test_editor_cannot_moderate(): void
    {
        $this->actingAsAdmin('editor');
        $this->get('/admin/moderation/messages')->assertForbidden();
    }

    public function test_moderation_api_with_token(): void
    {
        ListenerMessage::create(['type' => 'greeting', 'name' => 'Iva', 'message' => 'Pozdrav iz Splita', 'locale' => 'sr', 'status' => 'pending']);
        $user = $this->makeUser('moderator');
        $token = $user->createToken('app', ['messages.moderate'])->plainTextToken;
        $this->getJson('/api/v1/moderation/pending', ['Authorization' => "Bearer $token"])->assertOk()->assertJsonPath('messages.0.name', 'Iva');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/moderation/pending')->assertUnauthorized();

        $readOnly = $user->createToken('ro', ['read'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/moderation/pending', ['Authorization' => "Bearer $readOnly"])->assertOk()->assertJsonMissingPath('messages');
    }
}

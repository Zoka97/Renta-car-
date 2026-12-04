<?php

namespace Tests\Feature;

use App\Livewire\Admin\ModerationQueue;
use App\Models\Artist;
use App\Models\Backup;
use App\Models\MonitorCheck;
use App\Models\MusicRequest;
use App\Models\RequestQueueItem;
use App\Models\SecurityLog;
use App\Models\Track;
use App\Models\User;
use App\Notifications\EmailChangedNotice;
use App\Services\Monitoring\Monitor;
use App\Support\SecurityLogger;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Regression tests for audit 2.5.0 phase 2 (P2): BUG-04 … BUG-08. */
class AuditFixesPhase2Test extends TestCase
{
    // ---------------------------------------------------------------- BUG-04 monitor + daily log

    public function test_monitor_and_system_page_read_the_daily_log(): void
    {
        $file = storage_path('logs/laravel-'.now()->format('Y-m-d').'.log');
        $existed = is_file($file);
        $before = $existed ? file_get_contents($file) : null;
        file_put_contents($file, '['.now()->format('Y-m-d H:i:s').'] '.app()->environment().".ERROR: AUDIT daily log probe {\"exception\":\"x\"}\n", FILE_APPEND);
        touch($file, time() + 5);
        try {
            app(Monitor::class)->run();
            $check = MonitorCheck::where('check', 'errors')->latest('id')->firstOrFail();
            $this->assertGreaterThanOrEqual(1, (int) $check->value);
            $this->assertNotSame('ok', $check->status);

            $this->actingAsAdmin();
            $this->get('/admin/system')->assertOk()->assertSee('AUDIT daily log probe')->assertSee(basename($file));
        } finally {
            $existed ? file_put_contents($file, $before) : @unlink($file);
        }
    }

    // ---------------------------------------------------------------- BUG-05 e-mail change

    public function test_email_change_requires_current_password_and_is_logged(): void
    {
        Notification::fake();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $u = $this->actingAsAdmin();
        $old = $u->email;

        $this->put('/admin/profile', ['name' => 'Novo Ime', 'email' => $old])->assertSessionHasNoErrors();
        $this->assertSame('Novo Ime', $u->fresh()->name, 'name changes without password');

        $this->put('/admin/profile', ['name' => 'Novo Ime', 'email' => 'novi@example.test'])->assertSessionHasErrors('current_password');
        $this->put('/admin/profile', ['name' => 'Novo Ime', 'email' => 'novi@example.test', 'current_password' => 'pogresna'])->assertSessionHasErrors('current_password');
        $this->assertSame($old, $u->fresh()->email);

        $this->put('/admin/profile', ['name' => 'Novo Ime', 'email' => 'Novi@Example.test', 'current_password' => 'TestPass12345'])->assertSessionHasNoErrors();
        $this->assertSame('novi@example.test', $u->fresh()->email);
        $log = SecurityLog::where('event', 'email_changed')->latest('id')->firstOrFail();
        $this->assertSame($u->id, $log->user_id);
        $this->assertSame($old, $log->meta['old_email']);
        Notification::assertSentOnDemand(EmailChangedNotice::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === $old);
    }

    // ---------------------------------------------------------------- BUG-06 now playing rate limit

    public function test_now_playing_allows_many_listeners_behind_one_ip(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/now-playing')->assertOk();
        }
    }

    // ---------------------------------------------------------------- BUG-07 approved requests are queued

    private function track(array $attrs = []): Track
    {
        $a = Artist::firstOrCreate(['slug' => 'bijelo-dugme-test'], ['name' => 'Bijelo dugme', 'kind' => 'band']);

        return Track::create($attrs + ['artist_id' => $a->id, 'title' => 'Lipe cvatu', 'slug' => uniqid('lipe'), 'broadcast_rights' => 'cleared', 'is_requestable' => true]);
    }

    private function request(array $attrs = []): MusicRequest
    {
        return MusicRequest::create($attrs + ['name' => 'Marko', 'artist_name' => 'Bijelo dugme', 'track_title' => 'Lipe cvatu', 'status' => 'pending', 'processing_status' => 'received', 'public_token' => str()->random(32)]);
    }

    public function test_manual_approval_queues_the_request_linked_to_the_listener(): void
    {
        $track = $this->track();
        $req = $this->request();
        $mod = $this->actingAsAdmin('moderator');

        Livewire::actingAs($mod)->test(ModerationQueue::class, ['type' => 'requests'])
            ->call('setStatus', $req->id, 'approved')
            ->assertSet('queueNotice', 'Pesma je dodata u red za emitovanje.');

        $req->refresh();
        $item = RequestQueueItem::where('music_request_id', $req->id)->firstOrFail();
        $this->assertSame($track->id, $item->track_id);
        $this->assertSame($track->id, $req->track_id);
        $this->assertSame('queued', $req->stage());

        // When the queue item is played, the listener's request becomes "Emitovan".
        $this->actingAsAdmin();
        $item->update(['status' => 'sent']);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->put('/admin/ai/queue/'.$item->id, ['action' => 'played'])->assertRedirect();
        $this->assertSame('played', $req->fresh()->stage());
    }

    public function test_approval_without_archive_track_or_rights_does_not_queue(): void
    {
        $this->track(['title' => 'Bez prava', 'broadcast_rights' => 'pending']);
        $noTrack = $this->request(['track_title' => 'Nepostojeća pesma']);
        $noRights = $this->request(['track_title' => 'Bez prava']);
        $mod = $this->actingAsAdmin('moderator');

        $lw = Livewire::actingAs($mod)->test(ModerationQueue::class, ['type' => 'requests']);
        $lw->call('setStatus', $noTrack->id, 'approved');
        $this->assertStringContainsString('nije pronađena', $lw->get('queueNotice'));
        $lw->call('setStatus', $noRights->id, 'approved');
        $this->assertStringContainsString('prava', $lw->get('queueNotice'));

        $this->assertSame(0, RequestQueueItem::count());
        $this->assertSame('approved', $noTrack->fresh()->stage());
        $this->assertSame('approved', $noRights->fresh()->stage());
    }

    public function test_duplicate_and_quick_approve(): void
    {
        $this->track();
        $first = $this->request();
        $second = $this->request(['name' => 'Ana']);
        $this->actingAsAdmin('moderator');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->post("/admin/moderation/requests/{$first->id}/quick", ['status' => 'approved'])->assertSessionHas('success', fn ($m) => str_contains($m, 'dodata u red'));
        $this->post("/admin/moderation/requests/{$second->id}/quick", ['status' => 'approved'])->assertSessionHas('success', fn ($m) => str_contains($m, 'Već u redu'));
        $this->assertSame(1, RequestQueueItem::count());
        $this->assertSame('queued', $second->fresh()->stage(), 'duplicate counts as "U redu čekanja"');

        // Approving again does not queue twice.
        $first->refresh()->moderate('approved');
        $this->assertSame(1, RequestQueueItem::count());
    }

    public function test_queue_button_and_manual_add_with_request_id(): void
    {
        $track = $this->track(['broadcast_rights' => 'pending']);
        $req = $this->request();
        $mod = $this->actingAsAdmin('moderator');
        $lw = Livewire::actingAs($mod)->test(ModerationQueue::class, ['type' => 'requests'])->call('setStatus', $req->id, 'approved');
        $this->assertSame(0, RequestQueueItem::count());

        // Rights cleared later → "U red".
        $track->update(['broadcast_rights' => 'cleared']);
        $lw->call('queue', $req->id)->assertSet('queueNotice', 'Pesma je dodata u red za emitovanje.');
        $this->assertSame($req->id, RequestQueueItem::firstOrFail()->music_request_id);

        // Manual add from the broadcast queue, linked to a request whose song is not in the archive.
        $other = $this->request(['track_title' => 'Nema je u arhivi']);
        $another = $this->track(['title' => 'Druga pesma']);
        $this->actingAsAdmin();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post('/admin/ai/queue', ['track_id' => $another->id, 'music_request_id' => $other->id])->assertSessionHas('success');
        $other->refresh();
        $this->assertSame('approved', $other->status);
        $this->assertSame('queued', $other->stage());
        $this->assertSame($another->id, $other->track_id);
    }

    // ---------------------------------------------------------------- BUG-08 backup_restored is never lost

    public function test_backup_restored_is_logged_even_if_the_restoring_user_is_not_in_the_backup(): void
    {
        $this->actingAsAdmin();
        $this->post('/admin/backups', ['type' => 'database'])->assertSessionHas('success');
        $backup = Backup::latest('id')->firstOrFail();

        $newcomer = $this->actingAsAdmin(); // created after the backup – absent from the restored database
        $this->post("/admin/backups/{$backup->id}/restore", ['password' => 'TestPass12345', 'confirm' => 1])->assertRedirect('/admin/login');

        $this->assertNull(User::where('email', $newcomer->email)->first());
        $log = SecurityLog::where('event', 'backup_restored')->latest('id')->firstOrFail();
        $this->assertNull($log->user_id);
        $this->assertSame($newcomer->email, $log->email);
        $this->assertSame($newcomer->email, $log->meta['restored_by_email']);
    }

    public function test_security_logger_keeps_events_for_missing_users(): void
    {
        SecurityLogger::log('password_changed', 'info', 999999, 'gone@example.test');
        $log = SecurityLog::latest('id')->firstOrFail();
        $this->assertSame('password_changed', $log->event);
        $this->assertNull($log->user_id);
        $this->assertSame(999999, $log->meta['user_id_missing']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\Media;
use App\Services\BackupService;
use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 2.5.0 – findings of the backup/restore test on a second installation. */
class BackupKeyTest extends TestCase
{
    protected function tearDown(): void
    {
        foreach (Backup::all() as $b) {
            @unlink(app(BackupService::class)->path($b));
        }
        parent::tearDown();
    }

    public function test_backup_from_another_app_key_is_stopped_unless_confirmed_and_2fa_is_reset(): void
    {
        $admin = $this->actingAsAdmin();
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->post('/admin/backups', ['type' => 'database'])->assertSessionHas('success');
        $backup = Backup::latest('id')->firstOrFail();
        $manifest = app(BackupService::class)->inspect(app(BackupService::class)->path($backup));
        $this->assertSame(BackupService::keyFingerprint(), $manifest['key_fingerprint']);
        $this->assertStringNotContainsString((string) config('app.key'), json_encode($manifest), 'The key itself is never stored.');

        // The same backup on an installation with another APP_KEY.
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertFalse(app(BackupService::class)->keyMatches($manifest));
        $this->post("/admin/backups/{$backup->id}/restore", ['password' => 'TestPass12345', 'confirm' => 1])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'APP_KEY'));
        $this->assertDatabaseMissing('security_logs', ['event' => 'backup_restored']);

        $this->post("/admin/backups/{$backup->id}/restore", ['password' => 'TestPass12345', 'confirm' => 1, 'ignore_key' => 1])->assertRedirect('/admin/login');
        $this->assertDatabaseHas('security_logs', ['event' => 'backup_restored']);
        $this->assertNull($admin->fresh()->two_factor_secret, '2FA is reset instead of breaking the login.');
    }

    public function test_failed_media_record_leaves_no_orphan_files(): void
    {
        Storage::fake('uploads');
        $img = imagecreatetruecolor(300, 200);
        $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
        imagejpeg($img, $path);
        try {
            app(MediaService::class)->store(new UploadedFile($path, 'proba.jpg', 'image/jpeg', null, true), null, 999999); // unknown user → FK error
        } catch (\Throwable) {
        }
        if (Media::count() === 0) {
            $this->assertSame([], Storage::disk('uploads')->allFiles(), 'Files are removed when the record cannot be saved.');
        } else {
            $this->markTestSkipped('This database does not enforce the foreign key.');
        }
    }
}

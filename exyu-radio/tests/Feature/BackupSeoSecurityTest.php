<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Backup;
use App\Models\SiteSetting;
use App\Services\BackupService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BackupSeoSecurityTest extends TestCase
{
    protected function tearDown(): void
    {
        foreach (Backup::all() as $b) {
            @unlink(app(BackupService::class)->path($b));
        }
        parent::tearDown();
    }

    public function test_backup_create_download_and_restore(): void
    {
        $article = Article::create(['title' => ['sr' => 'Sačuvaj me'], 'slug' => ['sr' => 'sacuvaj-me'], 'status' => 'published', 'published_at' => now()->subHour(), 'version' => 1]);
        $admin = $this->actingAsAdmin();

        $this->post('/admin/backups', ['type' => 'database'])->assertRedirect()->assertSessionHas('success');
        $backup = Backup::latest('id')->firstOrFail();
        $this->assertFileExists(app(BackupService::class)->path($backup));
        $this->get("/admin/backups/{$backup->id}/download")->assertOk()->assertDownload($backup->filename);

        $article->forceDelete();
        $this->assertSame(0, Article::withTrashed()->count());

        $this->post("/admin/backups/{$backup->id}/restore", ['password' => 'wrong', 'confirm' => 1])->assertSessionHas('error');
        $this->post("/admin/backups/{$backup->id}/restore", ['password' => 'TestPass12345', 'confirm' => 1])->assertRedirect('/admin/login');

        $this->assertSame('Sačuvaj me', Article::first()?->t('title'));
        $this->assertDatabaseHas('users', ['email' => $admin->email]);
        $this->assertDatabaseHas('security_logs', ['event' => 'backup_restored']);
        $this->assertGreaterThanOrEqual(2, Backup::count(), 'a safety backup is created before restore');
    }

    public function test_foreign_zip_is_rejected(): void
    {
        $this->actingAsAdmin();
        $zipPath = tempnam(sys_get_temp_dir(), 'z').'.zip';
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFromString('manifest.json', '{"app":"other"}');
        $zip->close();
        $this->post('/admin/backups-upload', ['file' => new UploadedFile($zipPath, 'x.zip', 'application/zip', null, true), 'password' => 'TestPass12345', 'confirm' => 1])
            ->assertSessionHas('error');
    }

    public function test_update_package_validation(): void
    {
        $this->actingAsAdmin();
        $zipPath = tempnam(sys_get_temp_dir(), 'u').'.zip';
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFromString('exyu-update.json', json_encode(['app' => 'exyu-radio', 'version' => '0.0.1']));
        $zip->close();
        $this->post('/admin/system/update', ['package' => new UploadedFile($zipPath, 'u.zip', 'application/zip', null, true), 'password' => 'TestPass12345'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'nije noviji'));
    }

    public function test_seo_manager_can_edit_seo_but_not_content(): void
    {
        $a = Article::create(['title' => ['sr' => 'SEO tekst'], 'slug' => ['sr' => 'seo-tekst'], 'status' => 'published', 'published_at' => now()->subHour(), 'version' => 1]);
        $this->actingAsAdmin('seo_manager');
        $this->get('/admin/seo')->assertOk();
        $this->get('/admin/redirects')->assertOk();
        $this->get('/admin/not-found')->assertOk();
        $this->get('/admin/articles')->assertForbidden();
        $this->put("/admin/seo/article/{$a->id}", ['seo' => ['sr' => ['title' => 'Posebni SEO naslov', 'description' => 'Opis za Google']]])->assertRedirect();
        $this->get('/sr/magazin/seo-tekst')->assertSee('Posebni SEO naslov')->assertSee('<meta name="description" content="Opis za Google">', false);
    }

    public function test_secret_settings_are_encrypted_at_rest(): void
    {
        $this->actingAsAdmin();
        $this->put('/admin/settings/mail', ['mail__password' => 'smtp-secret-123'])->assertRedirect();
        $raw = SiteSetting::where('key', 'mail.password')->value('value');
        $this->assertStringNotContainsString('smtp-secret-123', (string) json_encode($raw));
        $this->assertSame('smtp-secret-123', secret_setting('mail.password'));
    }

    public function test_audit_log_records_changes(): void
    {
        $this->actingAsAdmin();
        $this->post('/admin/categories', ['name' => ['sr' => 'Intervjui', 'en' => 'Interviews']])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_type' => \App\Models\Category::class]);
        $this->get('/admin/audit')->assertOk()->assertSee('Category');
    }

    public function test_privacy_erasure(): void
    {
        \App\Models\ListenerMessage::create(['type' => 'greeting', 'name' => 'Petar Petrović', 'message' => 'Pozdrav', 'locale' => 'sr', 'status' => 'approved']);
        $this->actingAsAdmin();
        $this->get('/admin/privacy?name=Petar+Petrovi%C4%87')->assertOk()->assertSee('Poruke slušalaca: 1');
        $this->post('/admin/privacy/erase', ['name' => 'Petar Petrović', 'confirm' => 1])->assertRedirect();
        $this->assertSame(0, \App\Models\ListenerMessage::count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'privacy.erase']);
        $this->assertDatabaseMissing('audit_logs', ['description' => 'Petar Petrović']);
    }
}

<?php

namespace Tests\Audit;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Audit probes: upload attacks, editor sanitisation, SQL injection inputs, mass assignment. Nothing here changes application code. */
class SecurityProbeAuditTest extends TestCase
{
    private function jpeg(): string
    {
        $im = imagecreatetruecolor(40, 30);
        imagefilledrectangle($im, 0, 0, 40, 30, imagecolorallocate($im, 200, 90, 20));
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    public function test_upload_attacks_are_rejected_or_neutralised(): void
    {
        Storage::fake('uploads');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAsAdmin();
        $php = "<?php echo 'pwned'; system(\$_GET['c']); ?>";

        $cases = [
            'php renamed to jpg' => UploadedFile::fake()->createWithContent('shell.jpg', $php),
            'php extension' => UploadedFile::fake()->createWithContent('shell.php', $this->jpeg()),
            'phtml' => UploadedFile::fake()->createWithContent('shell.phtml', $this->jpeg()),
            'svg with script' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'html' => UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>'),
            'htaccess' => UploadedFile::fake()->createWithContent('.htaccess', 'AddType application/x-httpd-php .jpg'),
        ];
        foreach ($cases as $label => $file) {
            $before = Media::count();
            $this->post('/admin/media', ['file' => $file]);
            $this->assertSame($before, Media::count(), "$label must be rejected");
        }

        // Real JPEG with PHP appended (polyglot) + traversal in the name: accepted, re-encoded, renamed.
        $this->post('/admin/media', ['file' => UploadedFile::fake()->createWithContent('../../../public/evil.php.jpg', $this->jpeg().$php)]);
        $m = Media::latest('id')->first();
        $this->assertNotNull($m);
        $this->assertStringNotContainsString('..', $m->path);
        $this->assertMatchesRegularExpression('/\.(jpg|webp)$/', $m->path);
        $this->assertStringNotContainsString('<?php', Storage::disk('uploads')->get($m->path), 'image must be re-encoded');
    }

    public function test_editor_html_is_sanitised(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAsAdmin();
        $evil = '<p>Tekst</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">x</a><iframe src="https://evil.example"></iframe><p style="background:url(javascript:alert(1))">s</p>';
        $this->post('/admin/articles', ['title' => ['sr' => 'AUDIT XSS'], 'body' => ['sr' => $evil], 'status' => 'draft']);
        $a = Article::latest('id')->first();
        $body = (string) $a->t('body', 'sr');
        foreach (['<script', 'onerror', 'javascript:', '<iframe'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $body, "editor HTML kept $bad");
        }
        $this->assertStringContainsString('Tekst', $body);
    }

    public function test_sql_injection_inputs_do_not_break_queries(): void
    {
        $this->actingAsAdmin();
        $payloads = ["'", '"', "' OR '1'='1", "1' UNION SELECT password FROM users-- ", '%', '\\', "1;DROP TABLE users", 'ʼ OR 1=1#'];
        $urls = ['/sr/pretraga?q=', '/en/search?q=', '/sr/muzicka-arhiva?q=', '/sr/magazin?q=', '/api/v1/tracks?q=', '/api/v1/articles?q=',
            '/admin/articles?q=', '/admin/tracks?q=', '/admin/users?q=', '/admin/search?q=', '/admin/audit?q=', '/admin/artists?q=',
            '/admin/tracks?sort=', '/admin/articles?sort=', '/admin/tracks?decade=', '/api/v1/tracks?page=', '/api/v1/history?limit='];
        $fails = [];
        foreach ($urls as $u) {
            foreach ($payloads as $p) {
                $r = $this->get($u.urlencode($p));
                if ($r->getStatusCode() >= 500 || str_contains((string) $r->getContent(), 'SQLSTATE')) {
                    $fails[] = $u.$p.' → '.$r->getStatusCode();
                }
            }
        }
        $this->assertSame([], $fails);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('users'));
    }

    public function test_mass_assignment_cannot_escalate(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $editor = $this->actingAsAdmin('editor');
        $this->put('/admin/profile', ['name' => 'Ed', 'email' => $editor->email, 'is_owner' => 1, 'is_active' => 1, 'roles' => [1], 'two_factor_secret' => null, 'password' => 'X']);
        $editor->refresh();
        $this->assertFalse((bool) $editor->is_owner);
        $this->assertFalse($editor->isSuperAdmin());
        $this->assertNotNull($editor->two_factor_secret);
    }

    /** Documents a finding: the e-mail of an admin account changes without the current password. */
    public function test_profile_email_change_requires_password(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $u = $this->actingAsAdmin();
        $this->put('/admin/profile', ['name' => $u->name, 'email' => 'takeover@example.test']);
        $this->assertNotSame('takeover@example.test', User::find($u->id)->email, 'FINDING: email changed without current password');
    }
}

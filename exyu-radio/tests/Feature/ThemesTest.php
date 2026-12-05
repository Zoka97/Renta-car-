<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Theme;
use App\Models\ThemeEvent;
use App\Services\Themes\ThemeManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class ThemesTest extends TestCase
{
    private const SLUG = 'test-theme-xyz';

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('themes/'.self::SLUG));
        File::deleteDirectory(public_path('themes/'.self::SLUG));
        foreach (glob(storage_path('app/theme-backups/'.self::SLUG.'-*')) ?: [] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function themes(): ThemeManager
    {
        return app(ThemeManager::class);
    }

    private function zip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'thm').'.zip';
        $z = new ZipArchive;
        $z->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $z->addFromString($name, $content);
        }
        $z->close();

        return $path;
    }

    private function manifest(array $extra = []): string
    {
        return json_encode(array_merge(['slug' => self::SLUG, 'name' => 'Test tema', 'version' => '1.0.0', 'stylesheets' => ['style.css'],
            'settings' => ['accent' => ['type' => 'color', 'label' => 'Akcent', 'default' => '#ff0000', 'css' => '--c-accent']]], $extra));
    }

    public function test_builtin_themes_are_registered_and_classic_is_default(): void
    {
        $this->themes()->sync();
        $this->assertTrue(Theme::where('slug', 'classic')->where('is_builtin', true)->exists());
        $this->assertTrue(Theme::where('slug', 'retro-pop-rock')->where('is_builtin', true)->exists());
        $this->assertSame('classic', $this->themes()->active()->slug);
        $this->get('/sr')->assertOk()->assertSee('theme-classic', false);
    }

    public function test_activate_and_revert_keep_content(): void
    {
        $this->themes()->sync();
        $admin = $this->actingAsAdmin('administrator');
        Article::create(['title' => ['sr' => 'Moj članak'], 'slug' => ['sr' => 'moj-clanak'], 'body' => ['sr' => '<p>x</p>'], 'status' => 'published', 'published_at' => now(), 'author_id' => $admin->id]);

        $this->post(route('admin.themes.activate', 'retro-pop-rock'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame('retro-pop-rock', Theme::where('is_active', true)->value('slug'));
        $this->assertFileExists(public_path('themes/retro-pop-rock/theme.css'));
        $home = $this->get('/sr')->assertOk();
        $home->assertSee('theme-retro-pop-rock', false)->assertSee('/themes/retro-pop-rock/theme.css', false)->assertSee('Moj članak');

        $this->post(route('admin.themes.revert'))->assertRedirect();
        $this->assertSame('classic', Theme::where('is_active', true)->value('slug'));
        $this->assertSame(1, Article::count());
        $this->assertTrue(ThemeEvent::where('action', 'reverted')->exists());
        $this->assertDatabaseHas('audit_logs', ['event' => 'theme_activated']);
    }

    public function test_preview_is_only_for_the_admin_session(): void
    {
        $this->themes()->sync();
        $this->actingAsAdmin('administrator');
        $this->get(route('admin.themes.preview', 'retro-pop-rock'))->assertRedirect();
        $this->get('/sr')->assertOk()->assertSee('theme-retro-pop-rock', false);
        $this->assertSame('classic', Theme::where('is_active', true)->value('slug'));
    }

    public function test_settings_are_validated_and_become_css_variables(): void
    {
        $this->themes()->sync();
        $this->actingAsAdmin('administrator');
        $t = Theme::where('slug', 'retro-pop-rock')->first();
        $this->put(route('admin.themes.settings.update', $t), ['settings' => ['accent' => '#123456', 'red' => 'red;}body{display:none', 'player_style' => 'vinyl', 'neon' => 1]])->assertRedirect();
        $t->refresh();
        $this->assertSame('#123456', $t->value('accent'));
        $this->assertSame('#9E3B26', strtoupper($t->value('red')), 'Invalid value falls back to the default.');
        $css = $this->themes()->cssVariables($t);
        $this->assertStringContainsString('#123456', $css);
        $this->assertStringNotContainsString('display:none', $css);
        $this->assertStringContainsString('player-vinyl', $this->themes()->bodyClasses($t));
        $this->get(route('admin.themes.settings', $t))->assertOk();
    }

    public function test_zip_install_update_and_remove(): void
    {
        $admin = $this->actingAsAdmin('super_admin');
        $file = UploadedFile::fake()->createWithContent('t.zip', file_get_contents($this->zip([
            self::SLUG.'/theme.json' => $this->manifest(), self::SLUG.'/assets/style.css' => 'body{color:red}',
            self::SLUG.'/views/components/section-header.blade.php' => '<h2>{{ $title ?? "" }}</h2>',
        ])));
        $this->post(route('admin.themes.install'), ['file' => $file, 'password' => 'TestPass12345'])->assertSessionHas('success');
        $this->assertTrue(Theme::where('slug', self::SLUG)->exists());
        $this->assertFileExists(public_path('themes/'.self::SLUG.'/style.css'));

        // same version without "update" is refused, newer version with update works and keeps a backup
        $again = $this->zip([self::SLUG.'/theme.json' => $this->manifest(['version' => '1.1.0']), self::SLUG.'/assets/style.css' => 'x{}']);
        $this->expectExceptionOnInstall($again, 'već instalirana');
        $this->themes()->install($again, $admin, true);
        $this->assertSame('1.1.0', Theme::where('slug', self::SLUG)->value('version'));
        $this->assertNotEmpty(glob(storage_path('app/theme-backups/'.self::SLUG.'-1.0.0-*.zip')));

        $this->delete(route('admin.themes.destroy', self::SLUG), ['password' => 'TestPass12345'])->assertSessionHas('success');
        $this->assertDirectoryDoesNotExist(base_path('themes/'.self::SLUG));
        $this->assertFalse(Theme::where('slug', self::SLUG)->exists());
    }

    private function expectExceptionOnInstall(string $zip, string $message): void
    {
        try {
            $this->themes()->install($zip);
            $this->fail('Install should have been refused.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_dangerous_packages_are_refused(): void
    {
        $m = [self::SLUG.'/theme.json' => $this->manifest()];
        $this->expectExceptionOnInstall($this->zip($m + [self::SLUG.'/assets/shell.php' => '<?php echo 1;']), 'Nedozvoljen tip');
        $this->expectExceptionOnInstall($this->zip($m + [self::SLUG.'/assets/x.php.css' => 'x']), 'Nedozvoljen tip');
        $this->expectExceptionOnInstall($this->zip($m + ['../evil.css' => 'x']), 'Nedozvoljena putanja');
        $this->expectExceptionOnInstall($this->zip($m + [self::SLUG.'/views/admin/dashboard.blade.php' => 'x']), 'administraciju');
        $this->expectExceptionOnInstall($this->zip($m + [self::SLUG.'/views/home.blade.php' => '@php system("id") @endphp']), 'nedozvoljen kod');
        $this->expectExceptionOnInstall($this->zip($m + [self::SLUG.'/views/home.blade.php' => '{{ DB::table("users")->get() }}']), 'nedozvoljen kod');
        $this->expectExceptionOnInstall($this->zip([self::SLUG.'/theme.json' => $this->manifest(['builtin' => true])]), 'ugrađena');
        $this->expectExceptionOnInstall($this->zip([self::SLUG.'/theme.json' => $this->manifest(['requires' => ['core' => '>=99.0.0']])]), 'zahteva verziju');
        $this->expectExceptionOnInstall($this->zip([self::SLUG.'/style.css' => 'x']), 'theme.json');
        $this->assertDirectoryDoesNotExist(base_path('themes/'.self::SLUG));
        $this->assertFalse(Theme::where('slug', self::SLUG)->exists());
    }

    public function test_only_super_admin_can_install_and_builtin_cannot_be_removed(): void
    {
        $this->themes()->sync();
        $this->actingAsAdmin('administrator');
        $this->post(route('admin.themes.install'), ['password' => 'x'])->assertForbidden();

        $this->actingAsAdmin('super_admin');
        $this->delete(route('admin.themes.destroy', 'retro-pop-rock'), ['password' => 'TestPass12345'])->assertSessionHas('error');
        $this->assertDirectoryExists(base_path('themes/retro-pop-rock'));
    }

    public function test_retro_homepage_sections_use_real_data_only(): void
    {
        $this->themes()->sync();
        $this->themes()->activate(Theme::where('slug', 'retro-pop-rock')->first());
        $html = $this->get('/sr')->assertOk()->getContent();
        // 2.8.0: empty sections (no archive years yet) are hidden; the requests/greetings block is always there.
        $this->assertStringNotContainsString('Muzika koja je obeležila generacije', $html);
        $this->assertStringContainsString('Muzičke želje i pozdravi', $html);
        $this->assertStringContainsString('data-np-strip', $html);
        // no stream configured → no fake LIVE badge rendered server-side
        $this->assertStringNotContainsString('>LIVE<', $html);
    }

    public function test_all_ready_made_palettes_are_complete_and_readable(): void
    {
        $this->themes()->sync();
        $t = Theme::where('slug', 'retro-pop-rock')->first();
        $this->assertSame([], $this->themes()->validateManifest($t->manifest));
        $this->assertSame(['vintage_rock', 'disco_80s', 'yugo_pop', 'classic_vinyl', 'retro_summer', 'exyu_retro'], array_keys($t->presets()));
        $this->assertCount(15, $t->palette());
        $colorKeys = collect($t->schema())->filter(fn ($d) => $d['type'] === 'color')->keys()->sort()->values()->all();
        foreach ($t->presets() as $key => $p) {
            $this->assertSame($colorKeys, collect($p['values'])->keys()->sort()->values()->all(), "$key sets every colour role");
            $weak = collect($this->themes()->contrastReport($t, $p['values']))->reject(fn ($c) => $c['ok'])->pluck('label')->all();
            $this->assertSame([], $weak, "$key has readable contrast");
        }
        $this->assertSame(21.0, ThemeManager::contrastRatio('#000000', '#ffffff'));
        $this->assertSame('vintage_rock', $t->activePreset(), 'Default colours are the Vintage Rock palette.');
    }

    public function test_palette_preview_does_not_save_and_one_click_apply_keeps_other_settings(): void
    {
        $this->themes()->sync();
        $t = Theme::where('slug', 'retro-pop-rock')->first();
        $this->themes()->activate($t);
        $this->actingAsAdmin('administrator');
        $this->put(route('admin.themes.settings.update', $t), ['settings' => array_merge($t->presets()['vintage_rock']['values'], ['player_style' => 'vinyl', 'font_display' => 'bungee'])]);

        $this->post(route('admin.themes.presets.preview', [$t, 'disco_80s']))->assertRedirect();
        $this->get('/sr')->assertOk()->assertSee('--c-accent:#D46783', false)->assertSee('PREGLED PALETE: Disco 80s');
        $this->assertSame('#E46A47', strtoupper($t->fresh()->value('accent')), 'Preview saves nothing.');
        $this->post(route('admin.themes.preview.stop'));
        $this->assertNull(session('theme_palette_preview'));

        $this->post(route('admin.themes.presets.apply', [$t, 'yugo_pop']))->assertRedirect(route('admin.themes.settings', $t));
        $t->refresh();
        $this->assertSame('yugo_pop', $t->activePreset());
        $this->assertSame('vinyl', $t->value('player_style'));
        $this->assertSame('bungee', $t->value('font_display'));
        $this->assertTrue(ThemeEvent::where('action', 'palette')->exists());

        // individual colour change → custom combination, with a readability warning when contrast is too weak
        $this->put(route('admin.themes.settings.update', $t), ['settings' => array_merge($t->settings, ['text' => '#3a2a2a'])])->assertSessionHas('warning');
        $this->assertNull($t->fresh()->activePreset());
        $this->get(route('admin.themes.settings', $t))->assertOk()->assertSee('Provera kontrasta')->assertSee('Slabo')->assertSee('Disco 80s');
    }

    public function test_illustrations_are_recoloured_with_the_palette(): void
    {
        $this->themes()->sync();
        $t = Theme::where('slug', 'retro-pop-rock')->first();
        $t->settings = $t->presets()['disco_80s']['values'];
        $imgs = $this->themes()->recoloredImages($t);
        $this->assertArrayHasKey('cassette', $imgs);
        $svg = base64_decode(substr($imgs['cassette'], strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('#D46783', $svg);
        $this->assertStringNotContainsString('#F26B1D', $svg);
        $this->assertStringContainsString('--rt-img-star:url("data:image/svg+xml;base64,', $this->themes()->cssVariables($t));
    }

    public function test_presets_in_packages_are_validated(): void
    {
        $bad = json_decode($this->manifest(['presets' => ['x' => ['name' => 'X', 'values' => ['accent' => 'red;}']]]]), true);
        $this->assertNotEmpty($this->themes()->validateManifest($bad));
        $bad = json_decode($this->manifest(['presets' => ['x' => ['name' => 'X', 'values' => ['nope' => '#ffffff']]]]), true);
        $this->assertNotEmpty($this->themes()->validateManifest($bad));
        $ok = json_decode($this->manifest(['presets' => ['x' => ['name' => 'X', 'values' => ['accent' => '#ffffff']]], 'contrast' => [['accent', 'accent', 1]]]), true);
        $this->assertSame([], $this->themes()->validateManifest($ok));
    }
}

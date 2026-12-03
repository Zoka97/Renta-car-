<?php

namespace Tests\Feature;

use App\Admin\Navigation;
use App\Models\MonitorCheck;
use App\Models\Page;
use Tests\TestCase;

/** 2.2.0: the administration is Serbian by default, with English as an option independent of the site language. */
class AdminLanguageTest extends TestCase
{
    public function test_admin_is_serbian_by_default(): void
    {
        $this->actingAsAdmin();
        $res = $this->get(route('admin.dashboard'))->assertOk();
        $res->assertSee('<html lang="sr"', false)->assertSee('Kontrolna tabla')->assertSee('Radio kontrolni centar')->assertSee('Jezik administracije');
        $res->assertDontSee('Radio Control Center');
    }

    public function test_switching_to_english_is_saved_per_user_and_translates_menus_and_messages(): void
    {
        $user = $this->actingAsAdmin();
        $this->post(route('admin.language'), ['locale' => 'en'])->assertRedirect();
        $this->assertSame('en', $user->fresh()->admin_locale);

        $res = $this->get(route('admin.dashboard'))->assertOk();
        $res->assertSee('<html lang="en"', false)->assertSee('Dashboard')->assertSee('Radio control center')->assertSee('Admin language');
        $res->assertDontSee('Kontrolna tabla')->assertDontSee('Jezik administracije');

        // Flash messages and validation errors follow the admin language.
        $this->post(route('admin.language'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
        $this->get(route('admin.modules.index'))->assertOk()->assertSee('Modules')->assertDontSee('Osnovni – uvek uključen');

        // Back to Serbian.
        $this->post(route('admin.language'), ['locale' => 'sr']);
        $this->get(route('admin.dashboard'))->assertSee('Kontrolna tabla');
    }

    public function test_default_admin_language_setting_and_user_choice_take_priority(): void
    {
        $this->setting('admin.default_locale', 'en', 'general');
        $user = $this->actingAsAdmin();
        $this->get(route('admin.dashboard'))->assertSee('<html lang="en"', false);

        $user->forceFill(['admin_locale' => 'sr'])->save();
        $this->get(route('admin.dashboard'))->assertSee('<html lang="sr"', false);
    }

    public function test_admin_language_does_not_change_the_site_language_or_content_language(): void
    {
        $user = $this->actingAsAdmin();
        $user->forceFill(['admin_locale' => 'en'])->save();
        $page = Page::create(['title' => ['sr' => 'Naslov na srpskom', 'en' => 'English title'], 'slug' => ['sr' => 'naslov-sr', 'en' => 'title-en'], 'status' => 'published', 'published_at' => now()]);

        // Content in the admin is shown in the main site language, whatever the interface language is.
        $this->get(route('admin.pages.index'))->assertOk()->assertSee('Naslov na srpskom')->assertSee('Pages');

        // The public site keeps its own language.
        $this->get('/sr')->assertOk()->assertSee('<html lang="sr', false);
        $this->assertNotNull($page->id);
    }

    public function test_stored_texts_are_saved_in_serbian_and_translated_on_display(): void
    {
        app()->setLocale('en');
        // sr_text() always writes the source language, whatever the current locale is.
        $this->assertSame('Ručno napravljen SEO izveštaj', sr_text('Ručno napravljen SEO izveštaj'));
        // stored_text() translates exact texts and templates with parameters.
        $this->assertSame('Errors in the last 24 h: 117.', stored_text('Grešaka u poslednja 24 h: 117.'));
        $this->assertSame('No backup has been made yet.', stored_text('Još nije napravljen nijedan backup.'));
        $this->assertSame('Licence …AB12 for Radio Test', stored_text('Licenca …AB12 za Radio Test'));
        $this->assertSame('Unknown free text', stored_text('Unknown free text'));

        // Monitoring results are measured and stored in Serbian even when an English admin triggers them.
        app(\App\Services\Monitoring\Monitor::class)->run();
        $this->assertSame('en', app()->getLocale());
        $msg = MonitorCheck::where('check', 'backup')->latest('id')->value('message');
        $this->assertSame('Još nema uspešnog backup-a.', $msg);

        // In Serbian, a text saved earlier in English is shown in Serbian.
        app()->setLocale('sr');
        $this->assertSame('Još nije napravljen nijedan backup.', stored_text('No backup has been made yet.'));
    }

    public function test_every_admin_text_has_an_english_translation(): void
    {
        $en = json_decode(file_get_contents(lang_path('admin/en.json')), true);
        $site = json_decode(file_get_contents(lang_path('en.json')), true);
        $roots = ['resources/views/admin', 'resources/views/components/admin', 'resources/views/livewire/admin', 'app/Http/Controllers/Admin', 'app/Admin', 'app/Livewire/Admin', 'app/Http/Middleware', 'app/Services', 'app/Modules', 'app/Models', 'app/Support'];
        $missing = [];
        foreach ($roots as $root) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($root), \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                preg_match_all("/(?:__|sr_text)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file->getPathname()), $m);
                foreach ($m[1] as $key) {
                    $key = stripslashes($key);
                    if (! isset($en[$key]) && ! isset($site[$key])) {
                        $missing[] = $key.'  ('.$file->getFilename().')';
                    }
                }
            }
        }
        $this->assertSame([], array_values(array_unique($missing)));

        // Placeholders survive translation.
        foreach ($en as $key => $value) {
            preg_match_all('/:[a-z_][a-z0-9_]*/', $key, $a);
            preg_match_all('/:[a-z_][a-z0-9_]*/', $value, $b);
            $this->assertEqualsCanonicalizing(array_unique($a[0]), array_unique($b[0]), "Placeholders in “{$key}”");
        }
    }

    public function test_the_twenty_menu_sections_are_translated(): void
    {
        $en = json_decode(file_get_contents(lang_path('admin/en.json')), true) + json_decode(file_get_contents(lang_path('en.json')), true);
        $nav = require config_path('admin_nav.php');
        $this->assertCount(20, $nav);
        foreach ($nav as $group => $g) {
            $this->assertArrayHasKey($group, $en, "Section “{$group}” has an English name");
            foreach ($g as $item) {
                if (isset($item['label'])) {
                    $this->assertArrayHasKey($item['label'], $en, "Menu item “{$item['label']}”");
                    foreach ($item['tabs'] ?? [] as $tab) {
                        $this->assertArrayHasKey($tab[1], $en, "Tab “{$tab[1]}”");
                    }
                }
            }
        }

        $user = $this->makeUser();
        $user->forceFill(['admin_locale' => 'en'])->save();
        app()->setLocale('en');
        $groups = Navigation::for($user)->groups();
        $this->assertArrayHasKey('Radio control center', $groups);
        $this->assertArrayHasKey('General settings', $groups);
    }

    public function test_unified_statuses_render_in_both_languages(): void
    {
        $html = fn () => collect(['active', 'not_connected', 'disabled', 'error'])->map(fn ($s) => (string) \Illuminate\Support\Facades\Blade::render('<x-admin.status :state="$s" />', ['s' => $s]))->implode(' ');
        app()->setLocale('sr');
        $sr = $html();
        foreach (['Aktivan', 'Nije povezan', 'Isključen', 'Greška'] as $label) {
            $this->assertStringContainsString($label, $sr);
        }
        app()->setLocale('en');
        $en = $html();
        foreach (['Active', 'Not Connected', 'Off', 'Error'] as $label) {
            $this->assertStringContainsString($label, $en);
        }
    }
}

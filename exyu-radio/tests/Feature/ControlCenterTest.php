<?php

namespace Tests\Feature;

use App\Admin\Navigation;
use App\Models\Article;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\Role;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Services\NotificationCenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ControlCenterTest extends TestCase
{
    public function test_every_navigation_item_and_tab_opens_for_super_admin(): void
    {
        $user = $this->actingAsAdmin();
        $user->forceFill(['is_owner' => true])->save(); // owner-only tabs (Licensing Manager) are included
        $nav = Navigation::for($user);
        $urls = [];
        foreach (config('admin_nav') as $items) {
            foreach ($items as $item) {
                $urls[] = route($item['route'], $item['params'] ?? []);
                foreach ($item['tabs'] ?? [] as $t) {
                    $urls[] = route($t[0], $t[3] ?? []);
                }
            }
        }
        $this->assertNotEmpty($nav->groups());
        foreach (array_unique($urls) as $url) {
            $res = $this->get($url);
            $this->assertSame(200, $res->status(), "$url → ".$res->status());
        }
        $this->assertCount(20, $nav->groups(), 'All twenty sidebar sections are visible to the super admin.');
    }

    public function test_navigation_respects_permissions_and_modules(): void
    {
        $mod = $this->actingAsAdmin('moderator');
        $groups = Navigation::for($mod)->groups();
        $labels = collect($groups)->flatten(1)->pluck('label');
        $this->assertTrue($labels->contains('Red za moderaciju'));
        $this->assertFalse($labels->contains('Dozvole'));
        $this->assertFalse($labels->contains('Oglašivači'));
        $this->get(route('admin.permissions'))->assertForbidden();
        $this->get(route('admin.moderation.queue'))->assertOk();

        // Disabling a module hides it and blocks its admin pages without touching data.
        $admin = $this->actingAsAdmin();
        $this->post(route('admin.modules.toggle', 'advertising'), ['enabled' => 0])->assertRedirect();
        $this->assertFalse(module_enabled('advertising'));
        $this->assertFalse(collect(Navigation::for($admin->fresh())->items())->pluck('label')->contains('Oglašivači'));
        $this->get(route('admin.advertisements.index'))->assertStatus(403)->assertSee('Modul je isključen');
        $this->post(route('admin.modules.toggle', 'advertising'), ['enabled' => 1]);
        $this->get(route('admin.advertisements.index'))->assertOk();
    }

    public function test_module_dependencies_core_and_coming_soon_are_enforced(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.modules.toggle', 'cms'), ['enabled' => 0])->assertSessionHas('error');
        $this->assertTrue(module_enabled('cms'));
        // All 2.0 modules are implemented; a planned module is simulated through config.
        config(['modules.planned_x' => ['name' => 'Planirani modul', 'description' => 'Test', 'status' => 'coming_soon', 'group' => 'system', 'default' => false]]);
        $this->post(route('admin.modules.toggle', 'planned_x'), ['enabled' => 1])->assertSessionHas('error');
        $this->assertFalse(module_enabled('planned_x'));
        $this->get(route('admin.coming-soon', 'planned_x'))->assertOk()->assertSee('Uskoro')->assertSee('nije implementiran');
        $this->get(route('admin.coming-soon', 'monitoring'))->assertNotFound();
        // AI module off → agents are blocked.
        $this->post(route('admin.modules.toggle', 'ai_seo'), ['enabled' => 0]); // depends on ai
        $this->post(route('admin.modules.toggle', 'ai'), ['enabled' => 0]);
        \App\Models\AiAgent::ensureDefaults();
        $agent = \App\Models\AiAgent::first();
        $this->assertStringContainsString('isključen', (string) app(\App\Services\Ai\AgentRunner::class)->blockReason($agent));
        $this->assertDatabaseHas('audit_logs', ['event' => 'module_disabled']);
    }

    public function test_dashboard_shows_real_data_and_not_connected_states(): void
    {
        $this->actingAsAdmin();
        $res = $this->get(route('admin.dashboard'))->assertOk();
        $res->assertSee('Nije povezan')->assertSee('Broj slušalaca dolazi isključivo sa streaming servera');
        $res->assertDontSee('ONLINE');

        StreamSetting::current()->forceFill(['is_enabled' => true, 'stream_url' => 'https://stream.example/live', 'status' => 'online', 'current_listeners' => 42, 'peak_listeners' => 90])->save();
        ListenerMessage::create(['name' => 'Ana', 'message' => 'Pozdrav svima', 'type' => 'greeting', 'status' => 'pending', 'ip_hash' => 'x']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('ONLINE')->assertSee('42')->assertSee('Rekord: 90');
    }

    public function test_dashboard_layout_is_saved_per_user(): void
    {
        $u = $this->actingAsAdmin();
        $this->postJson(route('admin.dashboard.layout'), ['order' => ['alerts', 'stream', 'bogus'], 'hidden' => ['visits']])->assertOk();
        $u->refresh();
        $this->assertSame(['alerts', 'stream'], $u->adminPref('dashboard.order'));
        $this->assertSame(['visits'], $u->adminPref('dashboard.hidden'));
        $keys = array_keys((new \App\Admin\Dashboard($u))->available());
        $this->assertSame(['alerts', 'stream'], array_slice($keys, 0, 2));
    }

    public function test_preferences_theme_density_and_text_size(): void
    {
        $u = $this->actingAsAdmin();
        $this->postJson(route('admin.preferences'), ['theme' => 'light', 'density' => 'compact', 'scale' => 1.1])->assertOk();
        $this->postJson(route('admin.preferences'), ['theme' => 'neon', 'density' => 'compact', 'scale' => 3])->assertUnprocessable();
        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('a-light', $html);
        $this->assertStringContainsString('a-compact', $html);
        $this->assertStringContainsString('--a-scale: 1.1', $html);
        $this->assertSame('light', $u->fresh()->adminPref('theme'));
    }

    public function test_global_search_covers_modules_and_respects_permissions(): void
    {
        $this->actingAsAdmin();
        $artist = \App\Models\Artist::create(['name' => 'Bijelo Dugme', 'slug' => 'bijelo-dugme']);
        Track::create(['title' => 'Đurđevdan', 'slug' => 'djurdjevdan', 'artist_id' => $artist->id]);
        MusicRequest::create(['name' => 'Marko', 'artist_name' => 'Bijelo Dugme', 'track_title' => 'Lipe cvatu', 'status' => 'pending', 'ip_hash' => 'x']);
        $json = $this->getJson(route('admin.search', ['q' => 'Dugme']))->assertOk()->json('groups');
        $labels = collect($json)->pluck('label');
        $this->assertTrue($labels->contains('Izvođači i bendovi'));
        $this->assertTrue($labels->contains('Pesme'));
        $this->assertTrue($labels->contains('Muzičke želje'));
        $settings = collect($this->getJson(route('admin.search', ['q' => 'SMTP']))->json('groups'))->firstWhere('label', 'Podešavanja');
        $this->assertNotNull($settings);

        // A moderator does not get music library or settings results.
        $this->actingAsAdmin('moderator');
        $labels = collect($this->getJson(route('admin.search', ['q' => 'Dugme']))->json('groups'))->pluck('label');
        $this->assertFalse($labels->contains('Pesme'));
        $this->assertTrue($labels->contains('Muzičke želje'));
    }

    public function test_recent_pages_and_saved_filters(): void
    {
        $u = $this->actingAsAdmin();
        $this->get(route('admin.articles.index', ['status' => 'draft']))->assertOk();
        $this->assertDatabaseHas('admin_recent_pages', ['user_id' => $u->id]);
        $this->post(route('admin.filters.store'), ['page' => 'admin.articles.index', 'name' => 'Nacrti', 'query' => 'status=draft&page=3'])->assertSessionHas('success');
        $f = \App\Models\SavedFilter::first();
        $this->assertSame(['status' => 'draft'], $f->query);
        $this->get(route('admin.articles.index'))->assertSee('Nacrti');
        $other = $this->actingAsAdmin('editor');
        $this->delete(route('admin.filters.destroy', $f))->assertForbidden();
    }

    public function test_notification_rules_control_recipients_priority_and_channels(): void
    {
        $admin = $this->actingAsAdmin();
        $mod = $this->makeUser('moderator');
        $editor = $this->makeUser('editor');
        $modRole = Role::where('name', 'moderator')->first();

        ListenerMessage::create(['name' => 'Ana', 'message' => 'x', 'type' => 'greeting', 'status' => 'pending', 'ip_hash' => 'x']);
        NotificationCenter::send('stream_down', 'Problem', 'Stream ne radi', null, 'k1', 60);
        $this->assertSame(1, $admin->fresh()->notifications()->where('data->event', 'stream_down')->count());
        NotificationCenter::send('stream_down', 'Problem', 'Stream ne radi', null, 'k1', 60); // throttled
        $this->assertSame(1, $admin->fresh()->notifications()->where('data->event', 'stream_down')->count());

        $rules = [];
        foreach (array_keys(NotificationCenter::EVENTS) as $e) {
            $rules[$e] = ['enabled' => 1, 'priority' => 'normal', 'channels' => ['database']];
        }
        $rules['system_error'] = ['priority' => 'low', 'channels' => ['database']]; // disabled
        $rules['backup_failed'] = ['enabled' => 1, 'priority' => 'critical', 'channels' => ['database'], 'role_ids' => [$modRole->id], 'user_ids' => [$editor->id]];
        $this->put(route('admin.notifications.rules.save'), ['rules' => $rules])->assertSessionHas('success');

        NotificationCenter::send('system_error', 'Greška', 'x');
        $this->assertSame(0, DB::table('notifications')->where('data->event', 'system_error')->count());
        NotificationCenter::send('backup_failed', 'Backup', 'nije uspeo');
        $to = DB::table('notifications')->where('data->event', 'backup_failed')->pluck('notifiable_id')->sort()->values()->all();
        $this->assertEqualsCanonicalizing([$mod->id, $editor->id], $to, 'Only the chosen role and the extra user receive it.');
        $n = DB::table('notifications')->where('data->event', 'backup_failed')->first();
        $this->assertSame('critical', json_decode($n->data, true)['priority']);

        $this->get(route('admin.notifications.index'))->assertOk()->assertSee('Problem');
        $ids = $admin->fresh()->notifications()->pluck('id')->all();
        $this->post(route('admin.notifications.bulk'), ['ids' => $ids, 'action' => 'delete'])->assertSessionHas('success');
        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_article_workflow_review_approve_publish(): void
    {
        $this->setting('workflow.articles', true, 'workflow');
        $author = $this->makeUser('editor');
        // A custom role that may only write own articles.
        $writerRole = Role::create(['name' => 'writer', 'label' => 'Pisac', 'description' => 'x', 'is_system' => false, 'requires_2fa' => false]);
        $writerRole->permissions()->sync(\App\Models\Permission::whereIn('name', ['dashboard.view', 'articles.manage_own'])->pluck('id'));
        $writer = $this->makeUser('writer');
        $this->actingAs($writer)->withSession(['2fa_passed' => true]);
        $a = Article::create(['title' => ['sr' => 'Priča o Lipe cvatu', 'en' => ''], 'slug' => ['sr' => 'prica', 'en' => ''], 'status' => 'draft', 'author_id' => $writer->id, 'version' => 1]);

        $this->post(route('admin.articles.workflow', $a), ['action' => 'approve'])->assertForbidden();
        $this->post(route('admin.articles.workflow', $a), ['action' => 'submit'])->assertSessionHas('success');
        $this->assertSame('submitted', $a->fresh()->review_status);
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $author->id)->where('data->event', 'article_review')->exists());

        // Editor (has review + approve + publish): cannot publish before approval.
        $this->actingAs($author)->withSession(['2fa_passed' => true]);
        $this->assertFalse(app(\App\Services\Workflow\ArticleWorkflow::class)->canPublish($a->fresh(), $author));
        $this->post(route('admin.articles.workflow', $a), ['action' => 'request_changes', 'note' => 'Dodaj izvore'])->assertSessionHas('success');
        $this->assertSame('changes_requested', $a->fresh()->review_status);
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $writer->id)->where('data->event', 'article_review')->exists());

        $this->actingAs($writer)->withSession(['2fa_passed' => true]);
        $this->post(route('admin.articles.workflow', $a), ['action' => 'submit']);
        $this->actingAs($author)->withSession(['2fa_passed' => true]);
        $this->post(route('admin.articles.workflow', $a), ['action' => 'review']);
        $this->post(route('admin.articles.workflow', $a), ['action' => 'approve']);
        $this->assertSame('approved', $a->fresh()->review_status);
        $this->assertTrue(app(\App\Services\Workflow\ArticleWorkflow::class)->canPublish($a->fresh(), $author));
        $this->assertSame(5, \App\Models\WorkflowTransition::where('subject_id', $a->id)->count());
        $this->get(route('admin.magazine'))->assertOk()->assertSee('Priča o Lipe cvatu');

        // Bulk publish now works for the approved article.
        $this->post(route('admin.articles.bulk'), ['ids' => [$a->id], 'action' => 'publish'])->assertSessionHas('success');
        $this->assertSame('published', $a->fresh()->status);
    }

    public function test_workflow_matrix_and_permission_matrix_update_roles(): void
    {
        $this->actingAsAdmin();
        $editor = Role::where('name', 'editor')->first();
        $mod = Role::where('name', 'moderator')->first();
        $this->put(route('admin.workflows.update'), ['enabled' => 1, 'steps' => ['review' => [$mod->id], 'approve' => [$editor->id], 'publish' => [$editor->id], 'create' => [$editor->id]]])->assertSessionHas('success');
        $this->assertTrue($mod->fresh()->permissions->contains('name', 'articles.review'));
        $this->assertFalse($editor->fresh()->permissions->contains('name', 'articles.review'));
        $this->assertTrue((bool) setting('workflow.articles'));

        $ids = $mod->fresh()->permissions->pluck('id')->all();
        $extra = \App\Models\Permission::where('name', 'ads.reports')->value('id');
        $matrix = Role::where('name', '!=', 'super_admin')->with('permissions')->get()->mapWithKeys(fn ($r) => [$r->id => $r->permissions->pluck('id')->all()])->all();
        $matrix[$mod->id] = array_merge($ids, [$extra]);
        $this->put(route('admin.permissions.update'), ['matrix' => $matrix])->assertSessionHas('success');
        $this->assertTrue($mod->fresh()->permissions->contains('name', 'ads.reports'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'role_permissions_updated']);
    }

    public function test_moderation_queue_quick_actions_and_quick_actions_page(): void
    {
        $this->actingAsAdmin('moderator');
        $m = ListenerMessage::create(['name' => 'Ana', 'message' => 'Pozdrav za Novi Sad', 'type' => 'greeting', 'status' => 'pending', 'ip_hash' => 'x']);
        $this->get(route('admin.moderation.queue'))->assertOk()->assertSee('Pozdrav za Novi Sad');
        $this->post(route('admin.moderation.quick', ['messages', $m->id]), ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $m->fresh()->status);
        $this->post(route('admin.moderation.quick', ['requests', 999999]), ['status' => 'approved'])->assertNotFound();
        $this->get(route('admin.quick-actions'))->assertOk()->assertSee('Moderacija na čekanju')->assertDontSee('Backup baze sada');
    }

    public function test_integrations_never_claim_unconfigured_connections(): void
    {
        $this->actingAsAdmin();
        $res = $this->get(route('admin.integrations'))->assertOk();
        $res->assertSee('Nije povezan');
        // Unified statuses only (Aktivan / Nije povezan / Isključen / Greška); every row reflects a real check.
        preg_match_all('/data-status="([a-z_]+)"/', $res->getContent(), $m);
        $this->assertNotEmpty($m[1]);
        $this->assertEmpty(array_diff($m[1], ['active', 'not_connected', 'disabled', 'error']));
        // The row of the (unconfigured) streaming server carries the Not Connected badge, never "Aktivan".
        $before = substr(explode('Streaming server (Icecast', $res->getContent())[0], -300);
        $this->assertStringContainsString('data-status="not_connected"', $before);
        $this->assertStringNotContainsString('Aktivan', $before);
    }

    public function test_help_and_logs_pages(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.help'))->assertOk()->assertSee('USER-GUIDE', false);
        $this->get(route('admin.help', 'ARCHITECTURE-2.0'))->assertOk()->assertSee('plan arhitekture', false);
        $this->get(route('admin.help', '..%2F.env'))->assertNotFound();
        $this->get(route('admin.logs'))->assertOk();
        $this->actingAsAdmin('editor');
        $this->get(route('admin.logs'))->assertForbidden();
    }
}

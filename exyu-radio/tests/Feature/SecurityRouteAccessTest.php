<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 2.5.0 security review: a user who may enter the administration but has NO permissions must be
 * refused on every protected admin route – whether the check is middleware or inside the controller.
 */
class SecurityRouteAccessTest extends TestCase
{
    /** Pages every logged-in admin user may open (own profile, own notifications, help…). */
    private const OPEN = [
        'admin.dashboard', 'admin.activity', 'admin.coming-soon', 'admin.help', 'admin.language', 'admin.license',
        'admin.login', 'admin.login.post', 'admin.logout', 'admin.password.request', 'admin.password.email', 'admin.password.update', 'admin.password.reset',
        'admin.2fa.challenge', 'admin.2fa.verify', 'admin.notifications.index', 'admin.notifications.bulk', 'admin.notifications.read', 'admin.notifications.open',
        'admin.preferences', 'admin.profile', 'admin.profile.update', 'admin.profile.password', 'admin.profile.2fa', 'admin.profile.2fa.confirm',
        'admin.profile.2fa.disable', 'admin.profile.2fa.enable', 'admin.profile.2fa.recovery', 'admin.quick-actions', 'admin.search',
        'admin.filters.store', 'admin.filters.destroy', 'admin.dashboard.layout', 'admin.notifications.test',
    ];

    public function test_user_without_permissions_is_refused_everywhere(): void
    {
        Role::create(['name' => 'bez_dozvola', 'label' => 'Bez dozvola']);
        $this->actingAsAdmin('bez_dozvola');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $leaks = [];
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! str_starts_with($name, 'admin.') || in_array($name, self::OPEN, true)) {
                continue;
            }
            $uri = preg_replace('/\{[a-z_]+\?\}/', '', $route->uri());
            $uri = preg_replace_callback('/\{([a-z_]+)\}/', fn ($m) => match ($m[1]) {
                'group' => 'general', 'type' => 'messages', 'module' => 'radio', 'locale' => 'sr', 'doc' => 'index', 'agent' => 'historian', default => '1',
            }, $uri);
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $status = $this->call($method, '/'.ltrim($uri, '/'))->getStatusCode();
                $checked++;
                // 403 = refused; 404 = the record does not exist; a redirect without performing anything is also safe – every redirect was reviewed in 2.5.0.
                if ($status >= 300 && $status < 400 && $method !== 'GET') {
                    $leaks[] = "$method /$uri ($name) → redirect (action may have run)";
                }
                if ($status < 300 || $status === 500) {
                    $leaks[] = "$method /$uri ($name) → $status";
                }
            }
        }
        $this->assertGreaterThan(300, $checked);
        $this->assertSame([], $leaks);
    }
}

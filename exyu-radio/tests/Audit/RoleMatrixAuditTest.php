<?php

namespace Tests\Audit;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Audit (not part of the regular suite): every built-in role calls every admin GET route.
 * Routes guarded by `can:` middleware are compared with the role's permissions; for routes
 * checked inside the controller the observed status is reported for review.
 *
 * Run: php artisan test tests/Audit/RoleMatrixAuditTest.php   → report in storage/framework/testing/role-matrix.json
 */
class RoleMatrixAuditTest extends TestCase
{
    public function test_role_matrix(): void
    {
        $roles = array_keys(config('exyu.roles'));
        $report = ['mismatch' => [], 'controller_checked' => [], 'counts' => []];
        foreach ($roles as $role) {
            $user = $this->makeUser($role);
            $allowed = $denied = 0;
            foreach (Route::getRoutes() as $route) {
                $name = (string) $route->getName();
                if (! str_starts_with($name, 'admin.') || ! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
                    continue;
                }
                if (in_array($name, ['admin.login', 'admin.password.request', 'admin.2fa.challenge'], true) || str_contains($name, 'callback')) {
                    continue;
                }
                $this->actingAs($user)->withSession(['2fa_passed' => true]);
                $status = $this->get('/'.$route->uri())->getStatusCode();
                $can = collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'can:'))->map(fn ($m) => substr($m, 4))->values();
                if ($status >= 500) {
                    $report['mismatch'][] = "$role GET /{$route->uri()} → $status (server error)";
                }
                if ($can->isNotEmpty()) {
                    $expected = $can->every(fn ($p) => $user->hasPermission($p));
                    $got = $status === 200;
                    if ($expected !== $got && ! ($expected && in_array($status, [302, 404], true))) {
                        $report['mismatch'][] = "$role GET /{$route->uri()} → $status, expected ".($expected ? 'allowed' : 'denied').' ('.$can->implode(',').')';
                    }
                } else {
                    $report['controller_checked'][$route->uri()][$role] = $status;
                }
                $status === 200 ? $allowed++ : $denied++;
            }
            $report['counts'][$role] = ['allowed' => $allowed, 'denied' => $denied];
        }
        @mkdir(storage_path('framework/testing'), 0775, true);
        file_put_contents(storage_path('framework/testing/role-matrix.json'), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->assertSame([], $report['mismatch']);
    }
}

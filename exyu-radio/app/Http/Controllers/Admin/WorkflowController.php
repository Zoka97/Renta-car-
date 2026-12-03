<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Workflow\ArticleWorkflow;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\Request;

/** Who creates, who reviews, who approves and who publishes – one matrix of roles × workflow steps. */
class WorkflowController extends Controller
{
    public function edit()
    {
        $roles = Role::with('permissions')->orderByDesc('is_system')->orderBy('label')->get();

        return view('admin.workflows.edit', ['roles' => $roles, 'steps' => ArticleWorkflow::STEPS, 'enabled' => ArticleWorkflow::enabled()]);
    }

    public function update(Request $request, Settings $settings)
    {
        $request->validate(['steps' => 'nullable|array', 'steps.*' => 'array', 'steps.*.*' => 'integer|exists:roles,id']);
        $settings->set('workflow.articles', $request->boolean('enabled'), 'workflow');
        $changes = [];
        foreach (ArticleWorkflow::STEPS as $step => $def) {
            $perm = Permission::where('name', $def['perm'])->first();
            if (! $perm) {
                continue;
            }
            $want = array_map('intval', (array) $request->input("steps.$step", []));
            foreach (Role::where('name', '!=', 'super_admin')->get() as $role) {
                $has = $role->permissions()->where('permissions.id', $perm->id)->exists();
                if (in_array($role->id, $want, true) && ! $has) {
                    $role->permissions()->attach($perm->id);
                    $changes[] = "+{$role->label}: {$def['label']}";
                } elseif (! in_array($role->id, $want, true) && $has) {
                    $role->permissions()->detach($perm->id);
                    $changes[] = "−{$role->label}: {$def['label']}";
                }
            }
        }
        Audit::log('workflow_updated', null, sr_text('Radni tok članaka :request:changes', ['request' => ($request->boolean('enabled') ? sr_text('uključen') : sr_text('isključen')), 'changes' => ($changes ? '; '.implode(', ', $changes) : '')]));

        return back()->with('success', __('Radni tok je sačuvan.'));
    }
}

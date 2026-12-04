<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Permissions: matrix of all roles × all permissions (editable, audited). Super Admin always keeps every permission. */
class PermissionController extends Controller
{
    public function index()
    {
        return view('admin.permissions.index', [
            'roles' => Role::with('permissions:id')->withCount('users')->orderByDesc('is_system')->orderBy('label')->get(),
            'groups' => Permission::orderBy('group')->orderBy('name')->get()->groupBy('group'),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate(['matrix' => 'nullable|array', 'matrix.*' => 'array', 'matrix.*.*' => 'integer|exists:permissions,id']);
        $changed = [];
        foreach (Role::where('name', '!=', 'super_admin')->with('permissions:id')->get() as $role) {
            $want = array_map('intval', (array) $request->input('matrix.'.$role->id, []));
            $had = $role->permissions->pluck('id')->all();
            sort($want);
            sort($had);
            if ($want !== $had) {
                $role->permissions()->sync($want);
                $added = Permission::whereIn('id', array_diff($want, $had))->pluck('name')->all();
                $removed = Permission::whereIn('id', array_diff($had, $want))->pluck('name')->all();
                Audit::log('role_permissions_updated', $role, sr_text('Dozvole uloge „:label“ izmenjene (matrica)', ['label' => $role->label]), ['removed' => $removed], ['added' => $added]);
                $changed[] = $role->label;
            }
        }

        return back()->with('success', $changed ? __('Sačuvano: :changed.', ['changed' => implode(', ', $changed)]) : __('Nema izmena.'));
    }
}

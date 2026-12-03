<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount('users', 'permissions')->orderBy('id')->get(), 'total' => Permission::count()]);
    }

    public function create()
    {
        return $this->form(new Role(['requires_2fa' => true]));
    }

    public function edit(Role $role)
    {
        return $this->form($role);
    }

    private function form(Role $role)
    {
        return view('admin.roles.form', [
            'role' => $role,
            'groups' => Permission::orderBy('id')->get()->groupBy('group'),
            'selected' => old('permissions', $role->exists ? $role->permissions()->pluck('permissions.id')->all() : []),
        ]);
    }

    private function validated(Request $request, ?Role $role): array
    {
        return $request->validate([
            'name' => $role?->is_system ? 'nullable' : ['required', 'regex:/^[a-z][a-z0-9_]{2,40}$/', Rule::unique('roles')->ignore($role?->id)],
            'label' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array', 'permissions.*' => 'integer|exists:permissions,id',
        ]);
    }

    public function store(Request $request)
    {
        $d = $this->validated($request, null);
        $role = Role::create(['name' => $d['name'], 'label' => $d['label'], 'description' => $d['description'] ?? null, 'is_system' => false, 'requires_2fa' => $request->boolean('requires_2fa')]);
        $role->permissions()->sync($d['permissions'] ?? []);

        return redirect()->route('admin.roles.edit', $role)->with('success', __('Uloga je kreirana.'));
    }

    public function update(Request $request, Role $role)
    {
        $d = $this->validated($request, $role);
        $role->fill(['label' => $d['label'], 'description' => $d['description'] ?? null, 'requires_2fa' => $request->boolean('requires_2fa')]);
        if (! $role->is_system) {
            $role->name = $d['name'];
        }
        $role->save();
        if ($role->name !== 'super_admin') {
            $role->permissions()->sync($d['permissions'] ?? []);
        }

        return back()->with('success', __('Uloga je sačuvana.'));
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', __('Sistemske uloge se ne mogu brisati.'));
        }
        if ($role->users()->exists()) {
            return back()->with('error', __('Uloga je dodeljena korisnicima.'));
        }
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', __('Uloga je obrisana.'));
    }
}

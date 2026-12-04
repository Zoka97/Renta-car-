<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    private function assignableRoles()
    {
        return Role::orderBy('id')->get()->filter(fn ($r) => $r->name !== 'super_admin' || auth()->user()->isSuperAdmin());
    }

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")))
            ->when($request->query('role'), fn ($q, $r) => $q->whereHas('roles', fn ($w) => $w->where('name', $r)))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::pluck('label', 'name')]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function edit(User $user)
    {
        $this->guardSuper($user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->assignableRoles()]);
    }

    private function guardSuper(User $user): void
    {
        abort_if($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403, __('Samo Super Admin može menjati Super Admin naloge.'));
        // The owner account can be changed only by the owner (not by other Super Admins).
        abort_if($user->is_owner && $user->id !== auth()->id(), 403, __('Vlasnički nalog može menjati samo vlasnik.'));
    }

    private function rules(?User $user): array
    {
        return [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
            'roles' => 'required|array|min:1',
            'roles.*' => ['integer', Rule::in($this->assignableRoles()->pluck('id')->all())],
            'bio' => 'nullable|string|max:2000',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));
        $user = User::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'password' => $data['password'], 'bio' => $data['bio'] ?? null, 'is_active' => $request->boolean('is_active')]);
        $user->forceFill(['password_changed_at' => now()])->save();
        $user->roles()->sync($data['roles']);

        return redirect()->route('admin.users.index')->with('success', __('Korisnik je kreiran. Pošaljite mu podatke za prijavu bezbednim kanalom.'));
    }

    public function update(Request $request, User $user)
    {
        $this->guardSuper($user);
        $data = $request->validate($this->rules($user));
        $isSelf = $user->id === auth()->id();
        $user->fill(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'bio' => $data['bio'] ?? null]);
        if (! $isSelf) {
            $user->is_active = $request->boolean('is_active');
        }
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->password_changed_at = now();
            SecurityLogger::log('password_changed', 'warning', $user->id, $user->email, ['by' => auth()->id()]);
        }
        $user->save();
        // Never let the last super admin lose the role.
        $superId = Role::where('name', 'super_admin')->value('id');
        $roles = $data['roles'];
        if ($user->isSuperAdmin() && ! in_array($superId, $roles) && User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->count() <= 1) {
            $roles[] = $superId;
        }
        if ($user->is_owner && ! in_array($superId, $roles)) {
            $roles[] = $superId; // the owner always stays Super Admin
        }
        $user->roles()->sync($roles);

        return back()->with('success', __('Korisnik je sačuvan.'));
    }

    public function destroy(User $user)
    {
        $this->guardSuper($user);
        if ($user->id === auth()->id()) {
            return back()->with('error', __('Ne možete obrisati sopstveni nalog.'));
        }
        if ($user->is_owner) {
            return back()->with('error', __('Vlasnički nalog se ne može obrisati. Prvo prenesite vlasništvo.'));
        }
        if ($user->isSuperAdmin() && User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->count() <= 1) {
            return back()->with('error', __('Ovo je jedini Super Admin.'));
        }
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', __('Korisnik je obrisan. Njegovi članci ostaju (bez autora).'));
    }

    /** The owner hands ownership to another active Super Admin with 2FA (password confirmation). */
    public function transferOwnership(Request $request, User $user)
    {
        $request->validate(['password' => 'required|current_password']);
        if (! $user->isSuperAdmin() || ! $user->is_active || ! $user->hasTwoFactorEnabled() || $user->is_owner) {
            return back()->with('error', __('Vlasništvo se može preneti samo na aktivan Super Admin nalog sa uključenom 2FA.'));
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            User::where('is_owner', true)->update(['is_owner' => false]);
            $user->forceFill(['is_owner' => true])->save();
        });
        SecurityLogger::log('ownership_transferred', 'warning', $user->id, $user->email, ['from' => auth()->id()]);
        \App\Support\Audit::log('ownership_transferred', $user, sr_text('Vlasništvo preneto na :email', ['email' => $user->email]));

        return redirect()->route('admin.users.index')->with('success', __('Vlasništvo je preneto na :name. Vi ostajete Super Admin.', ['name' => $user->name]));
    }

    public function resetTwoFactor(User $user)
    {
        $this->guardSuper($user);
        abort_if($user->is_owner, 403, __('2FA vlasnika se resetuje samo komandom na serveru (php artisan exyu:reset-2fa).'));
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        SecurityLogger::log('2fa_reset', 'warning', $user->id, $user->email, ['by' => auth()->id()]);

        return back()->with('success', __('2FA je resetovan. Korisnik će pri sledećoj prijavi ponovo podesiti aplikaciju.'));
    }
}

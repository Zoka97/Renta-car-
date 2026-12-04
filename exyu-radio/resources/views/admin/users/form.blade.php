<x-admin.layout :title="$user->exists ? __('Korisnik: ').$user->name : __('Novi korisnik')">
    <x-slot:actions><a href="{{ route('admin.users.index') }}" class="a-btn a-btn-ghost">{{ __('← Korisnici') }}</a></x-slot:actions>
    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_320px]">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="a-card grid gap-4 p-5 sm:grid-cols-2">
            @csrf @if ($user->exists) @method('PUT') @endif
            <x-admin.field :f="['name' => 'name', 'label' => __('Ime i prezime'), 'required' => true, 'span' => '']" :value="$user->name" />
            <x-admin.field :f="['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'required' => true, 'span' => '']" :value="$user->email" />
            <div><label class="a-label">{{ $user->exists ? __('Nova lozinka (prazno = bez promene)') : __('Lozinka') }}</label><input type="password" name="password" autocomplete="new-password" class="a-input"><p class="a-help">{{ __('Min. 12 znakova, velika i mala slova i broj.') }}</p></div>
            <div><label class="a-label">{{ __('Ponovite lozinku') }}</label><input type="password" name="password_confirmation" autocomplete="new-password" class="a-input"></div>
            <div class="sm:col-span-2">
                <p class="a-label">{{ __('Uloge *') }}</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($roles as $r)
                        <label class="flex items-start gap-2 rounded-lg border border-line p-3 text-sm"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array($r->id, old('roles', $user->exists ? $user->roles->pluck('id')->all() : [])))>
                            <span><span class="font-semibold text-cream">{{ __((string) ($r->label)) }}</span> @if ($r->requires_2fa)<span class="badge badge-orange">{{ __('2FA') }}</span>@endif<br><span class="text-xs text-muted">{{ stored_text($r->description) }}</span></span></label>
                    @endforeach
                </div>
            </div>
            <x-admin.field :f="['name' => 'bio', 'label' => __('Kratka biografija (autor članaka)'), 'type' => 'textarea']" :value="$user->bio" />
            @if ($user->id !== auth()->id())<x-admin.field :f="['name' => 'is_active', 'label' => __('Nalog je aktivan'), 'type' => 'checkbox']" :value="$user->is_active" />@endif
            <div class="sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button></div>
        </form>
        @if ($user->exists)
            <div class="space-y-4">
                <div class="a-card p-5 text-sm">
                    <p class="a-label">{{ __('Bezbednost') }}</p>
                    <p>{{ __('2FA:') }} {{ $user->hasTwoFactorEnabled() ? __('uključen od ').$user->two_factor_confirmed_at->format('d.m.Y') : __('nije uključen') }}</p>
                    <p class="text-xs text-muted">{{ __('Poslednja prijava:') }} {{ $user->last_login_at?->format('d.m.Y H:i') ?? __('nikad') }}</p>
                    @if ($user->hasTwoFactorEnabled() && ! $user->is_owner)
                        <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" class="mt-3" onsubmit="return window.confirm(@js(__('Resetovati 2FA (npr. izgubljen telefon)?')))">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Resetuj 2FA') }}</button></form>
                    @endif
                </div>
                @if ($user->is_owner)
                    <div class="a-card border-gold/40 p-5 text-sm"><span class="badge badge-gold">{{ __('Vlasnik sistema') }}</span><p class="mt-2 text-muted">{{ __('Vlasnički nalog ne može obrisati, deaktivirati niti degradirati nijedan drugi administrator. Vlasnik upravlja licencama i može preneti vlasništvo na drugog Super Admina.') }}</p></div>
                @endif
                @if (auth()->user()->isOwner() && ! $user->is_owner && $user->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.users.transfer-ownership', $user) }}" class="a-card space-y-2 p-5 text-sm" onsubmit="return window.confirm(@js(__('Preneti vlasništvo sistema na :name? Vi ostajete Super Admin, ali gubite upravljanje licencama.', ['name' => $user->name])))">
                        @csrf
                        <p class="a-label">{{ __('Prenos vlasništva') }}</p>
                        <p class="text-xs text-muted">{{ __('Moguće samo na aktivan Super Admin nalog sa uključenom 2FA.') }}</p>
                        <input type="password" name="password" required placeholder="{{ __('Vaša lozinka') }}" class="a-input" autocomplete="current-password">
                        @error('password')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                        <button class="a-btn a-btn-ghost w-full">{{ __('Prenesi vlasništvo') }}</button>
                    </form>
                @endif
                @if ($user->id !== auth()->id() && ! $user->is_owner)
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return window.confirm(@js(__('Obrisati korisnika?')))" class="a-card p-5">@csrf @method('DELETE')<button class="a-btn a-btn-danger w-full">{{ __('Obriši korisnika') }}</button></form>
                @endif
            </div>
        @endif
    </div>
</x-admin.layout>

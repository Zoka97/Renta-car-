<x-admin.layout :title="__('Moj profil')">
    <x-slot:actions><a href="{{ route('admin.profile.2fa') }}" class="a-btn a-btn-ghost">{{ __('Dvofaktorska zaštita') }}</a></x-slot:actions>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="a-card grid gap-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-display text-xl text-cream">{{ __('Podaci') }}</h2>
            <x-admin.field :f="['name' => 'name', 'label' => __('Ime i prezime (prikazuje se kao autor)'), 'required' => true]" :value="$user->name" />
            <x-admin.field :f="['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'required' => true]" :value="$user->email" />
            <div><label class="a-label" for="profile_current_password">{{ __('Trenutna lozinka (samo za promenu emaila)') }}</label><input id="profile_current_password" type="password" name="current_password" class="a-input" autocomplete="current-password">@error('current_password')<p class="a-error">{{ $message }}</p>@enderror</div>
            <x-admin.field :f="['name' => 'bio', 'label' => __('Kratka biografija autora'), 'type' => 'textarea']" :value="$user->bio" />
            <x-admin.field :f="['name' => 'avatar_media_id', 'label' => __('Fotografija'), 'type' => 'media']" :value="$user->avatar_media_id" />
            <p class="text-xs text-muted">{{ __('Uloge:') }} {{ $user->roles->pluck('label')->join(', ') }}</p>
            <div><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button></div>
        </form>
        <form method="POST" action="{{ route('admin.profile.password') }}" class="a-card grid content-start gap-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-display text-xl text-cream">{{ __('Promena lozinke') }}</h2>
            <div><label class="a-label">{{ __('Trenutna lozinka') }}</label><input type="password" name="current_password" required class="a-input" autocomplete="current-password"></div>
            <div><label class="a-label">{{ __('Nova lozinka') }}</label><input type="password" name="password" required class="a-input" autocomplete="new-password"><p class="a-help">{{ __('Najmanje 12 znakova, velika i mala slova i broj.') }}</p></div>
            <div><label class="a-label">{{ __('Ponovite novu lozinku') }}</label><input type="password" name="password_confirmation" required class="a-input" autocomplete="new-password"></div>
            <p class="text-xs text-muted">{{ __('Poslednja promena: :user · poslednja prijava:', ['user' => $user->password_changed_at?->format('d.m.Y H:i') ?? 'nepoznato']) }} {{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</p>
            <div><button class="a-btn a-btn-primary">{{ __('Promeni lozinku') }}</button></div>
        </form>
    </div>
</x-admin.layout>

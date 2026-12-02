<x-admin.layout title="Moj profil">
    <x-slot:actions><a href="{{ route('admin.profile.2fa') }}" class="a-btn a-btn-ghost">Dvofaktorska zaštita</a></x-slot:actions>
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="a-card grid gap-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-display text-xl text-cream">Podaci</h2>
            <x-admin.field :f="['name' => 'name', 'label' => 'Ime i prezime (prikazuje se kao autor)', 'required' => true]" :value="$user->name" />
            <x-admin.field :f="['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]" :value="$user->email" />
            <x-admin.field :f="['name' => 'bio', 'label' => 'Kratka biografija autora', 'type' => 'textarea']" :value="$user->bio" />
            <x-admin.field :f="['name' => 'avatar_media_id', 'label' => 'Fotografija', 'type' => 'media']" :value="$user->avatar_media_id" />
            <p class="text-xs text-muted">Uloge: {{ $user->roles->pluck('label')->join(', ') }}</p>
            <div><button class="a-btn a-btn-primary">Sačuvaj</button></div>
        </form>
        <form method="POST" action="{{ route('admin.profile.password') }}" class="a-card grid content-start gap-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-display text-xl text-cream">Promena lozinke</h2>
            <div><label class="a-label">Trenutna lozinka</label><input type="password" name="current_password" required class="a-input" autocomplete="current-password"></div>
            <div><label class="a-label">Nova lozinka</label><input type="password" name="password" required class="a-input" autocomplete="new-password"><p class="a-help">Najmanje 12 znakova, velika i mala slova i broj.</p></div>
            <div><label class="a-label">Ponovite novu lozinku</label><input type="password" name="password_confirmation" required class="a-input" autocomplete="new-password"></div>
            <p class="text-xs text-muted">Poslednja promena: {{ $user->password_changed_at?->format('d.m.Y H:i') ?? 'nepoznato' }} · poslednja prijava: {{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</p>
            <div><button class="a-btn a-btn-primary">Promeni lozinku</button></div>
        </form>
    </div>
</x-admin.layout>

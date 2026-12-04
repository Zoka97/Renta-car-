<x-admin.guest :title="__('Nova lozinka')">
    <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label class="a-label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email', $email) }}" required class="a-input"></div>
        <div><label class="a-label">{{ __('Nova lozinka') }}</label><input type="password" name="password" required autocomplete="new-password" class="a-input"><p class="mt-1 text-xs text-muted">{{ __('Najmanje 12 znakova, velika i mala slova i broj.') }}</p></div>
        <div><label class="a-label">{{ __('Ponovite lozinku') }}</label><input type="password" name="password_confirmation" required autocomplete="new-password" class="a-input"></div>
        <button class="a-btn a-btn-primary w-full">{{ __('Sačuvaj lozinku') }}</button>
    </form>
</x-admin.guest>

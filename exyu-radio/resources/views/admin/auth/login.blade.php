<x-admin.guest :title="__('Prijava u administraciju')">
    <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
        @csrf
        <div><label class="a-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="a-input"></div>
        <div><label class="a-label" for="password">{{ __('Lozinka') }}</label><input id="password" type="password" name="password" required autocomplete="current-password" class="a-input"></div>
        <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remember" value="1" class="accent-[var(--a-accent)]"> {{ __('Zapamti me na ovom uređaju') }}</label>
        <button class="a-btn a-btn-primary w-full">{{ __('Prijavi se') }}</button>
        <p class="text-center text-xs"><a href="{{ route('admin.password.request') }}" class="text-muted hover:text-white">{{ __('Zaboravili ste lozinku?') }}</a></p>
    </form>
</x-admin.guest>

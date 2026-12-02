<x-admin.guest title="Prijava u administraciju">
    <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
        @csrf
        <div><label class="a-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="a-input"></div>
        <div><label class="a-label" for="password">Lozinka</label><input id="password" type="password" name="password" required autocomplete="current-password" class="a-input"></div>
        <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remember" value="1" class="accent-[var(--color-accent)]"> Zapamti me na ovom uređaju</label>
        <button class="a-btn a-btn-primary w-full">Prijavi se</button>
        <p class="text-center text-xs"><a href="{{ route('admin.password.request') }}" class="text-muted hover:text-white">Zaboravili ste lozinku?</a></p>
    </form>
</x-admin.guest>

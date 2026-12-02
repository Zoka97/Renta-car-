<x-admin.guest title="Zaboravljena lozinka">
    <form method="POST" action="{{ route('admin.password.email') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-muted">Unesite email naloga. Poslaćemo link za postavljanje nove lozinke (važi 60 minuta).</p>
        <div><label class="a-label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required class="a-input"></div>
        <button class="a-btn a-btn-primary w-full">Pošalji link</button>
        <p class="text-center text-xs"><a href="{{ route('admin.login') }}" class="text-muted hover:text-white">Nazad na prijavu</a></p>
    </form>
</x-admin.guest>

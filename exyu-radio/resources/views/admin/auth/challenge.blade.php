<x-admin.guest title="Dvofaktorska potvrda">
    <p class="mb-4 text-sm text-muted">Unesite šestocifreni kod iz aplikacije za autentifikaciju ili jedan od rezervnih kodova (format XXXXX-XXXXX).</p>
    <form method="POST" action="{{ route('admin.2fa.verify') }}" class="space-y-4">
        @csrf
        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus class="a-input text-center font-mono text-lg tracking-[0.3em]" placeholder="000000">
        <button class="a-btn a-btn-primary w-full">Potvrdi</button>
    </form>
    <form method="POST" action="{{ route('admin.logout') }}" class="mt-4 text-center">@csrf<button class="text-xs text-muted hover:text-white">Odjavi se</button></form>
</x-admin.guest>

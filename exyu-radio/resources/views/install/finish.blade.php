@extends('install.layout')
@section('content')
    <h1 class="font-display text-3xl text-cream">Instalacija je završena</h1>
    <p class="mt-3 text-sm text-silver">Čarobnjak je sada trajno zaključan (fajl <code>storage/app/installed.json</code>). Prijavite se kao <strong>{{ $email }}</strong> i podesite dvofaktorsku autentifikaciju.</p>
    <h2 class="mt-6 font-semibold text-cream">Sledeći koraci</h2>
    <ol class="mt-2 list-inside list-decimal space-y-1 text-sm text-muted">
        <li>Dodajte cron zadatak (cPanel → Cron Jobs, svakog minuta):<br><code class="break-all text-xs">{{ $cron }}</code></li>
        <li>Admin → Stream: unesite adresu Icecast/SHOUTcast strima i testirajte vezu.</li>
        <li>Admin → Podešavanja: email (SMTP), CAPTCHA, analitika, backup van hostinga.</li>
        <li>Admin → Stranice, Meniji i Početna: unesite sadržaj.</li>
    </ol>
    <a href="{{ url('/admin/login') }}" class="a-btn a-btn-primary mt-6">Prijava u admin panel →</a>
@endsection

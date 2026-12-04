@extends('install.layout')
@section('content')
    <h1 class="font-display text-3xl text-cream">Instalacija EXYU RADIO sistema</h1>
    <p class="mt-3 text-sm text-silver">Čarobnjak će proveriti server, povezati MySQL/MariaDB bazu, kreirati tabele i osnovna podešavanja, i napraviti glavni administratorski nalog. Posle završetka instalacija se automatski zaključava i ova adresa više nije dostupna.</p>
    <ul class="mt-4 list-inside list-disc text-sm text-muted">
        <li>Pripremite: naziv baze, korisnika i lozinku (cPanel → MySQL Databases).</li>
        <li>Preporuka: aktivirajte SSL (HTTPS) pre instalacije.</li>
        <li>Nikakav demo sadržaj se ne kreira – sajt počinje prazan i popunjava se iz admin panela.</li>
    </ul>
    <a href="{{ route('install.requirements') }}" class="a-btn a-btn-primary mt-6">Započni →</a>
@endsection

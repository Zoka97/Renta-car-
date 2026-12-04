@extends('install.layout')
@section('content')
    <h1 class="font-display text-3xl text-cream">Glavni administrator</h1>
    <p class="mt-2 text-sm text-muted">Lozinka: najmanje 12 znakova, velika i mala slova i broj (čuva se kao Argon2id hash). Pri prvoj prijavi biće obavezno podešavanje dvofaktorske autentifikacije (Google Authenticator, Authy…).</p>
    <form method="POST" action="{{ route('install.admin.save') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><label class="a-label">Naziv radija</label><input name="site_name" value="{{ old('site_name', 'EXYU RADIO') }}" required class="a-input"></div>
        <div><label class="a-label">Ime i prezime</label><input name="name" value="{{ old('name') }}" required class="a-input"></div>
        <div><label class="a-label">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="a-input"></div>
        <div><label class="a-label">Lozinka</label><input type="password" name="password" required minlength="12" class="a-input" autocomplete="new-password"></div>
        <div><label class="a-label">Ponovi lozinku</label><input type="password" name="password_confirmation" required class="a-input" autocomplete="new-password"></div>
        <div class="sm:col-span-2"><label class="a-label">Email pošiljaoca za sistemske poruke (opciono)</label><input type="email" name="mail_from" value="{{ old('mail_from') }}" class="a-input"></div>
        <div class="sm:col-span-2"><button class="a-btn a-btn-primary">Završi instalaciju →</button></div>
    </form>
@endsection

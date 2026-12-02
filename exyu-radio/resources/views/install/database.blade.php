@extends('install.layout')
@section('content')
    <h1 class="font-display text-3xl text-cream">Baza podataka</h1>
    <p class="mt-2 text-sm text-muted">MySQL 8+ ili MariaDB 10.4+. Podaci se upisuju u <code>.env</code>, zatim se kreiraju tabele, uloge i podrazumevana podešavanja.</p>
    <form method="POST" action="{{ route('install.database.save') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf
        <div><label class="a-label">Server</label><input name="host" value="{{ old('host', $db['host']) }}" required class="a-input"></div>
        <div><label class="a-label">Port</label><input type="number" name="port" value="{{ old('port', $db['port']) }}" required class="a-input"></div>
        <div><label class="a-label">Naziv baze</label><input name="database" value="{{ old('database', $db['database']) }}" required class="a-input"></div>
        <div><label class="a-label">Korisnik</label><input name="username" value="{{ old('username', $db['username']) }}" required class="a-input" autocomplete="off"></div>
        <div><label class="a-label">Lozinka</label><input type="password" name="password" class="a-input" autocomplete="new-password">
            @if ($db['database'])<label class="mt-1 inline-flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="keep_password" value="1"> zadrži lozinku iz postojećeg .env ako je polje prazno</label>@endif</div>
        <div><label class="a-label">Prefiks tabela (opciono)</label><input name="prefix" value="{{ old('prefix', $db['prefix']) }}" class="a-input" placeholder="npr. exyu_"></div>
        <div class="sm:col-span-2"><label class="a-label">Adresa sajta (APP_URL)</label><input type="url" name="url" value="{{ old('url', $url) }}" required class="a-input"></div>
        <div class="sm:col-span-2"><button class="a-btn a-btn-primary">Poveži i kreiraj tabele →</button></div>
    </form>
@endsection

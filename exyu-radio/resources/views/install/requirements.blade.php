@extends('install.layout')
@section('content')
    <h1 class="font-display text-3xl text-cream">Provera servera</h1>
    <ul class="mt-4 space-y-1 text-sm">
        @foreach ($checks as $c)
            <li><span class="{{ $c['ok'] ? 'text-emerald-400' : (($c['optional'] ?? false) ? 'text-amber-400' : 'text-red-400') }}">{{ $c['ok'] ? '✓' : '✗' }}</span> {{ $c['label'] }}</li>
        @endforeach
    </ul>
    @if ($passes)
        <a href="{{ route('install.database') }}" class="a-btn a-btn-primary mt-6">Dalje →</a>
    @else
        <p class="mt-4 text-sm text-red-300">Ispravite obavezne stavke označene crvenim (cPanel → Select PHP Version / dozvole foldera), pa osvežite stranicu.</p>
        <a href="{{ route('install.requirements') }}" class="a-btn a-btn-ghost mt-4">Proveri ponovo</a>
    @endif
@endsection

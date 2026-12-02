<!DOCTYPE html>
<html lang="sr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Instalacija · EXYU RADIO</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/admin.css'])
</head>
<body class="min-h-full p-4">
    <main class="mx-auto w-full max-w-2xl py-8">
        <div class="mb-6 text-center"><img src="{{ asset('brand/logo-horizontal-dark.svg') }}" alt="EXYU RADIO" class="mx-auto h-12"></div>
        <ol class="mb-6 flex justify-between text-xs">
            @foreach (['Dobrodošli', 'Provera servera', 'Baza podataka', 'Administrator', 'Gotovo'] as $i => $label)
                <li class="flex-1 border-t-2 pt-2 text-center {{ $step > $i + 1 ? 'border-emerald-500 text-emerald-300' : ($step === $i + 1 ? 'border-accent text-cream' : 'border-line text-muted') }}">{{ $i + 1 }}. {{ $label }}</li>
            @endforeach
        </ol>
        <div class="a-card p-6">
            @if (session('success'))<div class="mb-4 rounded-lg border border-emerald-700/50 bg-emerald-900/30 px-3 py-2 text-sm text-emerald-200">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="mb-4 rounded-lg border border-red-700/50 bg-red-900/30 px-3 py-2 text-sm text-red-200">{{ session('error') }}</div>@endif
            @if ($errors->any())<div class="mb-4 rounded-lg border border-red-700/50 bg-red-900/30 px-3 py-2 text-sm text-red-200"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </main>
</body>
</html>

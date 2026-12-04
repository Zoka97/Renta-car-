@props(['title' => 'Prijava'])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ setting('site.name', 'EXYU RADIO') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/admin.css'])
</head>
<body class="flex min-h-full items-center justify-center p-4">
    <main class="w-full max-w-sm">
        <div class="mb-8 text-center"><img src="{{ asset('brand/logo-horizontal-dark.svg') }}" alt="{{ __('EXYU RADIO') }}" class="mx-auto h-12"></div>
        <div class="a-card p-6">
            <h1 class="mb-5 font-display text-2xl tracking-wide text-cream">{{ $title }}</h1>
            @if (session('success'))<div class="mb-4 rounded-lg border border-emerald-700/50 bg-emerald-900/30 px-3 py-2 text-sm text-emerald-200">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="mb-4 rounded-lg border border-red-700/50 bg-red-900/30 px-3 py-2 text-sm text-red-200">{{ $errors->first() }}</div>@endif
            {{ $slot }}
        </div>
        @include('admin.partials.language-switch', ['class' => 'mt-5 flex justify-center gap-1'])
        <p class="mt-4 text-center text-xs text-muted"><a href="{{ url('/') }}" class="hover:text-white">{{ __('← Nazad na sajt') }}</a></p>
    </main>
</body>
</html>

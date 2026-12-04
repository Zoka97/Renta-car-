@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 400;
    $text = [
        405 => 'Ova radnja nije dozvoljena na ovoj adresi.',
        419 => 'Sesija je istekla. Osvežite stranicu i pokušajte ponovo.',
        429 => 'Previše zahteva. Sačekajte malo i pokušajte ponovo.',
    ][$code] ?? 'Zahtev nije moguće obraditi.';
@endphp
<!DOCTYPE html><html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>{{ $code }}</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0f0f10;color:#f2e8d5;font-family:system-ui,sans-serif;text-align:center}b{font-size:72px;color:#ff6b1a}</style></head>
<body><div><b>{{ $code }}</b><p>{{ $text }}</p><p><a style="color:#2ec4b6" href="/">Početna</a></p></div></body></html>

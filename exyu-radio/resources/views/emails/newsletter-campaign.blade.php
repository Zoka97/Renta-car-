<!DOCTYPE html>
<html lang="{{ $en ? 'en' : 'sr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $c->subject }}</title></head>
<body style="margin:0;padding:0;background:#f4f1ec;font-family:Arial,Helvetica,sans-serif;color:#1d1b19">
@if ($c->preheader)<div style="display:none;max-height:0;overflow:hidden">{{ $c->preheader }}</div>@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ec"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">
        <tr><td style="background:#16130f;padding:20px 28px;color:#f3e9d8;font-size:20px;font-weight:bold;letter-spacing:2px">{{ setting('site.name', 'EXYU RADIO') }}</td></tr>
        <tr><td style="padding:28px;font-size:16px;line-height:1.6">{!! $c->body !!}</td></tr>
        <tr><td style="padding:18px 28px;border-top:1px solid #eee;font-size:12px;color:#777">
            {{ $en ? 'You receive this email because you subscribed to the newsletter.' : 'Ovaj email dobijate jer ste se prijavili na newsletter.' }}
            @if ($unsubscribe)<br><a href="{{ $unsubscribe }}" style="color:#c2552b">{{ $en ? 'Unsubscribe' : 'Odjava sa newslettera' }}</a>@endif
            <br><a href="{{ url('/') }}" style="color:#777">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>

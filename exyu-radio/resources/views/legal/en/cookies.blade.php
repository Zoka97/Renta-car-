@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>Cookies are small text files the website stores in your browser. We use essential cookies without consent because the website does not work without them (sign-in, form protection, language). All others – analytics and advertising – are used <strong>only if you accept them</strong>. You can change or withdraw your consent at any time with the <strong>“Cookie settings”</strong> button at the bottom of every page.</p>

<h2 id="essential">Essential cookies</h2>
<table>
    <thead><tr><th>Name</th><th>Purpose</th><th>Duration</th></tr></thead>
    <tbody>
        <tr><td><code>{{ $L->sessionCookie() }}</code></td><td>Session: sign-in, chosen language, success and error messages</td><td>{{ $L->sessionMinutes() }} minutes of inactivity</td></tr>
        <tr><td><code>XSRF-TOKEN</code></td><td>Protects forms against forged requests (CSRF)</td><td>{{ $L->sessionMinutes() }} minutes</td></tr>
        @if ($L->uses('community'))<tr><td><code>remember_listener_…</code></td><td>“Remember me on this device” – only if you choose it when signing in</td><td>up to 400 days or until you sign out</td></tr>@endif
        @if ($L->uses('chart'))<tr><td><code>exyu_voter</code></td><td>Prevents voting more than once in the chart (a random number, no personal data) – set only when you vote</td><td>1 year</td></tr>@endif
        @if ($L->uses('turnstile'))<tr><td>Cloudflare Turnstile</td><td>Bot protection on forms; may set its own essential cookies</td><td>per Cloudflare’s rules</td></tr>@endif
        @if ($L->uses('hcaptcha'))<tr><td>hCaptcha</td><td>Bot protection on forms; may set its own essential cookies</td><td>per hCaptcha’s rules</td></tr>@endif
    </tbody>
</table>

<h2 id="local">Data stored in the browser (localStorage)</h2>
<p>These are not cookies and are not sent to the server – they stay on your device:</p>
<table>
    <thead><tr><th>Name</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><code>exyu_consent</code></td><td>Your cookie choice</td></tr>
        <tr><td><code>exyu_volume</code>, <code>exyu_muted</code></td><td>Player volume</td></tr>
    </tbody>
</table>

@if ($L->uses('ga4') || $L->uses('adsense'))
<h2 id="consent">Cookies used with consent</h2>
<table>
    <thead><tr><th>Service</th><th>Cookies</th><th>Purpose</th><th>Duration</th></tr></thead>
    <tbody>
        @if ($L->uses('ga4'))<tr><td>Google Analytics 4</td><td><code>_ga</code>, <code>_ga_…</code></td><td>Visit statistics (visitors, pages, devices)</td><td>up to 2 years</td></tr>@endif
        @if ($L->uses('adsense'))<tr><td>Google AdSense</td><td>Google advertising cookies (e.g. <code>__gads</code>, <code>__gpi</code>)</td><td>Showing and measuring ads</td><td>up to 13 months, per Google’s rules</td></tr>@endif
    </tbody>
</table>
<p>These services are not loaded at all until you click “Accept all”. If you choose “Essential only”, the website works the same, just without analytics and personalised ads. How Google uses data: policies.google.com/technologies/partner-sites.</p>
@else
<h2 id="consent">Cookies used with consent</h2>
<p>The website currently uses no analytics or advertising cookies. If we introduce them, they will load only with your consent and will be listed on this page.</p>
@endif

<h2 id="embedded">Embedded content</h2>
<p>Videos from other services (YouTube, Vimeo and similar) are embedded in reduced-tracking mode where the service offers it and load only when you start them. The service may then set its own cookies under its own rules.</p>

<h2 id="manage">Managing cookies</h2>
<p>Besides the “Cookie settings” button, you can delete or block cookies in your browser settings. If you block essential cookies, sign-in and forms will not work. More on data processing: @if($u = $lnk('privacy'))<a href="{{ $u }}">Privacy policy</a>@else Privacy policy{{ '' }}@endif.</p>

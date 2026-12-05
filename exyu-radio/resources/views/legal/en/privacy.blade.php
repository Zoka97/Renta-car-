@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>This policy explains which personal data we process when you use the website, why, how long we keep it and what your rights are. It follows the Serbian <strong>Law on Personal Data Protection</strong> (Official Gazette of the Republic of Serbia No. 87/2018, “ZZPL”) and the EU <strong>General Data Protection Regulation</strong> (Regulation (EU) 2016/679, “GDPR”), which applies to visitors from the European Union.</p>

<h2 id="controller">Who processes your data</h2>
@include('legal.en._controller')

<h2 id="data">What we process and why</h2>
<p>We only collect what a feature you use needs. Listening to the radio and reading the website require no personal data.</p>
<table>
    <thead><tr><th>Purpose</th><th>Data</th><th>Legal basis</th></tr></thead>
    <tbody>
        <tr><td>Website security and abuse protection (rate limits, blocking attacks, security log)</td><td>IP address – stored only as a one-way hash; browser type; time of access</td><td>Legitimate interest (protecting the website and its users)</td></tr>
        <tr><td>Internal visit statistics</td><td>Anonymous aggregate data (page, date, country, device type), no cookies</td><td>Legitimate interest</td></tr>
        @if ($L->uses('messages'))<tr><td>Messages, greetings and dedications on air and on the website</td><td>Name or nickname, optional city and country, message text</td><td>Consent (the checkbox on the form)</td></tr>@endif
        @if ($L->uses('requests'))<tr><td>Song requests</td><td>Name or nickname, optional city and country, artist and song, dedication</td><td>Consent</td></tr>@endif
        @if ($L->uses('community'))<tr><td>Listener account (favourite songs, comments, history of your messages and requests)</td><td>Name or nickname, email address, password (hash only), optional city, bio and language; date you accepted the rules</td><td>Performance of the account agreement (your registration)</td></tr>@endif
        @if ($L->uses('google_login'))<tr><td>Sign-in and registration with Google</td><td>From Google we receive only your name, email address, confirmation that the email is verified and the Google account ID. We never see your Google password.</td><td>Performance of the agreement; you choose this sign-in method</td></tr>@endif
        @if ($L->uses('comments'))<tr><td>Article comments</td><td>Comment text, account name, time</td><td>Performance of the agreement (community rules)</td></tr>@endif
        @if ($L->uses('newsletter'))<tr><td>Newsletter</td><td>Email address, language, time of sign-up and confirmation</td><td>Consent (double opt-in); unsubscribe link in every email</td></tr>@endif
        <tr><td>Contact form and correspondence</td><td>Name, email address, message</td><td>Consent; legitimate interest in replying</td></tr>
        @if ($L->uses('reports'))<tr><td>Reports of illegal content</td><td>Reason, description, optional email of the reporter</td><td>Legitimate interest; obligations under the EU Digital Services Act (DSA)</td></tr>@endif
        @if ($L->uses('ga4'))<tr><td>Google Analytics 4</td><td>Cookie identifiers, visit and device data</td><td>Consent (cookies) – loaded only after you accept</td></tr>@endif
        @if ($L->uses('adsense'))<tr><td>Google AdSense ads</td><td>Cookie identifiers and visit data for showing and measuring ads</td><td>Consent (cookies) – loaded only after you accept</td></tr>@endif
        @if ($L->uses('advertising'))<tr><td>Working with advertisers</td><td>Name, email and phone of the advertiser’s contact person</td><td>Performance of a contract{{ $L->is('individual') ? '' : '; legal obligations (accounting and tax)' }}</td></tr>@endif
        <tr><td>Backups</td><td>A copy of the database</td><td>Legitimate interest (recovery after failure or attack)</td></tr>
    </tbody>
</table>
<p>We do not sell data, do not build profiles for third parties and do not use your data for advertising without your consent. If you do not provide data a feature requires (for example an email address for an account), you cannot use that feature – the rest of the website works normally.</p>

@if ($L->uses('ai_moderation') || $L->uses('ai'))
<h2 id="ai">Automated processing and artificial intelligence</h2>
@if ($L->uses('ai_moderation'))<p>Messages and song requests waiting for publication may first be checked by an automatic moderation system (anti-spam rules and an artificial intelligence model) to spot insults, threats, spam and ads faster. Only the message text, name or nickname and city are sent – never an email or IP address. A human moderator makes the final decision in disputed cases, and you can contest a decision through the contact page. We do not take decisions with legal effects on you solely by automated means.</p>@endif
@if ($L->uses('ai'))<p>Some magazine texts are written with the help of artificial intelligence tools and are reviewed by an editor before publication. Listeners’ personal data is not used for this.</p>@endif
@endif

<h2 id="recipients">Who receives the data</h2>
<p>Only the controller and, where needed, the website’s administrators and moderators, who are bound to confidentiality, can see the data. We use the following processors, who process data only on our instructions:</p>
<ul>
    <li><strong>Hosting</strong>{{ $L->hosting() ? ' – '.$L->hosting() : '' }}: the server running the website, the database and backups.</li>
    @if ($L->uses('smtp'))<li><strong>Email delivery service</strong>: account confirmation, password reset, newsletter and replies.</li>@endif
    @if ($L->uses('google_login') || $L->uses('ga4') || $L->uses('adsense'))<li><strong>Google</strong> (Google Ireland Limited for the EU, Google LLC, USA): @php $g = array_filter([$L->uses('google_login') ? 'Google sign-in' : null, $L->uses('ga4') ? 'Google Analytics – only with consent' : null, $L->uses('adsense') ? 'Google AdSense – only with consent' : null]); @endphp {{ implode('; ', $g) }}.</li>@endif
    @if ($L->uses('turnstile'))<li><strong>Cloudflare Turnstile</strong> (Cloudflare, Inc., USA): bot protection on forms.</li>@endif
    @if ($L->uses('hcaptcha'))<li><strong>hCaptcha</strong> (Intuition Machines, Inc., USA): bot protection on forms.</li>@endif
    @if ($L->uses('ai_moderation') || $L->uses('ai'))<li><strong>Artificial intelligence provider</strong> (Anthropic PBC, USA): checking the text of messages and requests (without email or IP address) and help with writing texts.</li>@endif
    <li><strong>Streaming server</strong>: when you listen, your device connects directly to the broadcasting server, which keeps technical logs (IP address, time) for broadcasting and aggregate listening statistics.</li>
</ul>
<p>We disclose data to public authorities only when required by law, on a written request of the competent authority.</p>

<h2 id="transfers">Transfers outside Serbia and the EU</h2>
<p>Some of the processors listed above are located in, or process data in, the United States. Transfers take place only with appropriate safeguards under the ZZPL and the GDPR – standard contractual clauses or, for providers certified under it, the EU–US Data Privacy Framework. On request we will tell you which safeguard applies to a specific transfer.</p>

<h2 id="retention">How long we keep data</h2>
<ul>
    <li>IP hashes attached to messages, requests, comments, newsletter sign-ups and contact messages: <strong>{{ $L->retentionDays() }} days</strong>, then deleted automatically.</li>
    <li>Security log: at least 90 days, at most {{ max($L->retentionDays(), 90) }} days.</li>
    @if ($L->uses('community'))<li>Listener account: until you delete it (you can do this yourself in the account). Accounts whose email is never confirmed are deleted automatically after 30 days.</li>@endif
    @if ($L->uses('messages') || $L->uses('requests'))<li>Published messages and requests stay in the programme archive until you ask for removal or an editor removes them.</li>@endif
    @if ($L->uses('newsletter'))<li>Newsletter: until you unsubscribe; afterwards we keep only the fact that you unsubscribed, so we do not email you again.</li>@endif
    <li>Contact messages: as long as needed to reply and for any follow-up, then deleted.</li>
    <li>Backups: the last {{ $L->backupsKept() }} copies are kept; deleted data disappears from backups when they are replaced.</li>
    @if (! $L->is('individual'))<li>Data we must keep under accounting and tax laws (e.g. advertising contracts): for the period required by law.</li>@endif
</ul>

<h2 id="rights">Your rights</h2>
<p>Under the ZZPL and the GDPR you have the right to:</p>
<ul>
    <li>know whether we process your data and <strong>access</strong> it;</li>
    <li>have inaccurate data <strong>corrected</strong> and incomplete data completed;</li>
    <li>have your data <strong>erased</strong> (“right to be forgotten”);</li>
    <li><strong>restrict</strong> processing;</li>
    <li>receive your data in a structured, machine-readable format (<strong>portability</strong>)@if($L->uses('community')) – the account has a “Download my data” button{{ '' }}@endif;</li>
    <li><strong>object</strong> to processing based on legitimate interest;</li>
    <li><strong>withdraw consent</strong> at any time, without affecting earlier processing (cookies: the “Cookie settings” button at the bottom of every page; newsletter: the unsubscribe link);</li>
    <li>not be subject to a decision based solely on automated processing.</li>
</ul>
<p>How to make a request and how quickly we reply is described on the @if($u = $lnk('data'))<a href="{{ $u }}">Data processing</a>@else “Data processing”@endif page.</p>
<p>If you believe the processing is unlawful, you may lodge a complaint with the Serbian <strong>Commissioner for Information of Public Importance and Personal Data Protection</strong> (www.poverenik.rs) and, if you live in the European Union, with the data protection authority of your country.</p>

<h2 id="children">Children</h2>
<p>Accounts, comments, messages and the newsletter are not intended for children under 15. Users under 15 need the consent of a parent or guardian. For users in the EU, the age set by their country (13 to 16) applies. If we learn that we received a child’s data without such consent, we delete it.</p>

<h2 id="cookies">Cookies</h2>
<p>Essential cookies are used without consent; analytics and advertising cookies only if you accept them. Full list: @if($u = $lnk('cookies'))<a href="{{ $u }}">Cookies</a>@else the “Cookies” page{{ '' }}@endif.</p>

<h2 id="security">Security</h2>
<p>The website works only over an encrypted connection (HTTPS). Passwords are stored only as a one-way hash, secret keys of external services are encrypted, IP addresses are not stored in plain form, administrator access is limited by roles and permissions and supports two-factor authentication, and every change in the administration is logged. In case of a data breach likely to affect your rights, we will notify the Commissioner and you within the deadlines set by law.</p>

<h2 id="changes">Changes to this policy</h2>
<p>We announce significant changes on this page together with the date they take effect{{ '' }}@if($L->uses('community')), and notify account holders by email{{ '' }}@endif. The current version is always published at this address.</p>

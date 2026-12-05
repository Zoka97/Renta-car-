@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>These terms govern the use of <strong>{{ $L->siteName() }}</strong> – an internet radio station and music magazine dedicated to music from the former Yugoslavia. By using the website you accept these terms. If you do not agree, please do not use the website.</p>

<h2 id="provider">Service provider</h2>
@include('legal.en._controller')
@if (! $L->is('individual'))<p>Provider details are published in accordance with the Serbian Law on Electronic Commerce. Full details are in the @if($u = $lnk('imprint'))<a href="{{ $u }}">Imprint</a>@else Imprint{{ '' }}@endif.</p>@endif

<h2 id="service">What the website offers</h2>
<ul>
    <li>live radio over the internet, free and without registration;</li>
    <li>a music magazine, music archive and encyclopedia (artists, albums, songs, festivals), charts and retro content;</li>
    @if ($L->uses('messages') || $L->uses('requests'))<li>sending messages, greetings, dedications and song requests;</li>@endif
    @if ($L->uses('community'))<li>a listener account (favourite songs, comments, your own messages and requests);</li>@endif
    @if ($L->uses('newsletter'))<li>a newsletter.</li>@endif
</ul>
<p>The services are free. We aim to keep the programme and the website running continuously, but we do not guarantee uninterrupted, error-free availability – technical interruptions, maintenance and programme changes are possible. We may change, suspend or discontinue any feature.</p>

<h2 id="account">Accounts and conduct</h2>
<p>An account requires a valid email address. You are responsible for keeping your password safe and for everything done through your account. Accounts are personal and may not be transferred. Everything you send (messages, requests, comments) must follow the @if($u = $lnk('rules'))<a href="{{ $u }}">Community rules</a>@else Community rules{{ '' }}@endif. If the rules are broken we may remove content, temporarily restrict or permanently block the account. You can delete your account at any time in the account settings.</p>

<h2 id="user-content">Content you send</h2>
<p>By sending a message, request or comment you confirm that you wrote it or have the right to share it, and you give us a free, non-exclusive permission to read it on air and publish it on the website and the station’s social networks with your name or nickname. The permission ends when the content is removed, at your request or by the editor. We are not obliged to publish or broadcast any message or request.</p>

<h2 id="copyright">Copyright and related rights</h2>
<p>Texts, design, logo, databases and other original content of the website are protected by the Serbian Law on Copyright and Related Rights. Sharing links and short quotes with attribution and a link is allowed; copying larger parts, copying databases or rebroadcasting the programme is not allowed without written permission.</p>
<p>Musical works and recordings broadcast belong to their authors, performers and producers. Photos are published only under an appropriate licence, credited with author, licence and source; album covers are shown solely to identify the release. If you believe content infringes your rights, contact us or use the “Report content” button and we will remove it without delay if the report is justified.</p>

@if ($L->uses('ai') || $L->uses('ai_moderation'))
<h2 id="ai">Artificial intelligence</h2>
<p>Some texts in the magazine and encyclopedia are written with the help of artificial intelligence tools, always under the supervision and review of an editor, in line with the transparency obligations of the EU Artificial Intelligence Act. No AI-generated photos are used on the website. Facts are checked against the sources listed, but if you notice a mistake, tell us and we will correct it.</p>
@endif

<h2 id="links">External links and embedded content</h2>
<p>The website contains links and embedded content from other services (e.g. videos, social networks, data sources). Those services are responsible for their content and data processing under their own rules. Embedded videos load only when you start them.</p>

@if ($L->uses('advertising'))
<h2 id="ads">Advertising</h2>
<p>Ads and sponsored content are clearly marked. Advertisers are responsible for the accuracy of their ads. Advertising terms are agreed separately.@if($u = \App\Services\Legal\LegalPages::url('imprint')) The advertising contact is in the <a href="{{ $u }}">Imprint</a>.@endif</p>
@endif

<h2 id="liability">Limitation of liability</h2>
<p>We publish content in good faith and with care, but we are not liable for damage caused by temporary unavailability, technical errors, content sent by users or content of external websites, except where damage is caused intentionally or by gross negligence. Nothing in these terms limits your rights under consumer protection law.</p>

<h2 id="law">Governing law and disputes</h2>
<p>These terms are governed by the law of the Republic of Serbia. We will try to settle any dispute amicably – write to us. Failing that, the competent court in the Republic of Serbia has jurisdiction; users from the European Union keep the protection granted by the mandatory laws of their country.</p>

<h2 id="changes">Changes</h2>
<p>We may change these terms; the current version is always on this page with the date it takes effect. By continuing to use the website after a change you accept the amended terms.</p>

@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>This page explains how to exercise your personal data rights – what you can do yourself, how to send us a request and how quickly we reply. What we process and why is explained in the @if($u = $lnk('privacy'))<a href="{{ $u }}">Privacy policy</a>@else Privacy policy{{ '' }}@endif.</p>

<h2 id="controller">Who to contact</h2>
@include('legal.en._controller')

@if ($L->uses('community'))
<h2 id="self-service">What you can do yourself, right away</h2>
<ul>
    <li><strong>View and edit your data</strong>: My account → Profile (name, city, bio, language, public profile).</li>
    <li><strong>Download all your data</strong> (profile, favourite songs, comments, messages and requests) as JSON: My account → Password and data → “Download my data”.</li>
    <li><strong>Delete your account</strong>: My account → Password and data → “Delete account”. The account, favourite songs and comments are deleted; published messages and requests stay unlinked from the account and are removed on request.</li>
    @if ($L->uses('google_login'))<li><strong>Unlink Google</strong>: My account → Password and data → “Unlink Google account”. You can also revoke access in your Google account settings.</li>@endif
    @if ($L->uses('newsletter'))<li><strong>Unsubscribe from the newsletter</strong>: the link at the bottom of every email.</li>@endif
    <li><strong>Withdraw cookie consent</strong>: the “Cookie settings” button at the bottom of every page.</li>
</ul>
@endif

<h2 id="request">How to make a request</h2>
<p>Send requests for access, correction, erasure, restriction, portability or objection{{ '' }}@if($L->email()) by email to <a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif{{ '' }}@if($u = \Illuminate\Support\Facades\Route::has(app()->getLocale().'.contact') ? lroute('contact') : null){{ $L->email() ? ' or' : '' }} through the <a href="{{ $u }}">contact page</a>@endif. Please state:</p>
<ul>
    <li>which right you want to exercise;</li>
    <li>the email address of your account, or your name/nickname and the approximate time of the message or request concerned;</li>
    <li>how you would like to receive the reply.</li>
</ul>
<p>To protect your data from requests by others, we may ask you to confirm your identity – usually by replying from your account’s email address. We do not ask for more information than needed.</p>

<h2 id="deadlines">Deadlines and costs</h2>
<p>We reply without undue delay and at the latest within <strong>30 days</strong> of receiving the request. For complex or numerous requests this may be extended by a further 60 days; we will tell you so, with reasons, within the first 30 days. Handling requests is free; only for manifestly unfounded or excessive, especially repetitive, requests may we charge necessary administrative costs or refuse to act, with reasons.</p>

<h2 id="exceptions">When data cannot be erased immediately</h2>
<ul>
    <li>when it is needed to establish, exercise or defend legal claims (for example after a report of abuse);</li>
    @if (! $L->is('individual'))<li>when the law requires us to keep it (accounting and tax records);</li>@endif
    <li>in backups – it disappears when the backups are replaced (the last {{ $L->backupsKept() }} are kept) and is not used until then.</li>
</ul>

<h2 id="complaint">Complaint to a supervisory authority</h2>
<p>If you are not satisfied with our reply, you may lodge a complaint with the Serbian <strong>Commissioner for Information of Public Importance and Personal Data Protection</strong> (www.poverenik.rs). Users in the European Union may also contact the data protection authority of the country where they live or work. Please contact us first – most things are resolved quickly.</p>

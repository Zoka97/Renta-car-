@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>{{ $L->siteName() }} is a place for lovers of music from the former Yugoslavia, of every generation and from everywhere. These rules apply to everything listeners send: messages, greetings, dedications, song requests, comments and profiles. They complement the @if($u = $lnk('terms'))<a href="{{ $u }}">Terms of use</a>@else Terms of use{{ '' }}@endif.</p>

<h2 id="spirit">In short</h2>
<p>Write the way you would speak live in the studio: with respect for others, about the music and the people you love. Criticism is welcome, insults are not.</p>

<h2 id="not-allowed">What is not allowed</h2>
<ul>
    <li>hate speech and discrimination based on nationality, religion, race or ethnicity, sex, sexual orientation, disability or any other personal characteristic;</li>
    <li>incitement to violence, threats, harassment and stalking;</li>
    <li>insults, swearing at others and vulgar content;</li>
    <li>publishing other people’s personal data (phone, address, email, photos) without their consent;</li>
    <li>impersonating another person, the station or its staff;</li>
    <li>ads, spam, links to suspicious websites and harvesting votes or data;</li>
    <li>content infringing copyright or otherwise prohibited by law;</li>
    <li>political propaganda and calls to vote – this is a music station.</li>
</ul>

<h2 id="moderation">How we moderate</h2>
<ul>
    <li>Messages and requests{{ setting('community.comments_premoderate', true) ? ', as well as comments,' : '' }} are reviewed before publication. The editor decides what is published and we are not obliged to publish every message.</li>
    @if ($L->uses('ai_moderation'))<li>An automatic system (rules and artificial intelligence) helps recognise spam, insults and threats. A human always decides disputed cases.</li>@endif
    <li>Content that breaks the rules is removed. Repeated or serious violations may lead to a temporary restriction or permanent block of the account, and sending from a given address may be disabled.</li>
    <li>On request, the author of the content or the account holder receives the reasons for a removal or block.</li>
</ul>

@if ($L->uses('reports'))
<h2 id="report">Reporting illegal content</h2>
<p>Next to every comment and published message there is a <strong>“Report content”</strong> button. Choose a reason and, optionally, describe the problem and leave your email if you want a reply. No account is needed. We handle reports promptly, diligently and impartially and remove manifestly illegal content without delay. In line with the EU Digital Services Act (Regulation (EU) 2022/2065), a reporter who left an email is notified of our decision.</p>
@endif

<h2 id="appeal">Appealing a decision</h2>
<p>If you believe your content was removed or your account blocked by mistake, write to us within 6 months of the decision{{ '' }}@if($L->email()) at <a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif, with a description. Where possible, the appeal is reviewed by someone other than the person who took the first decision, and we reply with reasons.</p>

<h2 id="responsibility">Responsibility for content</h2>
<p>Authors are responsible for the content of their messages, requests and comments. Listener content does not represent the views of the editors.</p>

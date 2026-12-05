@php $n = $L->controllerName(); @endphp
<dl>
    <dt>Website</dt><dd>{{ $L->siteName() }} – {{ $L->siteUrl() }}</dd>
    @if ($L->is('company'))
        @if($n)<dt>Publisher</dt><dd>{{ $n }}</dd>@endif
        @if($L->representative())<dt>Legal representative</dt><dd>{{ $L->representative() }}</dd>@endif
    @elseif ($L->is('entrepreneur'))
        @if($n)<dt>Publisher (sole trader)</dt><dd>{{ $n }}</dd>@endif
        @if($L->ownerName() && $L->businessName())<dt>Owner</dt><dd>{{ $L->ownerName() }}</dd>@endif
    @else
        @if($n)<dt>Owner and publisher (private individual)</dt><dd>{{ $n }}</dd>@endif
    @endif
    @if($L->address())<dt>{{ $L->is('individual') ? 'Location' : 'Registered office' }}</dt><dd>{{ $L->address() }}</dd>@endif
    @if($L->mb())<dt>Registration number</dt><dd>{{ $L->mb() }}</dd>@endif
    @if($L->pib())<dt>Tax ID (PIB)</dt><dd>{{ $L->pib() }}</dd>@endif
    @if (! $L->is('individual'))<dt>Register</dt><dd>Business Entities Register, Serbian Business Registers Agency (www.apr.gov.rs)</dd>@endif
    @if($L->editor())<dt>Editor-in-chief</dt><dd>{{ $L->editor() }}</dd>@endif
    @if($L->mediaRegister())<dt>Media Register</dt><dd>Entered in the Media Register of the Serbian Business Registers Agency under number {{ $L->mediaRegister() }}</dd>@endif
    @if($L->email())<dt>Email</dt><dd><a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a></dd>@endif
    @if($L->phone())<dt>Phone</dt><dd>{{ $L->phone() }}</dd>@endif
    @if(setting('contact.ads_email'))<dt>Advertising</dt><dd><a href="mailto:{{ setting('contact.ads_email') }}">{{ setting('contact.ads_email') }}</a></dd>@endif
    @if($L->hosting())<dt>Hosting</dt><dd>{{ $L->hosting() }}</dd>@endif
</dl>
<p>The website is an internet radio station and music magazine dedicated to music from the former Yugoslavia.@if(! $L->mediaRegister()) The website is not entered in the Media Register.@endif</p>
<p>Listeners are responsible for the content they send. For personal data questions see the @if($u = \App\Services\Legal\LegalPages::url('privacy'))<a href="{{ $u }}">Privacy policy</a>@else Privacy policy{{ '' }}@endif.</p>

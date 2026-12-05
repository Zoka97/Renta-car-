@php $n = $L->controllerName(); @endphp
<dl>
    <dt>Naziv sajta</dt><dd>{{ $L->siteName() }} – {{ $L->siteUrl() }}</dd>
    @if ($L->is('company'))
        @if($n)<dt>Izdavač</dt><dd>{{ $n }}</dd>@endif
        @if($L->representative())<dt>Zakonski zastupnik</dt><dd>{{ $L->representative() }}</dd>@endif
    @elseif ($L->is('entrepreneur'))
        @if($n)<dt>Izdavač (preduzetnik)</dt><dd>{{ $n }}</dd>@endif
        @if($L->ownerName() && $L->businessName())<dt>Preduzetnik</dt><dd>{{ $L->ownerName() }}</dd>@endif
    @else
        @if($n)<dt>Vlasnik i izdavač (fizičko lice)</dt><dd>{{ $n }}</dd>@endif
    @endif
    @if($L->address())<dt>{{ $L->is('individual') ? 'Mesto' : 'Sedište' }}</dt><dd>{{ $L->address() }}</dd>@endif
    @if($L->mb())<dt>Matični broj</dt><dd>{{ $L->mb() }}</dd>@endif
    @if($L->pib())<dt>PIB</dt><dd>{{ $L->pib() }}</dd>@endif
    @if (! $L->is('individual'))<dt>Registar</dt><dd>Registar privrednih subjekata, Agencija za privredne registre (www.apr.gov.rs)</dd>@endif
    @if($L->editor())<dt>Odgovorni urednik</dt><dd>{{ $L->editor() }}</dd>@endif
    @if($L->mediaRegister())<dt>Registar medija</dt><dd>Upisan u Registar medija Agencije za privredne registre pod brojem {{ $L->mediaRegister() }}</dd>@endif
    @if($L->email())<dt>Email</dt><dd><a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a></dd>@endif
    @if($L->phone())<dt>Telefon</dt><dd>{{ $L->phone() }}</dd>@endif
    @if(setting('contact.ads_email'))<dt>Oglašavanje</dt><dd><a href="mailto:{{ setting('contact.ads_email') }}">{{ setting('contact.ads_email') }}</a></dd>@endif
    @if($L->hosting())<dt>Hosting</dt><dd>{{ $L->hosting() }}</dd>@endif
</dl>
<p>Sajt je internet radio i muzički magazin posvećen muzici sa prostora bivše Jugoslavije.@if(! $L->mediaRegister()) Sajt nije upisan u Registar medija.@endif</p>
<p>Za sadržaje koje šalju slušaoci odgovaraju njihovi autori. Za pitanja o podacima o ličnosti pogledajte @if($u = \App\Services\Legal\LegalPages::url('privacy'))<a href="{{ $u }}">Politiku privatnosti</a>@else Politiku privatnosti{{ '' }}@endif.</p>

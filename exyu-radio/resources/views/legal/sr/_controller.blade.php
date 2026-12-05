{{-- Who the data controller / operator is – changes with Admin → Podešavanja → Pravni podaci i footer → „Ko vodi sajt“. --}}
@php $n = $L->controllerName(); @endphp
@if ($L->is('company'))
    <p>Sajt <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) vodi privredno društvo @if($n)<strong>{{ $n }}</strong>@endif{{ $L->address() ? ', sa sedištem na adresi '.$L->address() : '' }}{{ $L->mb() ? ', matični broj '.$L->mb() : '' }}{{ $L->pib() ? ', PIB '.$L->pib() : '' }}{{ $L->representative() ? ', koje zastupa '.$L->representative() : '' }} (u daljem tekstu: „mi“ ili „rukovalac“).</p>
@elseif ($L->is('entrepreneur'))
    <p>Sajt <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) vodi preduzetnik @if($n)<strong>{{ $n }}</strong>@endif{{ $L->ownerName() && $L->businessName() ? ' ('.$L->ownerName().')' : '' }}{{ $L->address() ? ', sa sedištem na adresi '.$L->address() : '' }}{{ $L->mb() ? ', matični broj '.$L->mb() : '' }}{{ $L->pib() ? ', PIB '.$L->pib() : '' }}, upisan u Registar privrednih subjekata Agencije za privredne registre (u daljem tekstu: „mi“ ili „rukovalac“).</p>
@else
    <p>Sajt <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) samostalno vodi fizičko lice @if($n)<strong>{{ $n }}</strong>@endif{{ $L->address() ? ', '.$L->address() : '' }} (u daljem tekstu: „mi“ ili „rukovalac“). Sajt nije registrovan kao privredni subjekt.</p>
@endif
@if ($L->email() || $L->phone())
    <p>Kontakt: @if($L->email())<a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif{{ $L->email() && $L->phone() ? ' · ' : '' }}{{ $L->phone() }}@if($url = \App\Services\Legal\LegalPages::url('data')) · <a href="{{ $url }}">obrazac i postupak za zahteve u vezi sa podacima</a>@endif</p>
@endif
@if ($L->dpo())<p>Lice za zaštitu podataka o ličnosti: {{ $L->dpo() }}.</p>@endif

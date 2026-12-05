@php $n = $L->controllerName(); @endphp
@if ($L->is('company'))
    <p>The website <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) is operated by the company @if($n)<strong>{{ $n }}</strong>@endif{{ $L->address() ? ', registered office: '.$L->address() : '' }}{{ $L->mb() ? ', registration number '.$L->mb() : '' }}{{ $L->pib() ? ', tax ID (PIB) '.$L->pib() : '' }}{{ $L->representative() ? ', represented by '.$L->representative() : '' }} (“we” or the “controller”).</p>
@elseif ($L->is('entrepreneur'))
    <p>The website <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) is operated by the sole trader (entrepreneur) @if($n)<strong>{{ $n }}</strong>@endif{{ $L->ownerName() && $L->businessName() ? ' ('.$L->ownerName().')' : '' }}{{ $L->address() ? ', registered office: '.$L->address() : '' }}{{ $L->mb() ? ', registration number '.$L->mb() : '' }}{{ $L->pib() ? ', tax ID (PIB) '.$L->pib() : '' }}, registered with the Serbian Business Registers Agency (“we” or the “controller”).</p>
@else
    <p>The website <strong>{{ $L->siteName() }}</strong> ({{ $L->siteUrl() }}) is run by a private individual, @if($n)<strong>{{ $n }}</strong>@endif{{ $L->address() ? ', '.$L->address() : '' }} (“we” or the “controller”). The website is not operated by a registered business.</p>
@endif
@if ($L->email() || $L->phone())
    <p>Contact: @if($L->email())<a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif{{ $L->email() && $L->phone() ? ' · ' : '' }}{{ $L->phone() }}@if($url = \App\Services\Legal\LegalPages::url('data')) · <a href="{{ $url }}">how to make a data request</a>@endif</p>
@endif
@if ($L->dpo())<p>Data protection officer: {{ $L->dpo() }}.</p>@endif

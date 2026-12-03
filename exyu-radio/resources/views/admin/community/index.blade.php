<x-admin.layout title="Zajednica slušalaca" subtitle="Nalozi slušalaca, omiljene pesme, komentari i newsletter – samo stvarni podaci.">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('admin.listeners.index') }}" class="stat hover:border-accent"><p class="stat-label">Nalozi slušalaca</p><p class="stat-value mt-1">{{ $listeners['total'] }}</p><p class="text-xs text-muted">{{ $listeners['verified'] }} potvrđenih · {{ $listeners['new30'] }} novih za 30 dana</p></a>
        <a href="{{ route('admin.comments.index') }}" class="stat hover:border-accent"><p class="stat-label">Komentari na čekanju</p><p class="stat-value mt-1 {{ ($comments['pending'] ?? 0) ? 'text-gold' : '' }}">{{ $comments['pending'] ?? 0 }}</p><p class="text-xs text-muted">{{ $comments['approved'] ?? 0 }} objavljenih</p></a>
        <div class="stat"><p class="stat-label">Omiljene pesme</p><p class="stat-value mt-1">{{ $favorites }}</p><p class="text-xs text-muted">ukupno označavanja</p></div>
        <div class="stat"><p class="stat-label">Glasovi ove nedelje</p><p class="stat-value mt-1">{{ $allVotes }}</p><p class="text-xs text-muted">{{ $accountVotes }} preko naloga</p></div>
        <div class="stat"><p class="stat-label">Newsletter</p><p class="stat-value mt-1">{{ $subscribers }}</p><p class="text-xs text-muted">potvrđenih pretplatnika</p></div>
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="a-card a-card-pad min-w-0">
            <h3 class="stat-label">Najomiljenije pesme slušalaca</h3>
            @if ($topFavorites->isEmpty())<p class="mt-3 text-sm text-muted">Još niko nije označio omiljenu pesmu.</p>@else
                <ol class="mt-3 space-y-1 text-sm">@foreach ($topFavorites as $t)<li class="flex gap-2"><span class="min-w-0 flex-1 truncate">{{ $t->artist?->name }} – {{ $t->title }}</span><span class="text-muted">♥ {{ $t->favorited_by_count }}</span></li>@endforeach</ol>
            @endif
        </section>
        <section class="a-card a-card-pad min-w-0 text-sm">
            <h3 class="stat-label">Stanje</h3>
            <ul class="mt-3 space-y-2">
                <li>Registracija: <strong>{{ setting('community.registration_open', true) ? 'otvorena' : 'zatvorena' }}</strong> · komentari: <strong>{{ setting('community.comments_enabled', true) ? (setting('community.comments_premoderate', true) ? 'uključeni, uz odobrenje' : 'uključeni, odmah vidljivi') : 'isključeni' }}</strong></li>
                <li>Glasanje: <strong>{{ setting('community.votes_require_account', false) ? 'samo prijavljeni slušaoci' : 'svi (prijavljeni glasaju preko naloga)' }}</strong></li>
                <li>Email: @if ($mailOk)<span class="badge badge-green">podešen</span>@else<span class="badge badge-red">nije podešen</span> – potvrde naloga i newsletter se ne mogu slati (mailer „{{ config('mail.default') }}“).@endif</li>
                <li>Blokiranih naloga: {{ $listeners['banned'] }} · javnih profila: {{ $listeners['public'] }}</li>
                @if ($lastCampaign)<li>Poslednja kampanja: <a class="text-accent" href="{{ route('admin.newsletter.show', $lastCampaign) }}">{{ $lastCampaign->subject }}</a> ({{ \App\Models\NewsletterCampaign::STATUSES[$lastCampaign->status] ?? '' }})</li>@endif
            </ul>
            <p class="mt-3 text-xs text-muted">Podešavanja › Zajednica slušalaca. Javne stranice: <a class="text-accent" target="_blank" href="{{ lroute('account.register') }}">registracija ↗</a>, <a class="text-accent" target="_blank" href="{{ lroute('dedications') }}">posvete ↗</a>.</p>
        </section>
    </div>
</x-admin.layout>

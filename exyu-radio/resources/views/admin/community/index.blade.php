<x-admin.layout :title="__('Zajednica slušalaca')" :subtitle="__('Nalozi slušalaca, omiljene pesme, komentari i newsletter – samo stvarni podaci.')">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <a href="{{ route('admin.listeners.index') }}" class="stat hover:border-accent"><p class="stat-label">{{ __('Nalozi slušalaca') }}</p><p class="stat-value mt-1">{{ $listeners['total'] }}</p><p class="text-xs text-muted">{{ $listeners['verified'] }} {{ __('potvrđenih · :new30 novih za 30 dana', ['new30' => $listeners['new30']]) }}</p></a>
        <a href="{{ route('admin.comments.index') }}" class="stat hover:border-accent"><p class="stat-label">{{ __('Komentari na čekanju') }}</p><p class="stat-value mt-1 {{ ($comments['pending'] ?? 0) ? 'text-gold' : '' }}">{{ $comments['pending'] ?? 0 }}</p><p class="text-xs text-muted">{{ $comments['approved'] ?? 0 }} {{ __('objavljenih') }}</p></a>
        <div class="stat"><p class="stat-label">{{ __('Omiljene pesme') }}</p><p class="stat-value mt-1">{{ $favorites }}</p><p class="text-xs text-muted">{{ __('ukupno označavanja') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Glasovi ove nedelje') }}</p><p class="stat-value mt-1">{{ $allVotes }}</p><p class="text-xs text-muted">{{ $accountVotes }} {{ __('preko naloga') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Newsletter') }}</p><p class="stat-value mt-1">{{ $subscribers }}</p><p class="text-xs text-muted">{{ __('potvrđenih pretplatnika') }}</p></div>
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="a-card a-card-pad min-w-0">
            <h3 class="stat-label">{{ __('Najomiljenije pesme slušalaca') }}</h3>
            @if ($topFavorites->isEmpty())<p class="mt-3 text-sm text-muted">{{ __('Još niko nije označio omiljenu pesmu.') }}</p>@else
                <ol class="mt-3 space-y-1 text-sm">@foreach ($topFavorites as $t)<li class="flex gap-2"><span class="min-w-0 flex-1 truncate">{{ $t->artist?->name }} – {{ $t->title }}</span><span class="text-muted">♥ {{ $t->favorited_by_count }}</span></li>@endforeach</ol>
            @endif
        </section>
        <section class="a-card a-card-pad min-w-0 text-sm">
            <h3 class="stat-label">{{ __('Stanje') }}</h3>
            <ul class="mt-3 space-y-2">
                <li>{{ __('Registracija:') }} <strong>{{ setting('community.registration_open', true) ? 'otvorena' : 'zatvorena' }}</strong> {{ __('· komentari:') }} <strong>{{ setting('community.comments_enabled', true) ? (setting('community.comments_premoderate', true) ? __('uključeni, uz odobrenje') : __('uključeni, odmah vidljivi')) : __('isključeni') }}</strong></li>
                <li>{{ __('Glasanje:') }} <strong>{{ setting('community.votes_require_account', false) ? __('samo prijavljeni slušaoci') : __('svi (prijavljeni glasaju preko naloga)') }}</strong></li>
                <li>{{ __('Email:') }} @if ($mailOk)<span class="badge badge-green">{{ __('podešen') }}</span>@else<span class="badge badge-red">{{ __('nije podešen') }}</span> {{ __('– potvrde naloga i newsletter se ne mogu slati (mailer „:value“).', ['value' => config('mail.default')]) }}@endif</li>
                <li>{{ __('Blokiranih naloga: :banned · javnih profila:', ['banned' => $listeners['banned']]) }} {{ $listeners['public'] }}</li>
                @if ($lastCampaign)<li>{{ __('Poslednja kampanja:') }} <a class="text-accent" href="{{ route('admin.newsletter.show', $lastCampaign) }}">{{ $lastCampaign->subject }}</a> ({{ __((string) (\App\Models\NewsletterCampaign::STATUSES[$lastCampaign->status] ?? '')) }})</li>@endif
            </ul>
            <p class="mt-3 text-xs text-muted">{{ __('Podešavanja › Zajednica slušalaca. Javne stranice:') }} <a class="text-accent" target="_blank" href="{{ lroute('account.register') }}">{{ __('registracija ↗') }}</a>, <a class="text-accent" target="_blank" href="{{ lroute('dedications') }}">{{ __('posvete ↗') }}</a>.</p>
        </section>
    </div>
</x-admin.layout>

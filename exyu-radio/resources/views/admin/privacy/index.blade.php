<x-admin.layout :title="__('Privatnost (GDPR / ZZPL)')">
    <div class="max-w-4xl space-y-5">
        <div class="a-card p-5 text-sm text-muted">
            <p>{{ __('Kada posetilac zatraži brisanje svojih podataka, pronađite ga po emailu (kontakt forma, newsletter) i/ili po imenu koje je koristio (poruke, muzičke želje) i obrišite sve zapise. IP adrese se nikad ne čuvaju u izvornom obliku (samo jednosmerni heš) i automatski se uklanjaju posle :value dana.', ['value' => setting('privacy.retention_days', 180)]) }}</p>
        </div>
        <form method="GET" class="a-card grid gap-4 p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div><label class="a-label">{{ __('Email') }}</label><input type="email" name="email" value="{{ request('email') }}" class="a-input"></div>
            <div><label class="a-label">{{ __('Ime / nadimak (tačno kako je upisano)') }}</label><input name="name" value="{{ request('name') }}" class="a-input"></div>
            <button class="a-btn a-btn-primary">{{ __('Pronađi') }}</button>
        </form>
        @if ($found)
            @php $total = collect($found)->sum(fn ($g) => $g->count()); @endphp
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Pronađeno zapisa:') }} {{ $total }}</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    <li>{{ __('Kontakt poruke:') }} {{ $found['contact']->count() }}</li>
                    <li>{{ __('Newsletter:') }} {{ $found['subscribers']->count() }}</li>
                    <li>{{ __('Poruke slušalaca:') }} {{ $found['messages']->count() }}</li>
                    <li>{{ __('Muzičke želje:') }} {{ $found['requests']->count() }}</li>
                </ul>
                @if ($total)
                    <form method="POST" action="{{ route('admin.privacy.erase') }}" class="mt-4 space-y-3" onsubmit="return window.confirm(@js(__('Trajno obrisati sve pronađene zapise?')))">
                        @csrf
                        <input type="hidden" name="email" value="{{ request('email') }}"><input type="hidden" name="name" value="{{ request('name') }}">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> {{ __('Potvrđujem da je zahtev za brisanje proveren.') }}</label>
                        <button class="a-btn a-btn-danger">{{ __('Obriši sve pronađene podatke') }}</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</x-admin.layout>

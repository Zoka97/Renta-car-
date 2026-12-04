<x-admin.layout :title="$c->subject" :subtitle="__('Newsletter kampanja')">
    <x-slot:actions>
        <a href="{{ route('admin.newsletter.index') }}" class="a-btn a-btn-ghost">{{ __('← Kampanje') }}</a>
        @if ($c->isEditable())<a href="{{ route('admin.newsletter.edit', $c) }}" class="a-btn a-btn-ghost">{{ __('Uredi') }}</a>@endif
        <form method="POST" action="{{ route('admin.newsletter.duplicate', $c) }}">@csrf<button class="a-btn a-btn-ghost">{{ __('Kopiraj') }}</button></form>
    </x-slot:actions>
    <div class="grid gap-3 sm:grid-cols-4">
        <div class="stat"><p class="stat-label">{{ __('Status') }}</p><p class="stat-value mt-1 text-xl">{{ __((string) (\App\Models\NewsletterCampaign::STATUSES[$c->status] ?? $c->status)) }}</p>
            @if ($c->scheduled_at && $c->status === 'scheduled')<p class="text-xs text-muted">{{ $c->scheduled_at->format('d.m.Y H:i') }}</p>@endif</div>
        <div class="stat"><p class="stat-label">{{ __('Primaoci') }}</p><p class="stat-value mt-1">{{ $c->status === 'draft' || $c->status === 'scheduled' ? $audience : $c->recipients }}</p><p class="text-xs text-muted">{{ $c->locale ? __('samo ').strtoupper($c->locale) : __('svi jezici') }} {{ __('· potvrđeni') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Poslato') }}</p><p class="stat-value mt-1">{{ $c->sent_count }}</p>@if ($c->recipients)<p class="text-xs text-muted">{{ round($c->sent_count / max(1, $c->recipients) * 100) }}%</p>@endif</div>
        <div class="stat"><p class="stat-label">{{ __('Neuspešno') }}</p><p class="stat-value mt-1 {{ $c->failed_count ? 'text-red-400' : '' }}">{{ $c->failed_count }}</p></div>
    </div>
    @if ($c->last_error)<div class="a-card a-card-pad mt-4 text-sm text-red-300">{{ __('Poslednja greška:') }} {{ $c->last_error }}</div>@endif

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad min-w-0 lg:col-span-2">
            <h3 class="stat-label">{{ __('Pregled') }}</h3>
            <iframe title="{{ __('Pregled emaila') }}" class="mt-3 h-[560px] w-full rounded-lg border border-line bg-white" sandbox srcdoc="{{ (new \App\Mail\NewsletterCampaignMail($c, null))->render() }}"></iframe>
        </section>
        <section class="space-y-4">
            <div class="a-card a-card-pad">
                <h3 class="stat-label">{{ __('Test email') }}</h3>
                <form method="POST" action="{{ route('admin.newsletter.test', $c) }}" class="mt-3 space-y-2">@csrf
                    <input type="email" name="email" value="{{ auth()->user()->email }}" class="a-input" required aria-label="{{ __('Email za test') }}">
                    <button class="a-btn a-btn-ghost w-full">{{ __('Pošalji test') }}</button></form>
            </div>
            <div class="a-card a-card-pad text-sm">
                <h3 class="stat-label">{{ __('Slanje') }}</h3>
                @if (! $mailOk)
                    <p class="mt-3 text-gold">{{ __('Email nije podešen (mailer „:value“) – slanje nije moguće.', ['value' => config('mail.default')]) }} <a class="text-accent" href="{{ route('admin.settings.edit', 'mail') }}">{{ __('Podešavanja') }}</a></p>
                @elseif ($c->isEditable())
                    <form method="POST" action="{{ route('admin.newsletter.send', $c) }}" class="mt-3 space-y-3" x-data="{ when: 'now' }" data-confirm="{{ __('Pokrenuti slanje kampanje :audience pretplatnika? Poslati emailovi se ne mogu povući.', ['audience' => $audience]) }}">@csrf
                        <label class="flex items-center gap-2"><input type="radio" name="when" value="now" x-model="when"> {{ __('Pošalji sada') }}</label>
                        <label class="flex items-center gap-2"><input type="radio" name="when" value="later" x-model="when"> {{ __('Zakaži') }}</label>
                        <input type="datetime-local" name="scheduled_at" x-show="when === 'later'" x-cloak class="a-input">
                        <button class="a-btn a-btn-primary w-full">{{ $c->status === 'scheduled' ? __('Promeni / pošalji') : __('Pokreni') }}</button>
                    </form>
                    <p class="mt-2 text-xs text-muted">{{ __('Šalje se :value emailova u minuti preko zakazanih zadataka (cron).', ['value' => (int) setting('newsletter.batch_size', 50)]) }}</p>
                @endif
                @if (in_array($c->status, ['sending', 'scheduled'], true))
                    <form method="POST" action="{{ route('admin.newsletter.stop', $c) }}" class="mt-3" data-confirm="{{ __('Zaustaviti slanje?') }}">@csrf<button class="a-btn a-btn-danger w-full">{{ __('Zaustavi') }}</button></form>
                @elseif ($c->status === 'failed')
                    <form method="POST" action="{{ route('admin.newsletter.resume', $c) }}" class="mt-3">@csrf<button class="a-btn a-btn-primary w-full">{{ __('Nastavi slanje') }}</button></form>
                @elseif ($c->status === 'sent')
                    <p class="mt-3 text-green-400">{{ __('Poslato :c.', ['c' => $c->sent_at?->format('d.m.Y H:i')]) }}</p>
                @endif
            </div>
        </section>
    </div>
</x-admin.layout>

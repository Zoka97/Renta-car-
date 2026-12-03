@if ($item)
    <div class="sm:col-span-2 grid gap-3 rounded-lg border border-line p-4 text-sm sm:grid-cols-4">
        <div><p class="stat-label">{{ __('Email') }}</p><p class="mt-1 break-all">{{ $item->email }}</p></div>
        <div><p class="stat-label">{{ __('Email potvrđen') }}</p><p class="mt-1">{{ $item->email_verified_at ? $item->email_verified_at->format('d.m.Y H:i') : __('Ne') }}</p></div>
        <div><p class="stat-label">{{ __('Registrovan / poslednja prijava') }}</p><p class="mt-1">{{ $item->created_at->format('d.m.Y') }} / {{ $item->last_login_at?->format('d.m.Y H:i') ?? '—' }}</p></div>
        <div><p class="stat-label">{{ __('Aktivnost') }}</p><p class="mt-1">{{ $item->favorites()->count() }} {{ __('omiljenih · :count komentara · :count2 poruka · :count3 želja', ['count' => $item->comments()->count(), 'count2' => $item->messages()->count(), 'count3' => $item->musicRequests()->count()]) }}</p></div>
        @unless ($item->email_verified_at)
            <div class="flex flex-wrap gap-2 sm:col-span-4">
                <button form="lv-verify" class="a-btn a-btn-ghost a-btn-sm">{{ __('Označi email kao potvrđen') }}</button>
                <button form="lv-resend" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pošalji ponovo link za potvrdu') }}</button>
            </div>
            @push('outside')
                <form id="lv-verify" method="POST" action="{{ route('admin.listeners.verify', $item) }}" data-confirm="{{ __('Označiti adresu kao potvrđenu bez klika na link?') }}">@csrf</form>
                <form id="lv-resend" method="POST" action="{{ route('admin.listeners.resend', $item) }}">@csrf</form>
            @endpush
        @endunless
        <p class="text-xs text-muted sm:col-span-4">{{ __('Lozinku slušaoca administrator ne vidi i ne menja – slušalac je resetuje preko „Zaboravljena lozinka“.') }}</p>
    </div>
@endif

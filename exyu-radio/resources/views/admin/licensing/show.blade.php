<x-admin.layout :title="__('Licenca …-').$license->key_hint" :subtitle="$license->customer">
    <x-slot:actions><a href="{{ route('admin.licensing.index') }}" class="a-btn a-btn-ghost">{{ __('← Sve licence') }}</a></x-slot:actions>
    @if (session('license_key'))
        <div class="a-card mb-5 border-accent p-5">
            <p class="a-label">{{ __('Licencni ključ') }}</p>
            <p class="mt-1 select-all font-mono text-2xl tracking-wider text-cream">{{ session('license_key') }}</p>
            <p class="mt-2 text-xs text-muted">{{ __('Pošaljite ga kupcu bezbednim kanalom. Ključ se ne prikazuje ponovo bez potvrde lozinke.') }}</p>
        </div>
    @endif
    @php
        $state = $license->state();
        $active = $license->activations->firstWhere('status', 'active');
    @endphp
    <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <form method="POST" action="{{ route('admin.licensing.update', $license) }}" class="a-card grid gap-3 p-5 sm:grid-cols-2">
                @csrf @method('PUT')
                <div class="flex items-center gap-2 sm:col-span-2"><span class="badge {{ \App\Models\License::stateBadge($state) }}">{{ __((string) (\App\Models\License::stateLabel($state))) }}</span>@if ($license->transfer_allowed)<span class="badge badge-gold">{{ __('prenos odobren') }}</span>@endif <span class="text-xs text-muted">{{ __('izdata') }} {{ $license->created_at->format('d.m.Y') }}</span></div>
                <label><span class="a-label">{{ __('Kupac') }}</span><input name="customer" required class="a-input" value="{{ old('customer', $license->customer) }}"></label>
                <label><span class="a-label">{{ __('Email') }}</span><input name="customer_email" type="email" class="a-input" value="{{ old('customer_email', $license->customer_email) }}"></label>
                <label><span class="a-label">{{ __('Domen (prazno = bilo koji)') }}</span><input name="domain" class="a-input" value="{{ old('domain', $license->domain) }}"></label>
                <div class="grid grid-cols-2 gap-2">
                    <label><span class="a-label">{{ __('Važi od') }}</span><input name="starts_at" type="date" required class="a-input" value="{{ old('starts_at', $license->starts_at->toDateString()) }}"></label>
                    <label><span class="a-label">{{ __('Važi do (prazno = neograničeno)') }}</span><input name="expires_at" type="date" class="a-input" value="{{ old('expires_at', $license->expires_at?->toDateString()) }}"></label>
                </div>
                <label class="sm:col-span-2"><span class="a-label">{{ __('Napomena') }}</span><textarea name="notes" rows="2" class="a-input">{{ old('notes', $license->notes) }}</textarea></label>
                @if ($errors->any())<ul class="text-xs text-red-400 sm:col-span-2">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                <div class="sm:col-span-2"><button class="a-btn a-btn-primary" @disabled($license->status === 'revoked')>{{ __('Sačuvaj') }}</button></div>
            </form>
            <div class="a-card overflow-x-auto">
                <h2 class="border-b border-line p-4 font-semibold">{{ __('Instalacije') }}</h2>
                <table class="a-table">
                    <thead><tr><th>{{ __('Domen') }}</th><th>{{ __('ID instalacije') }}</th><th>{{ __('Verzija') }}</th><th>{{ __('Aktivirana') }}</th><th>{{ __('Poslednja provera') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                    @forelse ($license->activations as $a)
                        <tr><td>{{ $a->domain }}</td><td><code class="text-xs">{{ \Illuminate\Support\Str::limit($a->installation_id, 18) }}</code></td><td>{{ $a->version ?: '—' }}</td><td class="text-xs">{{ $a->activated_at->format('d.m.Y H:i') }}</td><td class="text-xs">{{ $a->last_check_at?->format('d.m.Y H:i') ?? '—' }}</td><td><span class="badge {{ $a->status === 'active' ? 'badge-green' : 'badge-gray' }}">{{ $a->status === 'active' ? __('aktivna') : __('oslobođena ').$a->released_at?->format('d.m.Y') }}</span></td></tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-muted">{{ __('Licenca još nije aktivirana.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="a-card overflow-x-auto">
                <h2 class="border-b border-line p-4 font-semibold">{{ __('Istorija i pokušaji') }}</h2>
                @include('admin.licensing.partials.events', ['events' => $events, 'withLicense' => false])
            </div>
        </div>
        <div class="space-y-4">
            <div class="a-card space-y-2 p-5">
                <p class="font-semibold">{{ __('Radnje') }}</p>
                @php
                    $act = fn ($a, $label, $confirm, $cls = 'a-btn-ghost') => '<form method="POST" action="'.route('admin.licensing.action', $license).'" onsubmit="return window.confirm(\''.e($confirm).'\')">'.csrf_field().'<input type="hidden" name="action" value="'.$a.'"><button class="a-btn '.$cls.' w-full">'.e($label).'</button></form>';
                @endphp
                @if ($license->status === 'active')
                    {!! $act('suspend', 'Deaktiviraj', 'Deaktivirati licencu? Instalacija prelazi u ograničen rad pri sledećoj proveri.') !!}
                @elseif ($license->status === 'suspended')
                    {!! $act('reactivate', 'Ponovo aktiviraj', 'Ponovo aktivirati licencu?') !!}
                @endif
                @if ($license->status !== 'revoked')
                    @if ($active)
                        {!! $license->transfer_allowed ? $act('cancel_transfer', 'Povuci odobrenje prenosa', 'Povući odobrenje prenosa?') : $act('allow_transfer', 'Odobri prenos na drugu instalaciju', 'Odobriti prenos? Sledeća aktivacija sa nove instalacije preuzima licencu, a stara prestaje da važi.') !!}
                        {!! $act('release', 'Oslobodi instalaciju ('.$active->domain.')', 'Osloboditi trenutnu instalaciju? Ona prestaje da važi pri sledećoj proveri, a ključ se može aktivirati drugde.') !!}
                    @endif
                    <form method="POST" action="{{ route('admin.licensing.action', $license) }}" class="space-y-2 border-t border-line pt-3" onsubmit="return window.confirm(@js(__('Trajno opozvati licencu? Ovo se ne može poništiti.')))">
                        @csrf <input type="hidden" name="action" value="revoke">
                        <input type="password" name="password" required placeholder="{{ __('Lozinka za opoziv') }}" class="a-input" autocomplete="current-password">
                        <button class="a-btn a-btn-danger w-full">{{ __('Opozovi licencu (trajno)') }}</button>
                    </form>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.licensing.reveal', $license) }}" class="a-card space-y-2 p-5">
                @csrf
                <p class="font-semibold">{{ __('Prikaži ključ') }}</p>
                <input type="password" name="password" required placeholder="{{ __('Vaša lozinka') }}" class="a-input" autocomplete="current-password">
                @error('password')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                <button class="a-btn a-btn-ghost w-full">{{ __('Prikaži') }}</button>
            </form>
        </div>
    </div>
</x-admin.layout>

<x-admin.layout :title="__('Backup i restore')">
    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="a-card space-y-3 p-5">
            @csrf
            <h2 class="font-display text-xl text-cream">{{ __('Novi backup') }}</h2>
            <select name="type" class="a-input"><option value="full">{{ __('Baza + medijski fajlovi') }}</option><option value="database">{{ __('Samo baza') }}</option></select>
            <input name="notes" placeholder="{{ __('Napomena (opciono)') }}" class="a-input" maxlength="255">
            <button class="a-btn a-btn-primary">{{ __('Kreiraj backup sada') }}</button>
            <p class="text-xs text-muted">{{ __('Automatski:') }} <strong>{{ ['off' => __('isključen'), 'daily' => 'svaki dan u 03:30', 'weekly' => 'ponedeljkom u 03:30'][$schedule] ?? $schedule }}</strong> {{ __('(zahteva cron – vidi Sistem). Van hostinga:') }} <strong>{{ $offsite === 'none' ? __('isključeno') : strtoupper($offsite) }}</strong>. <a href="{{ route('admin.settings.edit', 'backup') }}" class="text-accent">{{ __('Podešavanja') }}</a></p>
            @if ($offsite !== 'none')
                <button form="offsite-test" class="a-btn a-btn-ghost a-btn-sm">{{ __('Testiraj vezu sa udaljenim serverom') }}</button>
            @endif
        </form>
        <form method="POST" action="{{ route('admin.backups.upload') }}" enctype="multipart/form-data" class="a-card space-y-3 p-5 xl:col-span-2" onsubmit="return window.confirm(@js(__('Svi trenutni podaci biće zamenjeni sadržajem arhive. Nastaviti?')))">
            @csrf
            <h2 class="font-display text-xl text-cream">{{ __('Vrati iz fajla') }}</h2>
            <p class="text-xs text-muted">{{ __('Otpremite ZIP koji je kreirao ExYu Radio backup (maks. :maxupload prema PHP podešavanjima). Pre vraćanja automatski se pravi sigurnosna kopija trenutne baze. Nakon vraćanja bićete odjavljeni.', ['maxupload' => $maxUpload]) }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <input type="file" name="file" accept=".zip" required class="a-input">
                <input type="password" name="password" required placeholder="{{ __('Vaša lozinka (potvrda)') }}" class="a-input" autocomplete="current-password">
            </div>
            <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="files" value="1" checked> {{ __('Vrati i medijske fajlove') }}</label>
            <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="ignore_key" value="1"> {{ __('Vrati i ako je backup sa drugim APP_KEY (2FA i sačuvane lozinke treba ponovo podesiti)') }}</label>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> {{ __('Razumem da se trenutni sadržaj zamenjuje') }}</label>
            <div><button class="a-btn a-btn-danger">{{ __('Vrati backup iz fajla') }}</button></div>
        </form>
    </div>
    <form id="offsite-test" method="POST" action="{{ route('admin.backups.offsite-test') }}" class="hidden">@csrf</form>

    <div class="a-card mt-6" x-data="{ restore: null }">
        <table class="a-table">
            <thead><tr><th>{{ __('Fajl') }}</th><th>{{ __('Tip') }}</th><th>{{ __('Veličina') }}</th><th>{{ __('Van hostinga') }}</th><th>{{ __('Kreirao') }}</th><th>{{ __('Napomena') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($backups as $b)
                <tr>
                    <td class="font-mono text-xs">{{ $b->filename }}<br><span class="text-muted">{{ $b->created_at?->format('d.m.Y H:i') }}</span></td>
                    <td>{{ $b->type === 'full' ? __('Puni') : __('Baza') }}</td>
                    <td class="text-xs">{{ number_format($b->size / 1048576, 2, ',', '.') }} {{ __('MB') }}</td>
                    <td>@if ($b->offsite_status === 'uploaded')<span class="badge badge-green">{{ __('poslato') }}</span>@elseif ($b->offsite_status === 'failed')<span class="badge badge-red" title="{{ $b->offsite_error }}">{{ __('greška') }}</span>@else<span class="text-xs text-muted">—</span>@endif</td>
                    <td class="text-xs">{{ $b->creator?->name ?? __('Automatski') }}</td>
                    <td class="max-w-56 text-xs text-muted">{{ $b->notes }}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('admin.backups.download', $b) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Preuzmi') }}</a>
                        @if ($offsite !== 'none')<form method="POST" action="{{ route('admin.backups.offsite', $b) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Pošalji') }}</button></form>@endif
                        <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="restore = {{ $b->id }}">{{ __('Vrati') }}</button>
                        <form method="POST" action="{{ route('admin.backups.destroy', $b) }}" class="inline" onsubmit="return window.confirm(@js(__('Obrisati backup?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši') }}</button></form>
                    </td>
                </tr>
                <tr x-show="restore === {{ $b->id }}" x-cloak>
                    <td colspan="7">
                        <form method="POST" action="{{ route('admin.backups.restore', $b) }}" class="flex flex-wrap items-center gap-3 rounded-lg bg-red-950/40 p-3">
                            @csrf
                            <span class="text-sm">{{ __('Vraćanje') }} <strong>{{ $b->filename }}</strong> {{ __('zamenjuje sve trenutne podatke.') }}</span>
                            <input type="password" name="password" required placeholder="{{ __('Vaša lozinka') }}" class="a-input max-w-52" autocomplete="current-password">
                            <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="files" value="1" checked> {{ __('mediji') }}</label>
                            <label class="inline-flex items-center gap-2 text-xs" title="{{ __('Vrati i ako je backup sa drugim APP_KEY (2FA i sačuvane lozinke treba ponovo podesiti)') }}"><input type="checkbox" name="ignore_key" value="1"> {{ __('drugi APP_KEY') }}</label>
                            <label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="confirm" value="1" required> {{ __('potvrđujem') }}</label>
                            <button class="a-btn a-btn-danger a-btn-sm">{{ __('Vrati') }}</button>
                            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="restore = null">{{ __('Otkaži') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">{{ __('Još nema backupa.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $backups->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>

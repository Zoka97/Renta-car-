<x-admin.layout :title="__('Sistemski dnevnici')" :subtitle="__('Poslednje greške i upozorenja aplikacije (storage/logs) i neuspeli pozadinski zadaci. Lozinke i ključevi se ne upisuju u log.')">
    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <div><label class="a-label" for="file">{{ __('Fajl') }}</label><select id="file" name="file" class="a-input">@forelse ($files as $f)<option @selected($f === $file)>{{ $f }}</option>@empty<option value="">{{ __('Nema log fajlova') }}</option>@endforelse</select></div>
        <div><label class="a-label" for="level">{{ __('Nivo') }}</label><select id="level" name="level" class="a-input"><option value="">{{ __('Svi') }}</option>@foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'] as $l)<option @selected(request('level') === $l)>{{ __((string) ($l)) }}</option>@endforeach</select></div>
        <button class="a-btn a-btn-ghost">{{ __('Prikaži') }}</button>
    </form>
    <div class="a-card divide-y divide-[var(--a-line)]">
        @forelse ($entries as $e)
            <details class="p-3">
                <summary class="flex cursor-pointer flex-wrap items-center gap-2 text-sm">
                    <span class="badge {{ in_array($e['level'], ['error', 'critical', 'alert', 'emergency']) ? 'badge-red' : ($e['level'] === 'warning' ? 'badge-gold' : '') }}">{{ $e['level'] }}</span>
                    <span class="text-xs text-muted">{{ $e['time'] }}</span>
                    <span class="min-w-0 flex-1 break-words">{{ $e['message'] }}</span>
                </summary>
                @if ($e['trace'])<pre class="mt-2 overflow-x-auto rounded-lg bg-sunken p-3 text-[11px] leading-relaxed">{{ $e['trace'] }}</pre>@endif
            </details>
        @empty
            <p class="empty-state">{{ __('Nema zapisa u logu:value.', ['value' => request('level') ? __(' za izabrani nivo') : '']) }}</p>
        @endforelse
    </div>
    <h2 class="mb-2 mt-8 font-display text-xl text-cream">{{ __('Neuspeli pozadinski zadaci') }}</h2>
    <div class="a-card overflow-x-auto">
        <table class="a-table"><thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Red') }}</th><th>{{ __('Greška') }}</th></tr></thead><tbody>
            @forelse ($failedJobs as $j)
                <tr><td class="whitespace-nowrap text-muted">{{ $j->failed_at }}</td><td>{{ $j->queue }}</td><td class="text-xs">{{ \Illuminate\Support\Str::limit(strtok($j->exception, "\n"), 220) }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty-state">{{ __('Nema neuspelih zadataka.') }}</td></tr>
            @endforelse
        </tbody></table>
    </div>
</x-admin.layout>

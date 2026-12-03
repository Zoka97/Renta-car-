<table class="a-table">
    <thead><tr><th>{{ __('Vreme') }}</th>@if ($withLicense)<th>{{ __('Licenca') }}</th>@endif<th>{{ __('Događaj') }}</th><th>{{ __('Domen / instalacija') }}</th><th>{{ __('Poruka') }}</th><th>{{ __('Ko') }}</th></tr></thead>
    <tbody>
    @forelse ($events as $e)
        <tr>
            <td class="whitespace-nowrap text-xs">{{ $e->created_at->format('d.m.Y H:i') }}</td>
            @if ($withLicense)<td>@if ($e->license)<a href="{{ route('admin.licensing.show', $e->license_id) }}" class="hover:text-accent">…-{{ $e->license->key_hint }}</a><br><span class="text-xs text-muted">{{ $e->license->customer }}</span>@else<span class="text-muted">—</span>@endif</td>@endif
            <td><span class="badge {{ $e->success ? 'badge-green' : 'badge-red' }}">{{ __((string) (\App\Models\LicenseEvent::LABELS[$e->event] ?? $e->event)) }}</span></td>
            <td class="text-xs">{{ $e->domain ?: '—' }}@if ($e->installation_id)<br><code>{{ \Illuminate\Support\Str::limit($e->installation_id, 16) }}</code>@endif</td>
            <td class="text-sm">{{ stored_text($e->message) }}</td>
            <td class="text-xs text-muted">{{ $e->user?->name ?? __($e->installation_id || $e->ip_hash ? 'instalacija' : 'sistem') }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="py-6 text-center text-muted">{{ __('Nema događaja.') }}</td></tr>
    @endforelse
    </tbody>
</table>

<x-admin.layout :title="__('Audit zapis #:id', ['id' => $log->id])">
    <x-slot:actions><a href="{{ route('admin.audit.index') }}" class="a-btn a-btn-ghost">{{ __('← Audit log') }}</a></x-slot:actions>
    <div class="a-card max-w-5xl p-5 text-sm">
        <p><strong>{{ $log->event }}</strong> · {{ $log->created_at?->format('d.m.Y H:i:s') }} · {{ $log->user?->name ?? __('Sistem') }} {{ __('· IP') }} {{ $log->ip }}</p>
        <p class="mt-1 text-muted">{{ stored_text($log->description) }} @if ($log->auditable_type)({{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }})@endif</p>
        <p class="mt-1 break-all text-xs text-muted">{{ $log->url }} · {{ $log->user_agent }}</p>
        <table class="a-table mt-4">
            <thead><tr><th>{{ __('Polje') }}</th><th>{{ __('Staro') }}</th><th>{{ __('Novo') }}</th></tr></thead>
            <tbody>
            @foreach (collect(array_keys($log->old_values ?? []))->merge(array_keys($log->new_values ?? []))->unique() as $k)
                <tr><td class="align-top font-mono text-xs">{{ $k }}</td>
                    <td class="max-w-md align-top"><pre class="whitespace-pre-wrap break-all text-xs text-red-200">{{ is_scalar($log->old_values[$k] ?? null) || ($log->old_values[$k] ?? null) === null ? \Illuminate\Support\Str::limit((string) ($log->old_values[$k] ?? ''), 2000) : json_encode($log->old_values[$k], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></td>
                    <td class="max-w-md align-top"><pre class="whitespace-pre-wrap break-all text-xs text-emerald-200">{{ is_scalar($log->new_values[$k] ?? null) || ($log->new_values[$k] ?? null) === null ? \Illuminate\Support\Str::limit((string) ($log->new_values[$k] ?? ''), 2000) : json_encode($log->new_values[$k], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-admin.layout>

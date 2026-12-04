<table class="a-table">
    <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Agent') }}</th><th>{{ __('Zadatak') }}</th><th>{{ __('Status') }}</th><th>{{ __('Rezultat / greška') }}</th><th class="text-right">{{ __('Tokeni') }}</th><th class="text-right">{{ __('Cena') }}</th></tr></thead>
    <tbody>
    @forelse ($runs as $r)
        <tr>
            <td class="whitespace-nowrap text-xs"><a href="{{ route('admin.ai.runs.show', $r) }}" class="text-accent">{{ $r->created_at->format('d.m. H:i:s') }}</a></td>
            <td class="text-xs">{{ $r->agent }}</td>
            <td class="text-xs">{{ $r->task }}</td>
            <td><span class="badge {{ ['success' => 'badge-green', 'failed' => 'badge-red', 'blocked' => 'badge-orange', 'running' => 'badge-blue'][$r->status] ?? 'badge-gray' }}">{{ $r->status }}</span></td>
            <td class="max-w-md text-xs {{ $r->error ? 'text-red-300' : 'text-muted' }}">{{ \Illuminate\Support\Str::limit($r->error ?: $r->summary, 140) }}</td>
            <td class="text-right text-xs">{{ number_format($r->input_tokens + $r->output_tokens) }}@if($r->web_searches) · {{ $r->web_searches }} {{ __('pretr.') }}@endif</td>
            <td class="text-right text-xs">${{ number_format((float) $r->cost_usd, 4) }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-6 text-center text-sm text-muted">{{ __('Još nema aktivnosti.') }}</td></tr>
    @endforelse
    </tbody>
</table>

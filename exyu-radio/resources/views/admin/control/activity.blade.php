<x-admin.layout :title="__('Nedavne aktivnosti')" :subtitle="$all ? __('Sve zabeležene izmene (audit log) – ko, kada i šta.') : __('Vaše zabeležene izmene. Izmene drugih korisnika vidi uloga sa dozvolom „Audit log“.')">
    <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="a-card overflow-x-auto">
            <table class="a-table">
                <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Korisnik') }}</th><th>{{ __('Radnja') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-muted">{{ $log->created_at?->format('d.m.Y. H:i') }}</td>
                            <td>{{ $log->user?->name ?? __('Sistem') }}</td>
                            <td>{{ stored_text($log->description ?: $log->event) }} @if ($log->auditable_type)<span class="badge ml-1">{{ class_basename($log->auditable_type) }}</span>@endif</td>
                            <td class="text-right">@if ($all)<a href="{{ route('admin.audit.show', $log) }}" class="text-xs text-accent">{{ __('Detalji') }}</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">{{ __('Još nema zabeleženih aktivnosti.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-3">{{ $logs->links() }}</div>
        </div>
        <aside class="a-card a-card-pad h-max">
            <h2 class="stat-label">{{ __('Nedavno ste otvarali') }}</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @forelse ($recent as $r)
                    <li><a href="{{ $r->url }}" class="flex justify-between gap-2 rounded px-1 py-1 hover:bg-panel-2"><span class="truncate">{{ stored_text($r->title) }}</span><span class="shrink-0 text-[11px] text-muted">{{ \Illuminate\Support\Carbon::parse($r->visited_at)->diffForHumans(null, true) }}</span></a></li>
                @empty
                    <li class="text-muted">{{ __('Još nema zapisa.') }}</li>
                @endforelse
            </ul>
        </aside>
    </div>
</x-admin.layout>

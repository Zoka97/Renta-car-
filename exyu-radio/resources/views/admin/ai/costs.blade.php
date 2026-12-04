<x-admin.layout :title="__('AI troškovi i potrošnja')" :subtitle="__('Troškovi i potrošnja izračunati iz stvarno zabeleženih poziva AI modelu (cene po milionu tokena iz config/exyu_ai.php).')">
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @foreach ([7 => '7 dana', 30 => '30 dana', 90 => '90 dana', 365 => '12 meseci'] as $d => $l)<a href="?days={{ $d }}" class="tab {{ $days === $d ? 'active' : '' }}">{{ __((string) ($l)) }}</a>@endforeach
    </form>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="stat"><p class="stat-label">{{ __('Ovaj mesec') }}</p><p class="stat-value mt-1">${{ number_format($month, 2) }}</p><p class="text-xs text-muted">{{ $budget > 0 ? __('globalni budžet $').number_format($budget, 2).' ('.round($month / $budget * 100).'%)' : __('globalni budžet nije postavljen') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Izabrani period') }}</p><p class="stat-value mt-1">${{ number_format(array_sum($series), 2) }}</p><p class="text-xs text-muted">{{ $byAgent->sum('runs') }} {{ __('poziva') }}</p></div>
        <div class="stat"><p class="stat-label">{{ __('Tokeni (ulaz / izlaz)') }}</p><p class="stat-value mt-1 !text-2xl">{{ number_format($byAgent->sum('tin'), 0, ',', '.') }} / {{ number_format($byAgent->sum('tout'), 0, ',', '.') }}</p><p class="text-xs text-muted">{{ __('web pretraga:') }} {{ $byAgent->sum('ws') }}</p></div>
    </div>
    <section class="a-card a-card-pad mt-4">
        <h2 class="stat-label">{{ __('Trošak po danu') }}</h2>
        @php $max = max(0.0001, max($series ?: [0])); @endphp
        @if (array_sum($series) > 0)
            <div class="mt-3 flex h-32 items-end gap-[2px]" role="img" aria-label="{{ __('Trošak AI po danu') }}">
                @foreach ($series as $d => $c)<div class="flex-1 rounded-t bg-gold/70 hover:bg-gold" style="height: {{ max(1, round($c / $max * 100)) }}%" title="{{ \Carbon\Carbon::parse($d)->format('d.m.') }}: ${{ number_format($c, 4) }}"></div>@endforeach
            </div>
        @else
            <p class="empty-state">{{ __('U ovom periodu nije bilo plaćenih AI poziva.') }}</p>
        @endif
    </section>
    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section class="a-card overflow-x-auto">
            <h2 class="stat-label p-4">{{ __('Po agentu') }}</h2>
            <table class="a-table"><thead><tr><th>{{ __('Agent') }}</th><th class="text-right">{{ __('Poziva') }}</th><th class="text-right">{{ __('Greške') }}</th><th class="text-right">{{ __('Trošak') }}</th><th class="text-right">{{ __('Mes. budžet') }}</th></tr></thead><tbody>
                @forelse ($byAgent as $r)<tr><td>{{ $agents[$r->agent]->name ?? $r->agent }}</td><td class="text-right">{{ $r->runs }}</td><td class="text-right {{ $r->failed ? 'text-danger' : '' }}">{{ $r->failed }}</td><td class="text-right">${{ number_format($r->cost, 4) }}</td><td class="text-right text-muted">{{ isset($agents[$r->agent]) ? '$'.number_format($agents[$r->agent]->monthly_budget_usd, 2) : '—' }}</td></tr>
                @empty<tr><td colspan="5" class="empty-state">{{ __('Nema zabeleženih poziva.') }}</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="a-card overflow-x-auto">
            <h2 class="stat-label p-4">{{ __('Po modelu i zadatku') }}</h2>
            <table class="a-table"><tbody>
                @foreach ($byModel as $r)<tr><td><span class="badge">{{ __('model') }}</span> {{ config('exyu_ai.models.'.$r->model.'.label', $r->model) }}</td><td class="text-right">{{ $r->runs }}</td><td class="text-right">${{ number_format($r->cost, 4) }}</td></tr>@endforeach
                @foreach ($byTask as $r)<tr><td><span class="badge">{{ __('zadatak') }}</span> {{ $r->task }} <span class="text-muted">({{ $r->agent }})</span></td><td class="text-right">{{ $r->runs }}</td><td class="text-right">${{ number_format($r->cost, 4) }}</td></tr>@endforeach
                @if ($byModel->isEmpty() && $byTask->isEmpty())<tr><td class="empty-state">{{ __('Nema podataka.') }}</td></tr>@endif
            </tbody></table>
        </section>
    </div>
</x-admin.layout>

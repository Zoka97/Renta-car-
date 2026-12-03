<table class="a-table w-full">
    <thead><tr><th>{{ __('Reklama') }}</th><th>{{ __('Kampanja') }}</th><th>{{ __('Oglašivač') }}</th><th>{{ __('Pozicija') }}</th><th class="text-right">{{ __('Prikazi') }}</th><th class="text-right">{{ __('Klikovi') }}</th><th class="text-right">{{ __('CTR') }}</th><th class="text-right">{{ __('Iznos (:currency)', ['currency' => $currency]) }}</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td>{{ $r->ad->name }}</td><td>{{ $r->ad->campaign ?: '—' }}</td><td>{{ $r->ad->advertiser?->name ?? '—' }}</td><td>{{ $r->ad->placement?->name }}</td>
            <td class="text-right">{{ number_format($r->impressions, 0, ',', '.') }}</td><td class="text-right">{{ number_format($r->clicks, 0, ',', '.') }}</td><td class="text-right">{{ number_format($r->ctr, 2, ',', '.') }}%</td>
            <td class="text-right">@if ($r->cost !== null){{ number_format($r->cost, 2, ',', '.') }} <span class="text-xs text-muted">{{ strtoupper($r->ad->price_model) }}</span>@if ($r->ad->budget !== null)<br><span class="text-xs text-muted">{{ __('budžet') }} {{ number_format((float) $r->ad->budget, 2, ',', '.') }}{{ $r->ad->budgetExhausted() ? __(' – potrošen') : '' }}</span>@endif @else — @endif</td></tr>
    @empty
        <tr><td colspan="8" class="py-6 text-center">{{ __('Nema reklama za izabrane kriterijume.') }}</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="font-semibold"><td colspan="4">{{ __('Ukupno') }}</td><td class="text-right">{{ number_format($totals['i'], 0, ',', '.') }}</td><td class="text-right">{{ number_format($totals['c'], 0, ',', '.') }}</td><td class="text-right">{{ $totals['i'] ? number_format($totals['c'] / $totals['i'] * 100, 2, ',', '.') : '0,00' }}%</td><td class="text-right">{{ $totals['cost'] === null ? '—' : number_format($totals['cost'], 2, ',', '.') }}</td></tr></tfoot>
</table>

<table class="a-table w-full">
    <thead><tr><th>Reklama</th><th>Kampanja</th><th>Oglašivač</th><th>Pozicija</th><th class="text-right">Prikazi</th><th class="text-right">Klikovi</th><th class="text-right">CTR</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td>{{ $r->ad->name }}</td><td>{{ $r->ad->campaign ?: '—' }}</td><td>{{ $r->ad->advertiser?->name ?? '—' }}</td><td>{{ $r->ad->placement?->name }}</td>
            <td class="text-right">{{ number_format($r->impressions, 0, ',', '.') }}</td><td class="text-right">{{ number_format($r->clicks, 0, ',', '.') }}</td><td class="text-right">{{ number_format($r->ctr, 2, ',', '.') }}%</td></tr>
    @empty
        <tr><td colspan="7" class="py-6 text-center">Nema reklama za izabrane kriterijume.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="font-semibold"><td colspan="4">Ukupno</td><td class="text-right">{{ number_format($totals['i'], 0, ',', '.') }}</td><td class="text-right">{{ number_format($totals['c'], 0, ',', '.') }}</td><td class="text-right">{{ $totals['i'] ? number_format($totals['c'] / $totals['i'] * 100, 2, ',', '.') : '0,00' }}%</td></tr></tfoot>
</table>

<x-admin.layout title="Nedeljni SEO izveštaji" subtitle="Izveštaj se pravi automatski ponedeljkom u 07:10 (Podešavanja › SEO) iz stvarnih podataka: SEO analize, provere linkova, 404 dnevnika i Search Console-a.">
    <x-slot:actions><form method="POST" action="{{ route('admin.seo.reports.store') }}">@csrf<button class="a-btn a-btn-primary">Napravi izveštaj sada</button></form></x-slot:actions>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>Period</th><th class="text-right">Prosečna ocena</th><th class="text-right">Neispravni linkovi</th><th class="text-right">Mogući duplikati</th><th class="text-right">Klikovi (Google)</th><th>AI rezime</th><th></th></tr></thead>
            <tbody>
            @forelse ($reports as $r)
                <tr>
                    <td>{{ $r->period_start->format('d.m.') }} – {{ $r->period_end->format('d.m.Y') }}</td>
                    <td class="text-right">{{ $r->d('audits.avg') ?? '—' }}</td><td class="text-right">{{ $r->d('links.broken', 0) }}</td><td class="text-right">{{ $r->d('duplicates.articles', 0) }}</td>
                    <td class="text-right">{{ $r->d('gsc') ? number_format($r->d('gsc.current.clicks'), 0, ',', '.') : '—' }}</td>
                    <td>{!! $r->ai_summary ? '<span class="badge badge-green">da</span>' : '<span class="badge badge-gray">ne</span>' !!}</td>
                    <td class="text-right"><a href="{{ route('admin.seo.reports.show', $r) }}" class="a-btn a-btn-ghost a-btn-sm">Otvori</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">Još nema izveštaja.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</x-admin.layout>

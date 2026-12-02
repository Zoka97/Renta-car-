<x-admin.layout title="Kontrolna tabla">
    @if ($needs2fa)
        <div class="mb-5 rounded-xl border border-amber-600/40 bg-amber-900/20 p-4 text-sm text-amber-100">Dvofaktorska autentifikacija nije uključena na vašem nalogu. <a href="{{ route('admin.profile.2fa') }}" class="font-semibold text-accent underline">Uključite je sada</a>.</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><p class="a-label">Posete (30 dana)</p><p class="stat-value">{{ number_format($totals['views'], 0, ',', '.') }}</p><p class="text-xs text-muted">Danas: {{ $totals['today'] }} · jedinstvenih: {{ $totals['visitors'] }}</p></div>
        <div class="stat">
            <p class="a-label">Stream / slušaoci</p>
            @if (! $stream->isConfigured())
                <p class="stat-value text-muted">—</p><p class="text-xs text-muted">Stream nije podešen. @can('stream.manage')<a class="text-accent" href="{{ route('admin.stream.edit') }}">Podesi</a>@endcan</p>
            @else
                <p class="stat-value">{{ $stream->status === 'online' ? ($stream->current_listeners ?? '—') : '—' }}</p>
                <p class="text-xs"><span class="badge {{ $stream->status === 'online' ? 'badge-green' : ($stream->status === 'offline' ? 'badge-red' : 'badge-gray') }}">{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => 'NEPOZNATO'][$stream->status] ?? $stream->status }}</span>
                    <span class="text-muted">rekord: {{ $stream->peak_listeners ?? '—' }}{{ $stream->last_checked_at ? ' · provereno '.$stream->last_checked_at->diffForHumans() : '' }}</span></p>
            @endif
        </div>
        <a href="{{ route('admin.moderation.index', 'messages') }}" class="stat hover:border-accent"><p class="a-label">Poruke na čekanju</p><p class="stat-value {{ $stats['pending_messages'] ? 'text-accent' : '' }}">{{ $stats['pending_messages'] }}</p><p class="text-xs text-muted">Nove kontakt poruke: {{ $stats['new_contact'] }}</p></a>
        <a href="{{ route('admin.moderation.index', 'requests') }}" class="stat hover:border-accent"><p class="a-label">Muzičke želje na čekanju</p><p class="stat-value {{ $stats['pending_requests'] ? 'text-accent' : '' }}">{{ $stats['pending_requests'] }}</p></a>
        <div class="stat"><p class="a-label">Članci</p><p class="stat-value">{{ $stats['articles'] }}</p><p class="text-xs text-muted">Objavljeno: {{ $stats['articles_published'] }}</p></div>
        <div class="stat"><p class="a-label">Aktivne kampanje</p><p class="stat-value">{{ $stats['active_campaigns'] }}</p></div>
        <div class="stat"><p class="a-label">Posete ukupno</p><p class="stat-value">{{ number_format($totals['all_time'], 0, ',', '.') }}</p></div>
        @if ($failedLogins !== null)
            <a href="{{ route('admin.security.index') }}" class="stat hover:border-accent"><p class="a-label">Neuspešne prijave (24h)</p><p class="stat-value {{ $failedLogins > 10 ? 'text-red-400' : '' }}">{{ $failedLogins }}</p></a>
        @endif
    </div>

    <div class="mt-6 a-card p-5">
        <h2 class="mb-4 font-display text-xl text-cream">Posete po danima (30 dana)</h2>
        @php $max = max(1, max($daily ?: [0])); @endphp
        <div class="flex h-40 items-end gap-[3px]" role="img" aria-label="Grafikon poseta po danima">
            @foreach ($daily as $day => $c)
                <div class="group relative flex-1 rounded-t bg-accent/70 hover:bg-accent" style="height: {{ max(2, round($c / $max * 100)) }}%">
                    <span class="pointer-events-none absolute bottom-full left-1/2 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded bg-black px-2 py-1 text-[11px] group-hover:block">{{ \Carbon\Carbon::parse($day)->format('d.m.') }}: {{ $c }}</span>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between text-[11px] text-muted"><span>{{ \Carbon\Carbon::parse(array_key_first($daily))->format('d.m.') }}</span><span>danas</span></div>
        <p class="mt-3 text-xs text-muted">Statistika je sopstvena (bez kolačića, bez botova). Za detaljniju analitiku podesite GA4 u Podešavanjima → SEO.</p>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">Najposećenije stranice</h2>
            <table class="a-table"><tbody>
                @forelse ($topPages as $p)<tr><td class="max-w-[16rem] truncate" title="{{ $p->path }}">{{ $p->title ?: $p->path }}<br><span class="text-[11px] text-muted">{{ $p->path }}</span></td><td class="text-right">{{ $p->c }}</td></tr>
                @empty<tr><td class="text-muted">Još nema podataka.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">Najčitaniji članci</h2>
            <table class="a-table"><tbody>
                @forelse ($topArticles as $a)<tr><td><a class="hover:text-accent" href="{{ route('admin.articles.edit', $a) }}">{{ $a->t('title') }}</a></td><td class="text-right">{{ $a->views }}</td></tr>
                @empty<tr><td class="text-muted">Nema objavljenih članaka.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">Izvori poseta i uređaji</h2>
            <table class="a-table"><tbody>
                @forelse ($referrers as $r)<tr><td>{{ $r->referrer_host }}</td><td class="text-right">{{ $r->c }}</td></tr>
                @empty<tr><td class="text-muted">Nema zabeleženih izvora.</td></tr>@endforelse
                @foreach ($devices as $d => $c)<tr><td class="text-muted">Uređaj: {{ ['desktop' => 'Računar', 'mobile' => 'Mobilni', 'tablet' => 'Tablet'][$d] ?? $d }}</td><td class="text-right">{{ $c }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>

    @if ($recentActions->isNotEmpty())
        <div class="mt-6 a-card">
            <div class="flex items-center border-b border-line p-4"><h2 class="font-display text-xl text-cream">Poslednje akcije administratora</h2><a href="{{ route('admin.audit.index') }}" class="ml-auto text-xs text-accent">Sve →</a></div>
            <table class="a-table"><tbody>
                @foreach ($recentActions as $log)
                    <tr><td class="whitespace-nowrap text-muted">{{ $log->created_at?->format('d.m. H:i') }}</td><td>{{ $log->user?->name ?? 'Sistem' }}</td><td>{{ $log->description ?: $log->event }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
    @endif
</x-admin.layout>

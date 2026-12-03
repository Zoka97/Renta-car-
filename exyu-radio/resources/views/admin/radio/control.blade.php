@php $u = auth()->user(); $cur = $np['current'] ?? null; @endphp
<x-admin.layout title="Radio kontrolni centar" subtitle="Pregled lanca emitovanja: stream → trenutna pesma → red želja → istorija. CMS ne emituje zvuk; emitovanjem upravlja streaming/automation softver.">
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad">
            <h2 class="stat-label">Stream</h2>
            @if (! $s->isConfigured())
                <p class="mt-2"><span class="badge badge-gold">Not Connected</span></p>
                <p class="mt-2 text-sm text-muted">Stream nije podešen ili je isključen.</p>
            @else
                <p class="mt-2 flex items-center gap-2 text-2xl font-bold {{ $s->status === 'online' ? 'text-success' : ($s->status === 'offline' ? 'text-danger' : 'text-muted') }}"><span class="dot"></span>{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => 'NEPROVERENO'][$s->status] ?? strtoupper($s->status) }}</p>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                    <dt class="text-muted">Tip</dt><dd>{{ strtoupper($s->stream_type) }}{{ $s->bitrate ? ' · '.$s->bitrate.' kbps' : '' }}</dd>
                    <dt class="text-muted">Slušaoci</dt><dd>{{ $s->status === 'online' && $s->current_listeners !== null ? $s->current_listeners.' (rekord '.$s->peak_listeners.')' : 'nije dostupno' }}</dd>
                    <dt class="text-muted">Provereno</dt><dd>{{ $s->last_checked_at?->diffForHumans() ?? 'nikad' }}</dd>
                    <dt class="text-muted">Rezervni stream</dt><dd>{{ $s->fallback_stream_url ? 'podešen' : 'nije podešen' }}</dd>
                </dl>
                @if ($s->last_error)<p class="mt-2 text-xs text-danger">{{ $s->last_error }}</p>@endif
            @endif
            @if ($u->hasPermission('stream.manage'))
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($s->stream_url)<form method="POST" action="{{ route('admin.stream.test') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Proveri sada</button></form>@endif
                    <a href="{{ route('admin.stream.edit') }}" class="a-btn a-btn-ghost a-btn-sm">Podešavanja streama</a>
                </div>
            @endif
        </section>

        <section class="a-card a-card-pad">
            <h2 class="stat-label">Trenutno / sledeće</h2>
            @if ($cur)
                <p class="mt-2 truncate text-lg font-semibold text-cream">{{ $cur['title'] }}</p>
                <p class="truncate text-sm text-muted">{{ $cur['artist'] }}{{ $cur['year'] ? ' · '.$cur['year'] : '' }}</p>
                <p class="mt-1 text-[11px] text-muted">{{ $cur['track_id'] ? 'Prepoznato u biblioteci' : 'Nije prepoznato u biblioteci' }}</p>
            @elseif ($s->isConfigured())
                <p class="mt-2 text-sm text-muted">Streaming server trenutno ne šalje naziv pesme{{ $s->current_title ? '. Poslednji primljen: „'.$s->current_title.'“' : '' }}.</p>
            @else
                <p class="mt-2 text-sm text-muted">Nema podataka dok stream nije povezan.</p>
            @endif
            @if ($np['next'] ?? null)
                <p class="mt-4 text-xs text-muted">Sledeće ({{ $s->next_track_source === 'automation_api' ? 'iz automation softvera' : 'iz plejliste' }})</p>
                <p class="truncate text-sm text-cream">{{ $np['next']['artist'] ?? '' }} – {{ $np['next']['title'] ?? '' }}</p>
            @else
                <p class="mt-4 text-xs text-muted">Sledeća pesma: {{ $s->next_track_source === 'none' ? 'izvor nije podešen' : 'nije poznata' }}.</p>
            @endif
            @if ($s->activePlaylist)<p class="mt-3 text-xs">Aktivna plejlista: <a href="{{ route('admin.playlists.edit', $s->activePlaylist) }}" class="text-accent">{{ $s->activePlaylist->name }}</a></p>@endif
        </section>

        <section class="a-card a-card-pad">
            <h2 class="stat-label">Muzičke želje</h2>
            <p class="mt-2 text-sm">Streaming sistem za želje: <strong class="text-cream">{{ $driver->label() }}</strong></p>
            @if ($pendingRequests !== null)<p class="mt-1 text-sm">Na moderaciji: <a href="{{ route('admin.moderation.index', 'requests') }}" class="font-semibold text-accent">{{ $pendingRequests }}</a></p>@endif
            <p class="mt-3 text-xs text-muted">Otvoreni red ({{ $queue->count() }})</p>
            <ol class="mt-1 space-y-1 text-sm">
                @forelse ($queue as $q)<li class="flex gap-2"><span class="flex-1 truncate">{{ $q->track?->label() ?? '—' }}</span><span class="badge">{{ \App\Models\RequestQueueItem::STATUSES[$q->status] ?? $q->status }}</span></li>
                @empty<li class="text-muted">Red je prazan.</li>@endforelse
            </ol>
            @if (module_enabled('ai') && $u->hasPermission('ai.view'))<a href="{{ route('admin.ai.queue.index') }}" class="mt-3 inline-block text-xs font-semibold text-accent">Upravljaj redom →</a>@endif
        </section>
    </div>

    <section class="a-card mt-4 overflow-x-auto">
        <div class="flex items-center p-4"><h2 class="stat-label flex-1">Istorija emitovanja</h2>@if ($u->hasPermission('music.manage'))<a href="{{ route('admin.history.index') }}" class="text-xs font-semibold text-accent">Sva istorija →</a>@endif</div>
        <table class="a-table">
            <thead><tr><th>Vreme</th><th>Pesma</th><th>Izvor</th><th class="text-right">Slušaoci</th></tr></thead>
            <tbody>
                @forelse ($history as $h)
                    <tr><td class="whitespace-nowrap text-muted">{{ $h->played_at?->format('d.m. H:i') }}</td><td>{{ $h->track?->label() ?? trim(($h->artist_name ? $h->artist_name.' – ' : '').($h->track_title ?? $h->raw_title)) }}</td><td><span class="badge">{{ $h->source }}</span></td><td class="text-right">{{ $h->listeners ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Još nema zabeleženih emitovanja. Istorija se puni iz metapodataka streama ili automation softvera.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin.layout>

@php $u = auth()->user(); $cur = $np['current'] ?? null; @endphp
<x-admin.layout :title="__('Radio kontrolni centar')" :subtitle="__('Pregled lanca emitovanja: stream → trenutna pesma → red želja → istorija. CMS ne emituje zvuk; emitovanjem upravlja streaming/automation softver.')">
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Stream') }}</h2>
            @if (! $s->isConfigured())
                <p class="mt-2"><span class="badge badge-gold">{{ __('Not Connected') }}</span></p>
                <p class="mt-2 text-sm text-muted">{{ __('Stream nije podešen ili je isključen.') }}</p>
            @else
                <p class="mt-2 flex items-center gap-2 text-2xl font-bold {{ $s->status === 'online' ? 'text-success' : ($s->status === 'offline' ? 'text-danger' : 'text-muted') }}"><span class="dot"></span>{{ ['online' => 'ONLINE', 'offline' => 'OFFLINE', 'unknown' => 'NEPROVERENO'][$s->status] ?? strtoupper($s->status) }}</p>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                    <dt class="text-muted">{{ __('Tip') }}</dt><dd>{{ strtoupper($s->stream_type) }}{{ $s->bitrate ? ' · '.$s->bitrate.' kbps' : '' }}</dd>
                    <dt class="text-muted">{{ __('Slušaoci') }}</dt><dd>{{ $s->status === 'online' && $s->current_listeners !== null ? $s->current_listeners.' (rekord '.$s->peak_listeners.')' : __('nije dostupno') }}</dd>
                    <dt class="text-muted">{{ __('Provereno') }}</dt><dd>{{ $s->last_checked_at?->diffForHumans() ?? __('nikad') }}</dd>
                    <dt class="text-muted">{{ __('Rezervni stream') }}</dt><dd>{{ $s->fallback_stream_url ? __('podešen') : __('nije podešen') }}</dd>
                </dl>
                @if ($s->last_error)<p class="mt-2 text-xs text-danger">{{ $s->last_error }}</p>@endif
            @endif
            @if ($u->hasPermission('stream.manage'))
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($s->stream_url)<form method="POST" action="{{ route('admin.stream.test') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri sada') }}</button></form>@endif
                    <a href="{{ route('admin.stream.edit') }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Podešavanja streama') }}</a>
                </div>
            @endif
        </section>

        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Trenutno / sledeće') }}</h2>
            @if ($cur)
                <p class="mt-2 truncate text-lg font-semibold text-cream">{{ $cur['title'] }}</p>
                <p class="truncate text-sm text-muted">{{ $cur['artist'] }}{{ $cur['year'] ? ' · '.$cur['year'] : '' }}</p>
                <p class="mt-1 text-[11px] text-muted">{{ $cur['track_id'] ? __('Prepoznato u biblioteci') : __('Nije prepoznato u biblioteci') }}</p>
            @elseif ($s->isConfigured())
                <p class="mt-2 text-sm text-muted">{{ __('Streaming server trenutno ne šalje naziv pesme:s.', ['s' => $s->current_title ? '. Poslednji primljen: „'.$s->current_title.'“' : '']) }}</p>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('Nema podataka dok stream nije povezan.') }}</p>
            @endif
            @if ($np['next'] ?? null)
                <p class="mt-4 text-xs text-muted">{{ __('Sledeće (:s)', ['s' => $s->next_track_source === 'automation_api' ? 'iz automation softvera' : 'iz plejliste']) }}</p>
                <p class="truncate text-sm text-cream">{{ $np['next']['artist'] ?? '' }} – {{ $np['next']['title'] ?? '' }}</p>
            @else
                <p class="mt-4 text-xs text-muted">{{ __('Sledeća pesma: :s.', ['s' => $s->next_track_source === 'none' ? __('izvor nije podešen') : __('nije poznata')]) }}</p>
            @endif
            @if ($s->activePlaylist)<p class="mt-3 text-xs">{{ __('Aktivna plejlista:') }} <a href="{{ route('admin.playlists.edit', $s->activePlaylist) }}" class="text-accent">{{ $s->activePlaylist->name }}</a></p>@endif
        </section>

        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Muzičke želje') }}</h2>
            <p class="mt-2 text-sm">{{ __('Streaming sistem za želje:') }} <strong class="text-cream">{{ __((string) ($driver->label())) }}</strong></p>
            @if ($pendingRequests !== null)<p class="mt-1 text-sm">{{ __('Na moderaciji:') }} <a href="{{ route('admin.moderation.index', 'requests') }}" class="font-semibold text-accent">{{ $pendingRequests }}</a></p>@endif
            <p class="mt-3 text-xs text-muted">{{ __('Otvoreni red (:count)', ['count' => $queue->count()]) }}</p>
            <ol class="mt-1 space-y-1 text-sm">
                @forelse ($queue as $q)<li class="flex gap-2"><span class="flex-1 truncate">{{ $q->track?->label() ?? '—' }}</span><span class="badge">{{ __((string) (\App\Models\RequestQueueItem::STATUSES[$q->status] ?? $q->status)) }}</span></li>
                @empty<li class="text-muted">{{ __('Red je prazan.') }}</li>@endforelse
            </ol>
            @if (module_enabled('ai') && $u->hasPermission('ai.view'))<a href="{{ route('admin.ai.queue.index') }}" class="mt-3 inline-block text-xs font-semibold text-accent">{{ __('Upravljaj redom →') }}</a>@endif
        </section>
    </div>

    <section class="a-card mt-4 overflow-x-auto">
        <div class="flex items-center p-4"><h2 class="stat-label flex-1">{{ __('Istorija emitovanja') }}</h2>@if ($u->hasPermission('music.manage'))<a href="{{ route('admin.history.index') }}" class="text-xs font-semibold text-accent">{{ __('Sva istorija →') }}</a>@endif</div>
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Pesma') }}</th><th>{{ __('Izvor') }}</th><th class="text-right">{{ __('Slušaoci') }}</th></tr></thead>
            <tbody>
                @forelse ($history as $h)
                    <tr><td class="whitespace-nowrap text-muted">{{ $h->played_at?->format('d.m. H:i') }}</td><td>{{ $h->track?->label() ?? trim(($h->artist_name ? $h->artist_name.' – ' : '').($h->track_title ?? $h->raw_title)) }}</td><td><span class="badge">{{ $h->source }}</span></td><td class="text-right">{{ $h->listeners ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty-state">{{ __('Još nema zabeleženih emitovanja. Istorija se puni iz metapodataka streama ili automation softvera.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin.layout>

<x-admin.layout :title="__('Red muzičkih želja')">
    @php
        $u = auth()->user();
        $h = $driver->health();
        $canMod = $u->hasPermission('ai.moderation');
    @endphp
    <div class="a-card mb-5 p-5 text-sm">
        <div class="flex flex-wrap items-center gap-3">
            <span class="badge {{ ['connected' => 'badge-green', 'waiting' => 'badge-orange', 'error' => 'badge-red'][$h['state']] ?? 'badge-gray' }}">{{ ['not_connected' => __('Not Connected'), 'connected' => __('Povezano'), 'waiting' => __('Čeka automation softver'), 'error' => __('Greška')][$h['state']] ?? $h['state'] }}</span>
            <strong class="text-cream">{{ __((string) ($driver->label())) }}</strong>
            <span class="text-muted">{{ $h['message'] }}</span>
        </div>
        <p class="mt-2 text-xs text-muted">
            {{ __('Poslednja provera: :stream', ['stream' => $stream->request_driver_checked_at?->format('d.m.Y H:i') ?? __('nikad')]) }}
            @if ($stream->request_driver === 'automation_pull') {{ __('· Poslednje preuzimanje od automation softvera:') }} {{ $lastPull ? \Illuminate\Support\Carbon::parse($lastPull)->format('d.m.Y H:i:s') : __('nikad') }}@endif
            {{ __('· Slanje je :withinhours.', ['withinhours' => $withinHours ? 'u dozvoljenom terminu' : 'van dozvoljenog termina (pauzirano)']) }}
        </p>
        <p class="mt-2 text-xs text-muted">{{ __('Pesme u red stavlja moderator ili AI agent (samo iz baze i samo sa odobrenim pravima). Slanje streaming sistemu radi isključivo raspoređivač, preko autentifikovanog API-ja. Način povezivanja se podešava u') }}
            @if ($u->hasPermission('stream.manage'))<a href="{{ route('admin.stream.edit') }}#requests" class="text-accent">{{ __('Stream podešavanjima') }}</a>@else {{ __('Stream podešavanjima') }} @endif.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($canMod)<form method="POST" action="{{ route('admin.ai.queue.health') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri vezu sada') }}</button></form>@endif
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form class="flex flex-wrap gap-2" method="GET">
            <select name="status" class="a-input !w-auto">
                <option value="open" @selected($status === 'open')>{{ __('Otvoreno') }}</option>
                @foreach (\App\Models\RequestQueueItem::STATUSES as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ __((string) ($l)) }}</option>@endforeach
                <option value="all" @selected($status === 'all')>{{ __('Sve') }}</option>
            </select>
            <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
        </form>
        @if ($canMod)
            <form method="POST" action="{{ route('admin.ai.queue.store') }}" class="flex flex-wrap items-end gap-2">@csrf
                <div><label class="a-label" for="q_track">{{ __('ID pesme iz arhive') }}</label><input id="q_track" type="number" name="track_id" required class="a-input !w-32"></div>
                <div><label class="a-label" for="q_req">{{ __('ID želje (opciono)') }}</label><input id="q_req" type="number" name="music_request_id" min="1" class="a-input !w-28" title="{{ __('Povezuje stavku sa željom slušaoca, pa slušalac vidi status „U redu čekanja“ i „Emitovan“') }}"></div>
                <div><label class="a-label" for="q_pr">{{ __('Prioritet') }}</label><input id="q_pr" type="number" name="priority" value="0" min="-10" max="10" class="a-input !w-20"></div>
                <button class="a-btn a-btn-primary a-btn-sm">{{ __('Dodaj u red') }}</button>
            </form>
        @endif
    </div>

    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>#</th><th>{{ __('Pesma') }}</th><th>{{ __('Želja') }}</th><th>{{ __('Prioritet') }}</th><th>{{ __('Status') }}</th><th>{{ __('Pokušaji / greška') }}</th><th>{{ __('Vreme') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td class="text-xs">{{ $i->id }}</td>
                    <td>{{ $i->track?->artist?->name }} – {{ $i->track?->title }}<br><span class="text-xs text-muted">{{ __('ID') }} {{ $i->track_id }}@if($i->track?->external_id) {{ __('· ext') }} {{ $i->track->external_id }}@endif</span></td>
                    <td class="text-xs">@if($i->request){{ $i->request->name }}@if($i->request->dedicated_to)<br>{{ __('za:') }} {{ $i->request->dedicated_to }}@endif @else <span class="text-muted">{{ __('ručno') }}</span>@endif</td>
                    <td class="text-xs">{{ $i->priority }}</td>
                    <td><span class="badge {{ ['played' => 'badge-green', 'confirmed' => 'badge-green', 'sent' => 'badge-blue', 'ready' => 'badge-blue', 'failed' => 'badge-red', 'queued' => 'badge-orange'][$i->status] ?? 'badge-gray' }}">{{ __((string) (\App\Models\RequestQueueItem::STATUSES[$i->status] ?? $i->status)) }}</span>
                        @if ($i->not_before && $i->not_before->isFuture())<br><span class="text-xs text-muted">{{ __('ne pre') }} {{ $i->not_before->format('H:i') }}</span>@endif</td>
                    <td class="max-w-xs text-xs">{{ $i->attempts }}@if($i->last_error)<br><span class="text-red-300">{{ $i->last_error }}</span>@endif</td>
                    <td class="whitespace-nowrap text-xs">{{ $i->created_at->format('d.m. H:i') }}@if($i->sent_at)<br>{{ __('poslato') }} {{ $i->sent_at->format('H:i') }}@endif @if($i->played_at)<br>{{ __('emitovano') }} {{ $i->played_at->format('H:i') }}@endif</td>
                    <td class="whitespace-nowrap">
                        @if ($canMod)
                            <form method="POST" action="{{ route('admin.ai.queue.update', $i) }}" class="flex flex-wrap gap-1">@csrf @method('PUT')
                                @if (in_array($i->status, \App\Models\RequestQueueItem::OPEN, true))
                                    <input type="number" name="priority" value="{{ $i->priority }}" min="-10" max="10" class="a-input !w-16 !py-1 text-xs">
                                    <button name="action" value="priority" class="a-btn a-btn-ghost a-btn-sm">{{ __('Prioritet') }}</button>
                                    <button name="action" value="cancel" class="a-btn a-btn-danger a-btn-sm">{{ __('Otkaži') }}</button>
                                @endif
                                @if (in_array($i->status, ['sent', 'confirmed', 'ready'], true))<button name="action" value="played" class="a-btn a-btn-ghost a-btn-sm">{{ __('Označi emitovano') }}</button>@endif
                                @if (in_array($i->status, ['failed', 'expired', 'cancelled'], true))<button name="action" value="retry" class="a-btn a-btn-ghost a-btn-sm">{{ __('Ponovo') }}</button>@endif
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-6 text-center text-sm text-muted">{{ __('Red je prazan.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-admin.layout>

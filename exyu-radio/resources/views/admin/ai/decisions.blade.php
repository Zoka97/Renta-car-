<x-admin.layout :title="__('AI odluke moderacije')">
    @php $u = auth()->user(); @endphp
    <form class="mb-4 flex flex-wrap items-center gap-2" method="GET">
        <select name="type" class="a-input !w-auto"><option value="">{{ __('Poruke i želje') }}</option><option value="messages" @selected(request('type') === 'messages')>{{ __('Poruke') }}</option><option value="requests" @selected(request('type') === 'requests')>{{ __('Muzičke želje') }}</option></select>
        <select name="decision" class="a-input !w-auto"><option value="">{{ __('Sve odluke') }}</option>@foreach (\App\Models\AiDecision::LABELS as $k => $l)<option value="{{ $k }}" @selected(request('decision') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="open" value="1" @checked(request()->boolean('open'))> {{ __('Samo one koje čekaju čoveka') }}</label>
        <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
    </form>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Stavka') }}</th><th>{{ __('Kategorija') }}</th><th>{{ __('Odluka') }}</th><th>{{ __('Razlog') }}</th><th>{{ __('Izvor') }}</th><th>{{ __('Ručna promena') }}</th></tr></thead>
            <tbody>
            @forelse ($decisions as $d)
                @php $s = $d->subject; $isReq = $s instanceof \App\Models\MusicRequest; @endphp
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $d->created_at->format('d.m. H:i') }}<br><span class="text-muted">{{ $d->mode }}</span></td>
                    <td class="max-w-xs text-xs">
                        @if (! $s)<span class="text-muted">{{ __('(obrisano)') }}</span>
                        @elseif ($isReq)<strong>{{ __('Želja:') }}</strong> {{ $s->artist_name }} – {{ $s->track_title }}<br><span class="text-muted">{{ $s->name }} · {{ $s->status }} · {{ $s->processing_status }}</span>
                        @else<strong>{{ __('Poruka:') }}</strong> {{ \Illuminate\Support\Str::limit($s->message, 120) }}<br><span class="text-muted">{{ $s->name }} · {{ $s->status }}</span>@endif
                    </td>
                    <td class="text-xs">{{ $d->category }}</td>
                    <td><span class="badge {{ in_array($d->decision, ['approve', 'queue'], true) ? 'badge-green' : (in_array($d->decision, ['reject'], true) ? 'badge-red' : 'badge-orange') }}">{{ __((string) ($d->label())) }}</span>
                        @if ($d->confidence !== null)<br><span class="text-xs text-muted">{{ round($d->confidence * 100) }}%</span>@endif
                        @unless ($d->applied)<br><span class="text-xs text-muted">{{ __('nije primenjeno automatski') }}</span>@endunless</td>
                    <td class="max-w-sm text-xs">{{ $d->reason }}</td>
                    <td class="text-xs">{{ $d->source }}</td>
                    <td class="text-xs">
                        @if ($d->overridden_at)
                            <span class="badge badge-blue">{{ $d->override_decision }}</span><br>{{ $d->overrider?->name }} · {{ $d->overridden_at->format('d.m. H:i') }}
                            @if ($d->override_note)<br><span class="text-muted">{{ $d->override_note }}</span>@endif
                        @elseif ($s && ($u->hasPermission($isReq ? 'requests.moderate' : 'messages.moderate') || $u->hasPermission('ai.manage')) && $u->hasPermission('ai.moderation'))
                            <form method="POST" action="{{ route('admin.ai.decisions.override', $d) }}" class="flex flex-wrap gap-1">@csrf
                                <input type="text" name="note" placeholder="{{ __('Napomena') }}" class="a-input !w-28 !py-1 text-xs" maxlength="490">
                                <button name="action" value="approve" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odobri') }}</button>
                                @if ($isReq)<button name="action" value="queue" class="a-btn a-btn-ghost a-btn-sm">{{ __('U red') }}</button>@endif
                                <button name="action" value="reject" class="a-btn a-btn-danger a-btn-sm">{{ __('Odbij') }}</button>
                                @if (! $isReq && $d->previous_status)<button name="action" value="restore" class="a-btn a-btn-ghost a-btn-sm">{{ __('Vrati (:previous_status)', ['previous_status' => $d->previous_status]) }}</button>@endif
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-6 text-center text-sm text-muted">{{ __('Nema AI odluka.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $decisions->links() }}</div>
</x-admin.layout>

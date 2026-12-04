<div wire:poll.10s="checkNew"
     x-data="{ sound: JSON.parse(localStorage.getItem('exyu.modSound') ?? 'true'), notice: null }"
     x-init="$watch('sound', v => localStorage.setItem('exyu.modSound', v))"
     @moderation-new.window="if (sound) window.exyuBeep(); notice = 'Stiglo je novo na čekanju (' + $event.detail.count + ')'; setTimeout(() => notice = null, 8000); if (document.hidden && 'Notification' in window && Notification.permission === 'granted') new Notification('EXYU RADIO', { body: notice })">
    <div x-cloak x-show="notice" x-transition class="fixed right-6 top-20 z-50 rounded-xl border border-accent bg-panel px-4 py-3 text-sm shadow-2xl" x-text="notice"></div>
    @if ($queueNotice)<div class="a-card mb-4 flex items-center justify-between gap-3 px-4 py-3 text-sm" role="status"><span>{{ $queueNotice }}</span><button type="button" wire:click="$set('queueNotice', null)" class="a-btn a-btn-ghost a-btn-sm" aria-label="{{ __('Zatvori') }}">×</button></div>@endif

    <div class="mb-4 flex flex-wrap items-center gap-1">
        @foreach (['pending' => __('Na čekanju'), 'approved' => __('Odobreno'), 'rejected' => __('Odbijeno'), 'archived' => __('Arhiva'), 'all' => __('Sve')] as $k => $l)
            <button type="button" wire:click="$set('status', '{{ $k }}')" class="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}">{{ __((string) ($l)) }} @if ($k !== 'all')<span class="ml-1 text-muted">{{ $counts[$k] ?? 0 }}</span>@endif</button>
        @endforeach
        <label class="ml-auto flex items-center gap-2 text-xs text-muted"><input type="checkbox" x-model="sound"> {{ __('Zvučno obaveštenje') }}</label>
        <button type="button" class="a-btn a-btn-ghost a-btn-sm" x-show="'Notification' in window && Notification.permission === 'default'" @click="Notification.requestPermission()">{{ __('Obaveštenja u pregledaču') }}</button>
    </div>

    <div class="a-card">
        <div class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('Pretraga: ime, grad, tekst:type…', ['type' => $type === 'requests' ? __(', izvođač, pesma') : '']) }}" class="a-input max-w-sm">
            <select wire:model.live="flagged" class="a-input max-w-48"><option value="">{{ __('Sve poruke') }}</option><option value="1">{{ __('Samo označene (filter)') }}</option></select>
            @if ($type === 'requests')<select wire:model.live="stage" class="a-input max-w-52" aria-label="{{ __('Status želje') }}"><option value="">{{ __('Svi statusi želje') }}</option>@foreach (\App\Models\MusicRequest::STAGES as $k => $l)<option value="{{ $k }}">{{ __($l) }} ({{ $stageCounts[$k] ?? 0 }})</option>@endforeach</select>@endif
            @if ($type === 'requests')<select wire:model.live="fulfilled" class="a-input max-w-48"><option value="">{{ __('Ispunjene i neispunjene') }}</option><option value="0">{{ __('Neispunjene') }}</option><option value="1">{{ __('Ispunjene') }}</option></select>@endif
            <span wire:loading class="text-xs text-accent">{{ __('Učitavanje…') }}</span>
        </div>
        @if (count($selected))
            <div class="flex flex-wrap items-center gap-2 border-b border-line bg-accent/10 p-3 text-sm">
                <span>{{ __('Izabrano:') }} {{ count($selected) }}</span>
                <button type="button" wire:click="bulk('approved')" class="a-btn a-btn-primary a-btn-sm">{{ __('Odobri') }}</button>
                <button type="button" wire:click="bulk('rejected')" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbij') }}</button>
                <button type="button" wire:click="bulk('archived')" class="a-btn a-btn-ghost a-btn-sm">{{ __('Arhiviraj') }}</button>
                <button type="button" wire:click="bulk('delete')" wire:confirm="Trajno obrisati izabrane stavke?" class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši') }}</button>
                <button type="button" wire:click="$set('selected', [])" class="text-xs text-muted">{{ __('Poništi izbor') }}</button>
            </div>
        @endif
        <div class="overflow-x-auto"><table class="a-table">
            <thead><tr>
                <th class="w-8"><input type="checkbox" wire:click="selectPage(@js($items->pluck('id')->map(fn ($i) => (string) $i)->all()))" @checked($items->isNotEmpty() && ! array_diff($items->pluck('id')->map(fn ($i) => (string) $i)->all(), $selected))></th>
                <th>{{ __('Pošiljalac') }}</th><th>{{ $type === 'requests' ? __('Želja') : __('Poruka') }}</th><th>{{ __('Status') }}</th><th>{{ __('Vreme') }}</th><th class="text-right">{{ __('Akcije') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($items as $it)
                <tr wire:key="row-{{ $it->id }}" class="{{ $it->is_flagged ? 'bg-red-900/10' : '' }}">
                    <td class="align-top"><input type="checkbox" value="{{ $it->id }}" wire:model.live="selected"></td>
                    <td class="align-top whitespace-nowrap"><span class="font-semibold text-cream">{{ $it->name }}</span><br><span class="text-xs text-muted">{{ collect([$it->city, $it->country])->filter()->join(', ') ?: '—' }} · {{ strtoupper($it->locale ?? '') }}</span></td>
                    <td class="max-w-xl align-top">
                        @if ($type === 'requests')
                            <p class="font-semibold"><span class="font-mono text-xs text-muted">#{{ $it->id }}</span> {{ $it->artist_name }} – {{ $it->track_title }} @if ($it->track_id)<span class="badge badge-blue">{{ __('u arhivi') }}</span>@endif</p>
                        @else
                            <span class="badge badge-gray">{{ __((string) (\App\Models\ListenerMessage::TYPES[$it->type] ?? $it->type)) }}</span>
                        @endif
                        @if ($it->dedicated_to)<p class="text-xs text-teal">{{ __('Posveta:') }} {{ $it->dedicated_to }}</p>@endif
                        @if ($it->message)<p class="mt-1 whitespace-pre-line break-words text-sm">{{ $it->message }}</p>@endif
                        @if ($it->is_flagged)<p class="mt-1 text-xs text-red-300">⚑ {{ $it->flag_reason ?: __('Označeno filterom') }}</p>@endif
                    </td>
                    <td class="align-top">
                        @if ($type === 'requests')
                            <x-admin.request-stage :request="$it" />
                            @if ($d = $it->stageDetail())<p class="mt-1 text-[11px] text-muted">{{ $d }}</p>@endif
                        @else
                            <span class="badge {{ ['pending' => 'badge-orange', 'approved' => 'badge-green', 'rejected' => 'badge-red', 'archived' => 'badge-gray'][$it->status] ?? 'badge-gray' }}">{{ __($statuses[$it->status] ?? $it->status) }}</span>
                        @endif
                        @if ($it->moderator)<p class="mt-1 text-[11px] text-muted">{{ $it->moderator->name }}</p>@endif
                    </td>
                    <td class="align-top whitespace-nowrap text-xs text-muted" title="{{ $it->created_at }}">{{ $it->created_at->diffForHumans() }}<br>{{ $it->created_at->format('d.m. H:i') }}</td>
                    <td class="align-top text-right">
                        <div class="flex flex-wrap justify-end gap-1">
                            @if ($it->status !== 'approved')<button type="button" wire:click="setStatus({{ $it->id }}, 'approved')" class="a-btn a-btn-primary a-btn-sm">{{ __('Odobri') }}</button>@endif
                            @if ($it->status !== 'rejected')<button type="button" wire:click="setStatus({{ $it->id }}, 'rejected')" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbij') }}</button>@endif
                            @if ($it->status === 'approved')<button type="button" wire:click="setStatus({{ $it->id }}, 'archived')" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Uklanja sa sajta') }}">{{ __('Skini sa sajta') }}</button>@endif
                            @if ($type === 'requests' && $it->status === 'approved' && $it->stage() === 'approved')<button type="button" wire:click="queue({{ $it->id }})" class="a-btn a-btn-primary a-btn-sm" title="{{ __('Dodaje pesmu u red za emitovanje, povezano sa željom slušaoca') }}">{{ __('U red') }}</button>@endif
                            @if ($type === 'requests')<button type="button" wire:click="toggleFulfilled({{ $it->id }})" class="a-btn a-btn-ghost a-btn-sm">{{ $it->is_fulfilled ? __('Poništi „ispunjeno“') : __('Ispunjena') }}</button>@endif
                            <button type="button" wire:click="delete({{ $it->id }})" wire:confirm="Trajno obrisati?" class="a-btn a-btn-danger a-btn-sm">✕</button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-muted">{{ __('Nema stavki u ovom prikazu.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $items->links('admin.partials.pagination') }}</div>
    </div>
    <p class="mt-3 text-xs text-muted">{{ __('Lista se automatski osvežava svakih 10 sekundi. Svaka akcija se beleži u') }} <a class="text-accent" href="{{ route('admin.moderation.log') }}">{{ __('evidenciji moderacije') }}</a>.</p>
</div>

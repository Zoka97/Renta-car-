<x-admin.layout :title="__('Red za moderaciju')" :subtitle="__('Sve što čeka odluku moderatora, najpre označeno, pa najstarije. Odobravanje i odbijanje jednim dodirom – i na telefonu.')">
    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        @if ($counts['messages'] !== null)<a href="{{ route('admin.moderation.index', 'messages') }}" class="a-btn a-btn-ghost">{{ __('Poruke na čekanju') }} <span class="badge badge-orange">{{ $counts['messages'] }}</span></a>@endif
        @if ($counts['requests'] !== null)<a href="{{ route('admin.moderation.index', 'requests') }}" class="a-btn a-btn-ghost">{{ __('Želje na čekanju') }} <span class="badge badge-orange">{{ $counts['requests'] }}</span></a>@endif
        @if ($escalations)<a href="{{ route('admin.ai.decisions.index', ['decision' => 'escalate', 'open' => 1]) }}" class="a-btn a-btn-ghost">{{ __('AI eskalacije') }} <span class="badge badge-red">{{ $escalations }}</span></a>@endif
    </div>
    <div class="space-y-2">
        @forelse ($items as $row)
            @php $m = $row['model']; $isReq = $row['type'] === 'requests'; @endphp
            <article class="a-card p-4">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="badge {{ $isReq ? 'badge-teal' : 'badge-gold' }}">{{ $isReq ? __('Muzička želja') : (\App\Models\ListenerMessage::TYPES[$m->type] ?? __('Poruka')) }}</span>
                    @if ($m->is_flagged)<span class="badge badge-red">⚠ {{ $m->flag_reason ?: __('Označeno') }}</span>@endif
                    <span>{{ $m->name }}{{ $m->city ?? null ? ' · '.$m->city : '' }}</span>
                    <span class="ml-auto">{{ $m->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-2 break-words text-cream">{{ $isReq ? $m->artist_name.' – '.$m->track_title : $m->message }}</p>
                @if ($isReq && $m->message)<p class="mt-1 break-words text-sm text-muted">„{{ $m->message }}“</p>@endif
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (['approved' => [__('Odobri'), 'a-btn-primary'], 'rejected' => [__('Odbij'), 'a-btn-danger'], 'archived' => [__('Arhiviraj'), 'a-btn-ghost']] as $st => [$l, $cls])
                        <form method="POST" action="{{ route('admin.moderation.quick', [$row['type'], $m->id]) }}" @if ($st === 'rejected') data-confirm="{{ __('Odbiti ovu :isreq?', ['isreq' => $isReq ? __('želju') : 'poruku']) }}" @endif>@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="a-btn {{ $cls }} a-btn-sm min-w-24">{{ __((string) ($l)) }}</button></form>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="a-card empty-state"><span class="text-2xl" aria-hidden="true">✓</span>{{ __('Ništa ne čeka moderaciju.') }}</div>
        @endforelse
    </div>
</x-admin.layout>

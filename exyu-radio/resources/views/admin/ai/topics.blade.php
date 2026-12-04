<x-admin.layout :title="__('Registar tema (AI istoričar)')">
    @php $u = auth()->user(); $blocked = app(\App\Services\Ai\AgentRunner::class)->blockReason(\App\Models\AiAgent::for('historian')); @endphp
    <p class="mb-4 max-w-3xl text-sm text-muted">{{ __('Svaka tema koju agent predloži ili obradi ostaje ovde zauvek, pa se ista ili vrlo slična tema ne može ponoviti. Odbačene teme takođe ostaju u registru.') }}</p>
    @if ($blocked)<div class="a-card mb-4 p-3 text-sm"><span class="badge badge-orange">{{ __('Not Connected') }}</span> {{ __('Istoričar trenutno ne može da piše:') }} {{ $blocked }}</div>@endif

    @if ($u->hasPermission('ai.review'))
        <form method="POST" action="{{ route('admin.ai.topics.store') }}" class="a-card mb-5 grid gap-3 p-4 sm:grid-cols-4">@csrf
            <div class="sm:col-span-2"><label class="a-label" for="t_title">{{ __('Nova tema (ručno)') }}</label><input id="t_title" name="title" value="{{ old('title') }}" required maxlength="255" class="a-input" placeholder="{{ __('npr. Kako je nastao album „Paket aranžman“') }}"></div>
            <div><label class="a-label" for="t_cat">{{ __('Kategorija') }}</label><select id="t_cat" name="category" class="a-input"><option value="">—</option>@foreach ($categories as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select></div>
            <div><label class="a-label" for="t_angle">{{ __('Ugao / napomena') }}</label><input id="t_angle" name="angle" maxlength="1000" class="a-input"></div>
            <div class="sm:col-span-4"><button class="a-btn a-btn-primary a-btn-sm">{{ __('Dodaj temu') }}</button></div>
        </form>
    @endif

    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga') }}" class="a-input !w-56">
        <select name="status" class="a-input !w-auto"><option value="">{{ __('Svi statusi') }}</option>@foreach (\App\Models\AiTopic::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
        <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
    </form>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>{{ __('Tema') }}</th><th>{{ __('Kategorija') }}</th><th>{{ __('Status') }}</th><th>{{ __('Poreklo') }}</th><th>{{ __('Nacrti') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($topics as $t)
                <tr>
                    <td>{{ $t->title }}@if($t->angle)<br><span class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($t->angle, 160) }}</span>@endif</td>
                    <td class="text-xs">{{ $categories[$t->category] ?? $t->category }}</td>
                    <td><span class="badge {{ ['used' => 'badge-green', 'drafted' => 'badge-blue', 'in_progress' => 'badge-orange', 'rejected' => 'badge-gray'][$t->status] ?? 'badge-gray' }}">{{ __((string) (\App\Models\AiTopic::STATUSES[$t->status] ?? $t->status)) }}</span></td>
                    <td class="text-xs">{{ $t->origin === 'manual' ? __('ručno') : 'AI' }}</td>
                    <td class="text-xs">@if($t->drafts_count)<a class="text-accent" href="{{ route('admin.ai.drafts.index', ['status' => 'all']) }}">{{ $t->drafts_count }}</a>@else 0 @endif</td>
                    <td class="whitespace-nowrap">
                        @if ($t->status === 'suggested')
                            @if ($u->hasPermission('ai.manage'))
                                <form method="POST" action="{{ route('admin.ai.historian.run') }}" class="inline">@csrf<input type="hidden" name="task" value="article"><input type="hidden" name="topic_id" value="{{ $t->id }}">
                                    <button class="a-btn a-btn-primary a-btn-sm" @disabled($blocked)>{{ __('Napiši članak') }}</button></form>
                            @endif
                            @if ($u->hasPermission('ai.review'))
                                <form method="POST" action="{{ route('admin.ai.topics.reject', $t) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbaci') }}</button></form>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center text-sm text-muted">{{ __('Registar tema je prazan.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $topics->links() }}</div>
</x-admin.layout>

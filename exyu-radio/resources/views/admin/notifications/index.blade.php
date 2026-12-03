<x-admin.layout :title="__('Centar obaveštenja')">
    <div class="mb-4 flex flex-wrap items-end gap-2">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div><label class="a-label" for="show">{{ __('Prikaz') }}</label><select id="show" name="show" class="a-input"><option value="">{{ __('Sva') }}</option><option value="unread" @selected(request('show') === 'unread')>{{ __('Nepročitana') }}</option></select></div>
            <div><label class="a-label" for="priority">{{ __('Prioritet') }}</label><select id="priority" name="priority" class="a-input"><option value="">{{ __('Svi') }}</option>@foreach (\App\Services\NotificationCenter::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(request('priority') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select></div>
            <div><label class="a-label" for="event">{{ __('Vrsta') }}</label><select id="event" name="event" class="a-input"><option value="">{{ __('Sve') }}</option>@foreach (\App\Services\NotificationCenter::EVENTS as $k => $e)<option value="{{ $k }}" @selected(request('event') === $k)>{{ __((string) ($e['label'])) }}</option>@endforeach</select></div>
            <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
        </form>
        <div class="ml-auto flex gap-2">
            <form method="POST" action="{{ route('admin.notifications.test') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Pošalji probno obaveštenje') }}</button></form>
            <form method="POST" action="{{ route('admin.notifications.read') }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Označi sve kao pročitano') }}</button></form>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.notifications.bulk') }}" x-data="bulkSelect" class="a-card">
        @csrf
        <div class="flex flex-wrap items-center gap-2 border-b border-line p-3 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" @change="all($event)" class="accent-[var(--a-accent)]"> {{ __('Sve na strani') }}</label>
            <span class="text-muted" x-text="count ? 'Izabrano: ' + count : ''"></span>
            <div class="ml-auto flex gap-2" x-show="count" x-cloak>
                <button name="action" value="read" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pročitano') }}</button>
                <button name="action" value="unread" class="a-btn a-btn-ghost a-btn-sm">{{ __('Nepročitano') }}</button>
                <button name="action" value="delete" class="a-btn a-btn-danger a-btn-sm" data-confirm="{{ __('Obrisati izabrana obaveštenja?') }}">{{ __('Obriši') }}</button>
            </div>
        </div>
        @forelse ($items as $n)
            <div class="flex items-start gap-2 border-b border-line px-3 py-1 last:border-0">
                <input type="checkbox" name="ids[]" value="{{ $n->id }}" data-bulk-id x-model="ids" class="mt-3 accent-[var(--a-accent)]" aria-label="{{ __('Izaberi obaveštenje') }}">
                <div class="min-w-0 flex-1">@include('admin.notifications._item', ['n' => $n, 'compact' => false])</div>
            </div>
        @empty
            <p class="empty-state">{{ __('Nema obaveštenja:value.', ['value' => request()->query() ? __(' za izabrane filtere') : '']) }}</p>
        @endforelse
    </form>
    <div class="mt-3">{{ $items->links() }}</div>
</x-admin.layout>

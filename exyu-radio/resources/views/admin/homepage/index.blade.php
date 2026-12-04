<x-admin.layout :title="__('Početna stranica – sekcije')">
    <x-slot:actions><a href="{{ lroute('home', [], 'sr') }}" target="_blank" class="a-btn a-btn-ghost">{{ __('Otvori početnu ↗') }}</a></x-slot:actions>
    <p class="mb-4 text-sm text-muted">{{ __('Prevucite sekcije (⠿) da promenite redosled – čuva se odmah. Isključene sekcije se ne prikazuju posetiocima.') }}</p>
    <div class="a-card" x-data="sortableList(@js(route('admin.homepage.reorder')))">
        <ul data-sortable class="divide-y divide-line">
            @foreach ($sections as $s)
                <li data-id="{{ $s->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 {{ $s->is_active ? '' : 'opacity-60' }}">
                    <span class="drag-handle cursor-grab select-none text-lg text-muted" title="{{ __('Prevuci') }}">⠿</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-cream">{{ $s->t('title') ?: __($types[$s->type] ?? $s->type) }}</p>
                        <p class="text-xs text-muted">{{ __($types[$s->type] ?? $s->type) }}</p>
                    </div>
                    <span class="badge {{ $s->is_active ? 'badge-green' : 'badge-gray' }}">{{ $s->is_active ? __('Uključena') : __('Isključena') }}</span>
                    <form method="POST" action="{{ route('admin.homepage.toggle', $s) }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ $s->is_active ? __('Isključi') : __('Uključi') }}</button></form>
                    <a href="{{ route('admin.homepage.edit', $s) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi') }}</a>
                    <form method="POST" action="{{ route('admin.homepage.destroy', $s) }}" onsubmit="return window.confirm(@js(__('Ukloniti sekciju?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('Ukloni') }}</button></form>
                </li>
            @endforeach
        </ul>
        @if ($sections->isEmpty())<p class="p-8 text-center text-muted">{{ __('Nema sekcija – dodajte prvu.') }}</p>@endif
    </div>
    <form method="POST" action="{{ route('admin.homepage.store') }}" class="a-card mt-5 flex flex-wrap items-end gap-3 p-5">
        @csrf
        <div class="flex-1"><label class="a-label">{{ __('Dodaj novu sekciju') }}</label><select name="type" class="a-input">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select></div>
        <button class="a-btn a-btn-primary">{{ __('Dodaj') }}</button>
    </form>
</x-admin.layout>

<x-admin.layout :title="__('Početna stranica – sekcije')">
    <x-slot:actions><a href="{{ lroute('home', [], 'sr') }}" target="_blank" class="a-btn a-btn-ghost">{{ __('Otvori početnu ↗') }}</a></x-slot:actions>
    <p class="mb-4 text-sm text-muted">{{ __('Prevucite sekcije (⠿) da promenite redosled – čuva se odmah. Isključene sekcije se ne prikazuju posetiocima.') }}</p>
    {{-- 2.8.0: review before publishing --}}
    <div class="a-card mb-5 flex flex-wrap items-center gap-3 p-4" data-review-mode>
        <form method="POST" action="{{ route('admin.homepage.review_mode') }}" class="flex flex-1 items-center gap-3">
            @csrf
            <input type="hidden" name="review_first" value="{{ $reviewFirst ? 0 : 1 }}">
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-cream">{{ __('Pregled pre objave') }} <span class="badge {{ $reviewFirst ? 'badge-green' : 'badge-gray' }}">{{ $reviewFirst ? __('Uključen') : __('Isključen') }}</span></p>
                <p class="text-xs text-muted">{{ __('Kada je uključen, redosled, uključivanje i podešavanja sekcija čuvaju se kao nacrt. Posetioci ih vide tek kada kliknete „Objavi“.') }}</p>
            </div>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ $reviewFirst ? __('Isključi (objavi sve)') : __('Uključi') }}</button>
        </form>
        @if ($drafts)
            <div class="flex w-full flex-wrap items-center gap-2 border-t border-line pt-3" data-draft-actions>
                <p class="flex-1 text-sm text-amber-300">{{ trans_choice('{1} :count sekcija ima neobjavljene izmene.|[2,*] :count sekcija ima neobjavljene izmene.', $drafts, ['count' => $drafts]) }}</p>
                <form method="POST" action="{{ route('admin.homepage.preview') }}" target="_blank">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled ↗') }}</button></form>
                <form method="POST" action="{{ route('admin.homepage.publish') }}">@csrf<button class="a-btn a-btn-primary a-btn-sm">{{ __('Objavi') }}</button></form>
                <form method="POST" action="{{ route('admin.homepage.discard') }}" onsubmit="return window.confirm(@js(__('Odbaciti sve neobjavljene izmene?')))">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('Odbaci') }}</button></form>
            </div>
        @endif
    </div>
    <div class="a-card" x-data="sortableList(@js(route('admin.homepage.reorder')))">
        <ul data-sortable class="divide-y divide-line">
            @foreach ($sections as $s)
                <li data-id="{{ $s->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 {{ $s->is_active ? '' : 'opacity-60' }}">
                    <span class="drag-handle cursor-grab select-none text-lg text-muted" title="{{ __('Prevuci') }}">⠿</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-cream">{{ $s->t('title') ?: __($types[$s->type] ?? $s->type) }}</p>
                        <p class="text-xs text-muted">{{ __($types[$s->type] ?? $s->type) }}@if ($s->draft) · <span class="text-amber-300">{{ __('nacrt') }}</span>@endif</p>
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
    <form method="POST" action="{{ route('admin.homepage.options') }}" class="a-card mt-5 grid gap-3 p-5" data-home-options>
        @csrf
        <p class="font-semibold text-cream">{{ __('Ponašanje početne strane') }}</p>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="animations" value="1" @checked(setting('home.animations', true)) class="mt-1"><span>{{ __('Animacije pri skrolovanju') }} <span class="block text-xs text-muted">{{ __('Sekcije se blago pojavljuju dok posetilac skroluje. Isključuju se same ako je na uređaju uključeno „manje pokreta“.') }}</span></span></label>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="quick_actions" value="1" @checked(setting('home.quick_actions', true)) class="mt-1"><span>{{ __('Brze akcije na telefonu') }} <span class="block text-xs text-muted">{{ __('Dugmad „Želja“ i „Pozdrav“ iznad plejera na telefonu.') }}</span></span></label>
        <div><button class="a-btn a-btn-primary a-btn-sm">{{ __('Sačuvaj') }}</button></div>
    </form>
    <form method="POST" action="{{ route('admin.homepage.store') }}" class="a-card mt-5 flex flex-wrap items-end gap-3 p-5">
        @csrf
        <div class="flex-1"><label class="a-label">{{ __('Dodaj novu sekciju') }}</label><select name="type" class="a-input">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select></div>
        <button class="a-btn a-btn-primary">{{ __('Dodaj') }}</button>
    </form>
</x-admin.layout>

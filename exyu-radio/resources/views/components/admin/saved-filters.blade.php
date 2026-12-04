@props(['page'])
@php
    $filters = \App\Models\SavedFilter::where('user_id', auth()->id())->where('page', $page)->orderBy('name')->get();
    $current = collect(request()->query())->except('page')->filter(fn ($v) => $v !== null && $v !== '')->all();
@endphp
<div class="mb-4 flex flex-wrap items-center gap-2 text-xs" x-data="{ saving: false }">
    @if ($filters->isNotEmpty())<span class="text-muted">{{ __('Sačuvani filteri:') }}</span>@endif
    @foreach ($filters as $f)
        @php $active = $current && $current == array_filter($f->query, fn ($v) => $v !== null && $v !== ''); @endphp
        <span class="inline-flex items-center overflow-hidden rounded-full border {{ $active ? 'border-accent text-accent' : 'border-line' }}">
            <a href="{{ request()->url().'?'.http_build_query($f->query) }}" class="px-3 py-1 hover:text-accent">{{ $f->name }}</a>
            <form method="POST" action="{{ route('admin.filters.destroy', $f) }}" data-confirm="{{ __('Obrisati sačuvani filter „:name“?', ['name' => $f->name]) }}">@csrf @method('DELETE')<button class="px-2 py-1 text-muted hover:text-danger" aria-label="{{ __('Obriši filter :name', ['name' => $f->name]) }}">×</button></form>
        </span>
    @endforeach
    @if ($current)
        <button type="button" class="a-btn a-btn-ghost a-btn-sm" x-show="!saving" @click="saving = true; $nextTick(() => $refs.name.focus())">{{ __('☆ Sačuvaj ovaj filter') }}</button>
        <form x-cloak x-show="saving" method="POST" action="{{ route('admin.filters.store') }}" class="flex items-center gap-1">@csrf
            <input type="hidden" name="page" value="{{ $page }}"><input type="hidden" name="query" value="{{ http_build_query($current) }}">
            <input x-ref="name" name="name" required maxlength="80" class="a-input !w-44 !py-1 text-xs" placeholder="{{ __('Naziv filtera') }}">
            <button class="a-btn a-btn-primary a-btn-sm">{{ __('Sačuvaj') }}</button>
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="saving = false">{{ __('Otkaži') }}</button>
        </form>
    @endif
</div>

@php $qa = \App\Admin\QuickActions::for(auth()->user()); @endphp
@if ($qa)
<div class="relative" x-data="{ open: false }">
    <button type="button" @click="open = !open" class="a-icon-btn" aria-label="{{ __('Quick Actions') }}" title="{{ __('Quick Actions') }}">
        <svg class="h-4 w-4 text-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2 3 14h9l-1 8 10-12h-9z"/></svg>
    </button>
    <div x-cloak x-show="open" @click.outside="open=false" class="a-card fixed inset-x-3 top-16 max-h-[70vh] overflow-y-auto p-2 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80">
        <p class="px-2 py-1 text-xs font-semibold text-muted">{{ __('Quick Actions') }}</p>
        @foreach ($qa as $a)
            @include('admin.partials.quick-action', ['a' => $a, 'class' => 'flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left text-sm hover:bg-panel-2'])
        @endforeach
    </div>
</div>
@endif

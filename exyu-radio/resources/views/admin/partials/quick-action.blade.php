@php $icon = '<svg class="h-4 w-4 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.e($a['icon']).'"/></svg>'; @endphp
@if ($a['method'] === 'POST')
    <form method="POST" action="{{ $a['url'] }}" @if (! empty($a['confirm'])) data-confirm="{{ $a['confirm'] }}" @endif>@csrf
        @foreach ($a['fields'] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <button class="{{ $class }}">{!! $icon !!}<span class="flex-1"><span class="block text-cream">{{ __((string) ($a['label'])) }}</span><span class="block text-[11px] text-muted">{{ __((string) ($a['hint'])) }}</span></span></button>
    </form>
@else
    <a href="{{ $a['url'] }}" class="{{ $class }}">{!! $icon !!}<span class="flex-1"><span class="block text-cream">{{ __((string) ($a['label'])) }}</span><span class="block text-[11px] text-muted">{{ __((string) ($a['hint'])) }}</span></span></a>
@endif

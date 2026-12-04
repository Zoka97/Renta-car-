@php
    $d = $n->data; $p = $d['priority'] ?? (($d['flagged'] ?? false) ? 'high' : 'normal');
    $tone = ['critical' => 'danger', 'high' => 'accent', 'normal' => 'teal', 'low' => 'muted'][$p] ?? 'teal';
@endphp
<a href="{{ route('admin.notifications.open', $n->id) }}" class="flex gap-3 rounded-lg px-2 py-2 hover:bg-panel-2 {{ $n->read_at ? 'opacity-70' : '' }}">
    <span class="mt-1.5 dot shrink-0" style="color: var(--a-{{ $tone }})" aria-hidden="true"></span>
    <span class="min-w-0 flex-1">
        <span class="block text-xs font-semibold {{ $p === 'critical' || ($d['flagged'] ?? false) ? 'text-danger' : 'text-cream' }}">{{ isset($d['title']) ? stored_text($d['title']) : __('Obaveštenje') }}</span>
        <span class="block {{ ($compact ?? false) ? 'truncate' : '' }} text-xs text-muted">{{ stored_text($d['text'] ?? '') }}</span>
        <span class="block text-[10px] text-muted">{{ $n->created_at->diffForHumans() }} @if (! ($compact ?? false)) · {{ __(\App\Services\NotificationCenter::EVENTS[$d['event'] ?? '']['label'] ?? 'Sistem') }} {{ __('· prioritet: :p', ['p' => __(\App\Services\NotificationCenter::PRIORITIES[$p] ?? $p)]) }} @endif</span>
    </span>
</a>

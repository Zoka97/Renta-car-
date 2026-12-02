@php $st = $item->effectiveStatus(); @endphp
<span class="badge {{ ['published' => 'badge-green', 'scheduled' => 'badge-blue', 'draft' => 'badge-gray', 'archived' => 'badge-orange'][$st] ?? 'badge-gray' }}">{{ config('exyu.content_statuses.'.$st, $st) }}</span>
@if ($st === 'scheduled' && $item->published_at)<span class="block text-[11px] text-muted">{{ $item->published_at->format('d.m.Y H:i') }}</span>@endif

@props(['model'])
<span class="inline-flex gap-1">
@foreach (locales() as $loc)
    @php $st = $model->translationStatus($loc); $cls = ['missing' => 'badge-red', 'in_progress' => 'badge-orange', 'translated' => 'badge-blue', 'published' => 'badge-green'][$st] ?? 'badge-gray'; @endphp
    <span class="badge {{ $cls }} !px-1.5 uppercase" title="{{ config('exyu.translation_statuses.'.$st) }}">{{ $loc }}</span>
@endforeach
</span>

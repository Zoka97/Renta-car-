@php $g = !empty($data['gallery_id']) ? \App\Models\Gallery::with('media')->where('is_published', true)->find($data['gallery_id']) : null; @endphp
@if ($g && $g->media->isNotEmpty())
<div class="{{ $wide ? 'container-x' : '' }} my-8">@include('site.partials.gallery-grid', ['items' => $g->media])</div>
@endif

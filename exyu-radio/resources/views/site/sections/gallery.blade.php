@php $gallery = \App\Models\Gallery::with('media')->where('is_published', true)->find($section->setting('gallery_id')); @endphp
@if ($gallery && $gallery->media->isNotEmpty())
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle')" :title="$section->t('title') ?: $gallery->t('title')" :link="lroute('gallery', ['slug' => $gallery->slug])" />
    @include('site.partials.gallery-grid', ['items' => $gallery->media->take(8)])
</section>
@endif

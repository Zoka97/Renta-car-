@php $m = !empty($data['media_id']) ? \App\Models\Media::find($data['media_id']) : null; @endphp
@if ($m)
<figure class="{{ $wide ? 'container-x' : '' }} my-8">
    @if (!empty($data['link']))<a href="{{ $data['link'] }}">@endif
    <img src="{{ $m->url(isset($m->variants['large']) ? 'large' : null) }}" @if($m->srcset()) srcset="{{ $m->srcset() }}" sizes="(max-width: 1024px) 100vw, 1024px" @endif alt="{{ ($data['alt'] ?? '') ?: $m->altText() }}" loading="lazy" width="{{ $m->width }}" height="{{ $m->height }}" class="w-full rounded-2xl border border-line">
    @if (!empty($data['link']))</a>@endif
    @if (!empty($data['caption']))<figcaption class="mt-2 text-center text-xs text-muted">{{ $data['caption'] }}</figcaption>@endif
</figure>
@endif

@php $src = \App\Services\Embed::toEmbedUrl($data['url'] ?? ''); $audio = $src && (str_contains($src, 'spotify') || str_contains($src, 'soundcloud') || str_contains($src, 'mixcloud')); @endphp
@if ($src)
<div class="{{ $wide ? 'container-x max-w-4xl' : '' }} my-8">
    <iframe src="{{ $src }}" title="{{ $data['title'] ?? 'Embed' }}" loading="lazy" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen class="w-full rounded-2xl border border-line {{ $audio ? 'h-[180px]' : 'aspect-video' }}"></iframe>
</div>
@endif

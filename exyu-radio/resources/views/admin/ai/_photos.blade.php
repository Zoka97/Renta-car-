@php
    $chosen = collect((array) ($seo['photos'] ?? []));
    $photoMedia = \App\Models\Media::whereIn('id', $chosen->pluck('media_id'))->get()->keyBy('id');
@endphp
<div class="a-card space-y-3 p-5 text-sm" data-ai-photos="{{ $chosen->count() }}">
    <h2 class="font-display text-2xl text-cream">{{ __('Fotografije') }}</h2>
    @forelse ($chosen as $p)
        @php $m = $photoMedia[$p['media_id']] ?? null; @endphp
        <div class="flex gap-3">
            @if ($m)<img src="{{ $m->url(isset($m->variants['thumb']) ? 'thumb' : null) }}" alt="{{ $m->altText() }}" class="h-16 w-24 shrink-0 rounded object-cover">@endif
            <div class="min-w-0">
                <p><span class="badge {{ ($p['role'] ?? '') === 'cover' ? 'badge-green' : 'badge-gray' }}">{{ ($p['role'] ?? '') === 'cover' ? __('Naslovna') : __('U tekstu') }}</span> {{ $p['subject'] ?? '' }}</p>
                @if ($m)<p class="break-words text-xs text-muted">{{ $m->credit }} @if ($m->source_url)· <a href="{{ $m->source_url }}" target="_blank" rel="noopener" class="text-accent">{{ __('izvor') }} ↗</a>@endif</p>
                @else<p class="text-xs text-muted">{{ __('Fotografija je obrisana iz Media Library.') }}</p>@endif
            </div>
        </div>
    @empty
        <p class="text-muted">{{ __('Nijedna fotografija sa dozvolom nije pouzdano odgovarala temi – članak koristi grafiku kategorije. Fotografiju možete dodati ručno iz Media Library.') }}</p>
    @endforelse
    @if (! empty($seo['photos_error']))<p class="text-xs text-orange-300">{{ __('Greška pri traženju fotografija:') }} {{ $seo['photos_error'] }}</p>@endif
    @if (! empty($seo['photo_plan']))
        <details class="text-xs text-muted"><summary class="cursor-pointer">{{ __('Plan fotografija (AI)') }}</summary>
            <ul class="mt-2 list-disc pl-5">@foreach ($seo['photo_plan'] as $pl)<li>{{ $pl['subject'] ?? '' }} <span class="opacity-70">({{ implode(', ', (array) ($pl['queries'] ?? [])) }})</span></li>@endforeach</ul>
        </details>
    @endif
    <p class="a-help">{{ __('Izvori: samo fotografije sa dozvolom korišćenja (Media Library, Wikimedia Commons, Openverse). Autor i licenca se prikazuju ispod fotografije na sajtu.') }}</p>
</div>

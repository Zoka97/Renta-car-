<section class="container-x py-10">
    <div class="card flex flex-col items-start justify-between gap-6 bg-gradient-to-r from-accent/15 to-teal/10 p-8 md:flex-row md:items-center">
        <div>
            <h2 class="section-title">{{ $section->t('title') }}</h2>
            @if ($section->t('subtitle'))<p class="mt-2 text-sm text-silver">{{ $section->t('subtitle') }}</p>@endif
        </div>
        @php $btn = $section->t('content') ?: []; @endphp
        @if (! empty($btn['url']) && ! empty($btn['label']))<a href="{{ $btn['url'] }}" class="btn btn-accent">{{ $btn['label'] }}</a>@endif
    </div>
</section>

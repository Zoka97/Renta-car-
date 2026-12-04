<section class="container-x py-14">
    @if ($section->t('title'))<x-section-header :kicker="$section->t('subtitle')" :title="$section->t('title')" />@endif
    <div class="prose-exyu max-w-3xl">{!! app(\App\Services\HtmlSanitizer::class)->clean($section->t('content')['html'] ?? '') !!}</div>
</section>

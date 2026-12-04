<div class="{{ $wide ? 'container-x' : '' }} my-6 grid gap-8 md:grid-cols-2">
    <div class="prose-exyu">{!! app(\App\Services\HtmlSanitizer::class)->clean($data['left'] ?? '') !!}</div>
    <div class="prose-exyu">{!! app(\App\Services\HtmlSanitizer::class)->clean($data['right'] ?? '') !!}</div>
</div>

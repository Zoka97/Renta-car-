<div class="{{ $wide ? 'container-x max-w-4xl' : '' }} prose-exyu my-4">{!! app(\App\Services\HtmlSanitizer::class)->clean($data['html'] ?? '') !!}</div>

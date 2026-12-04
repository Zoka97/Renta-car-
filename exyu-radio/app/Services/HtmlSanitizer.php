<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Cleans rich-text HTML coming from the CMS editor (XSS protection). */
class HtmlSanitizer
{
    private ?SymfonySanitizer $sanitizer = null;

    private function sanitizer(): SymfonySanitizer
    {
        if ($this->sanitizer) {
            return $this->sanitizer;
        }
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('iframe', ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'title', 'loading'])
            ->allowElement('figure', ['class'])
            ->allowElement('figcaption')
            ->allowAttribute('class', ['p', 'span', 'div', 'img', 'a', 'figure', 'blockquote', 'pre', 'code', 'ol', 'ul', 'li', 'h2', 'h3', 'h4', 'iframe'])
            ->allowAttribute('loading', ['img', 'iframe'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener')
            ->withMaxInputLength(500000);

        return $this->sanitizer = new SymfonySanitizer($config);
    }

    public function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }
        $clean = $this->sanitizer()->sanitize($html);

        // Only allow iframes from trusted embed providers.
        return preg_replace_callback('~<iframe\b[^>]*\bsrc="([^"]*)"[^>]*>.*?</iframe>~is', function ($m) {
            return Embed::isAllowedUrl(html_entity_decode($m[1])) ? $m[0] : '';
        }, $clean);
    }
}

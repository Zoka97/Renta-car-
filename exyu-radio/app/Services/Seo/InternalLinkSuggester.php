<?php

namespace App\Services\Seo;

use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Model;

/**
 * Suggests internal links: artists, albums and articles that the text mentions by name but does not link yet.
 * Suggestions only – the editor adds the link in the text.
 */
class InternalLinkSuggester
{
    /** @return array<int,array{type:string,label:string,url:string,context:string}> */
    public function suggest(Model $m, string $loc, int $limit = 12): array
    {
        $html = ContentSource::html($m, $loc);
        $text = ContentSource::text($html);
        $folded = ' '.preg_replace('/[^a-z0-9]+/', ' ', SeoAnalyzer::fold($text)).' ';
        $linked = collect(ContentSource::links($html))->map(fn ($l) => rtrim((string) parse_url($l['href'], PHP_URL_PATH), '/'))->filter()->all();
        $out = [];
        $try = function (string $type, string $label, string $url) use (&$out, $folded, $linked, $text) {
            $needle = trim(preg_replace('/[^a-z0-9]+/', ' ', SeoAnalyzer::fold($label)));
            if (mb_strlen($needle) < 4 || ! str_contains($folded, ' '.$needle.' ')) {
                return;
            }
            $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
            if (in_array($path, $linked, true) || isset($out[$path])) {
                return;
            }
            $pos = mb_stripos($text, $label);
            $ctx = $pos === false ? '' : '…'.trim(mb_substr($text, max(0, $pos - 50), mb_strlen($label) + 100)).'…';
            $out[$path] = ['type' => $type, 'label' => $label, 'url' => $url, 'context' => preg_replace('/\s+/', ' ', $ctx)];
        };

        if (module_enabled('music_archive')) {
            foreach (Artist::query()->get(['id', 'name', 'slug']) as $a) {
                $try('Izvođač', $a->name, $a->url($loc));
            }
            foreach (Album::query()->get(['id', 'artist_id', 'title', 'slug']) as $al) {
                if (mb_strlen($al->title) >= 6) {
                    $try('Album', $al->title, $al->url($loc));
                }
            }
        }
        $self = $m instanceof Article ? $m->getKey() : null;
        $keywords = SeoMetadata::where('locale', $loc)->where('seoable_type', (new Article)->getMorphClass())->whereNotNull('focus_keyword')
            ->when($self, fn ($q) => $q->where('seoable_id', '!=', $self))->pluck('focus_keyword', 'seoable_id');
        if ($keywords->isNotEmpty()) {
            foreach (Article::whereIn('id', $keywords->keys())->where('status', 'published')->get() as $a) {
                $try('Članak', (string) $keywords[$a->id], $a->url($loc));
            }
        }

        return array_slice(array_values($out), 0, $limit);
    }
}

<?php

namespace App\Services\Ai;

use App\Models\AiDraft;
use App\Models\Article;
use App\Models\Media;
use App\Models\Redirect;
use App\Services\MediaService;
use App\Support\Settings;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Automatic removal of old AI articles (2.6.0). Only articles written by the AI agents, only after
 * N days (1–180), never featured articles (optional) or popular ones (optional view limit).
 *
 * Modes:
 *  - delete:  the article goes to the trash, its URLs answer "410 Gone" (search engines drop them,
 *             sitemap and RSS no longer list it) and its photos are deleted from the server;
 *  - archive: the text stays online, only the photos are removed (cover and photos in the text).
 * A photo is deleted only when nothing else on the site uses it.
 */
class ArticleRetention
{
    public const MAX_DAYS = 180;

    public const MODES = ['delete' => 'Obriši članak i njegove fotografije', 'archive' => 'Arhiviraj: tekst ostaje, brišu se samo fotografije'];

    public function __construct(private MediaService $media) {}

    public static function config(): array
    {
        return [
            'enabled' => (bool) setting('ai.retention_enabled', false),
            'days' => max(1, min(self::MAX_DAYS, (int) setting('ai.retention_days', self::MAX_DAYS))),
            'mode' => in_array(setting('ai.retention_mode'), array_keys(self::MODES), true) ? setting('ai.retention_mode') : 'delete',
            'protect_featured' => (bool) setting('ai.retention_protect_featured', true),
            'protect_views' => max(0, (int) setting('ai.retention_protect_views', 0)),
        ];
    }

    /** IDs of articles created by AI agents. */
    public static function aiArticleIds(): array
    {
        return AiDraft::where('published_type', (new Article)->getMorphClass())->whereNotNull('published_id')->pluck('published_id')->unique()->values()->all();
    }

    /** Articles due for removal under the current rules. */
    public function due(?array $cfg = null): Builder
    {
        $cfg ??= self::config();

        return Article::whereIn('id', self::aiArticleIds())
            ->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now()->subDays($cfg['days']))
            ->when($cfg['protect_featured'], fn ($q) => $q->where('is_featured', false))
            ->when($cfg['protect_views'] > 0, fn ($q) => $q->where('views', '<', $cfg['protect_views']))
            ->when($cfg['mode'] === 'archive', fn ($q) => $q->where(fn ($w) => $w->whereNull('custom_fields->ai_archived_at')));
    }

    /** Runs once a day (scheduler) – or from the command line. Returns a summary. */
    public function run(bool $dryRun = false, int $limit = 50): array
    {
        $cfg = self::config();
        $out = ['articles' => 0, 'photos' => 0, 'bytes' => 0, 'mode' => $cfg['mode'], 'ids' => []];
        if (! $cfg['enabled'] && ! $dryRun) {
            return $out;
        }
        foreach ($this->due($cfg)->oldest('published_at')->limit($limit)->get() as $article) {
            $out['ids'][] = $article->id;
            $out['articles']++;
            if ($dryRun) {
                continue;
            }
            $mediaIds = PhotoFinder::articleMediaIds($article);
            if ($cfg['mode'] === 'delete') {
                $paths = [];
                foreach (array_keys((array) $article->slug) as $loc) {
                    if ($article->t('slug', $loc)) {
                        $paths[] = Redirect::normalizePath($article->url($loc));
                    }
                }
                $article->delete(); // trash; the URLs below answer 410 Gone
                foreach (array_unique($paths) as $p) {
                    Redirect::firstOrCreate(['from_path' => $p], ['to_url' => '', 'status_code' => 410, 'is_active' => true]);
                }
                Audit::log('ai_article_expired', $article, sr_text('AI članak #:id automatski obrisan posle :d dana', ['id' => $article->id, 'd' => $cfg['days']]));
            } else {
                $body = array_map(fn ($html) => preg_replace('~<figure class="exyu-figure">.*?</figure>~s', '', (string) $html), (array) $article->body);
                $article->forceFill(['body' => $body, 'cover_media_id' => null, 'custom_fields' => array_merge((array) $article->custom_fields, ['ai_archived_at' => now()->toIso8601String()])])->save();
                Audit::log('ai_article_archived', $article, sr_text('AI članak #:id arhiviran posle :d dana (fotografije uklonjene)', ['id' => $article->id, 'd' => $cfg['days']]));
            }
            foreach (Media::whereIn('id', $mediaIds)->get() as $m) {
                if ($this->usedElsewhere($m, $article->id)) {
                    continue;
                }
                $out['bytes'] += $this->fileBytes($m);
                $this->media->delete($m);
                $out['photos']++;
            }
        }
        if (! $dryRun && $out['articles']) {
            app(Settings::class)->set('ai.retention_last', json_encode(['at' => now()->toIso8601String()] + array_diff_key($out, ['ids' => 1])), 'ai');
            Audit::log('ai_retention_run', null, sr_text('Automatsko čišćenje AI članaka: :a članaka, :p fotografija, oslobođeno :mb MB', ['a' => $out['articles'], 'p' => $out['photos'], 'mb' => round($out['bytes'] / 1048576, 2)]));
        }

        return $out;
    }

    /** True when anything other than this article uses the file (other articles, pages, galleries, artists, ads, SEO images …). */
    public function usedElsewhere(Media $m, int $articleId): bool
    {
        if (Article::withTrashed()->whereKeyNot($articleId)->where('cover_media_id', $m->id)->exists()) {
            return true;
        }
        foreach (self::mediaColumns() as [$table, $column]) {
            if ($table === 'articles' && $column === 'cover_media_id') {
                continue;
            }
            if (DB::table($table)->where($column, $m->id)->exists()) {
                return true;
            }
        }
        $base = preg_replace('~\.[a-z0-9]+$~i', '', (string) $m->path);
        if ($base !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $base).'%';
            if (Article::withTrashed()->whereKeyNot($articleId)->where('body', 'like', $like)->exists()) {
                return true;
            }
            if (Schema::hasTable('pages') && DB::table('pages')->where('body', 'like', $like)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Every [table, column] that points to a media file (columns ending in media_id). */
    public static function mediaColumns(): array
    {
        static $cols = null;
        if ($cols !== null) {
            return $cols;
        }
        $cols = [];
        foreach (Schema::getTables() as $t) {
            $name = $t['name'];
            foreach (Schema::getColumnListing($name) as $c) {
                if ($c === 'media_id' || str_ends_with($c, '_media_id')) {
                    $cols[] = [$name, $c];
                }
            }
        }

        return $cols;
    }

    private function fileBytes(Media $m): int
    {
        $disk = Storage::disk($m->disk);
        $n = 0;
        foreach (array_merge([$m->path], array_values($m->variants ?? [])) as $p) {
            $n += $disk->exists($p) ? (int) $disk->size($p) : 0;
        }

        return $n;
    }
}

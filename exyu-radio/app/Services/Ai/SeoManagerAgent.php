<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\Media;
use App\Models\SearchConsoleStat;
use App\Models\SeoAudit;
use App\Models\SeoMetadata;
use App\Models\SeoReport;
use App\Models\SeoSuggestion;
use App\Models\User;
use App\Notifications\AiAgentAlert;
use App\Services\Seo\ContentSource;
use App\Services\Seo\DuplicateFinder;
use App\Services\Seo\SeoAnalyzer;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Agent 3 – AI SEO & Website Manager. Advisory only: it returns structured suggestions (SEO title/description,
 * ALT text, topic ideas, opinion on duplicates, weekly summary). Nothing on the site changes until a person
 * applies a suggestion – the single exception is the opt-in "fill EMPTY SEO fields" rule in automatic mode.
 */
class SeoManagerAgent
{
    private const SYSTEM = <<<'TXT'
You are the SEO & website manager for EXYU RADIO, an internet radio and music magazine about pop and rock music from the former Yugoslavia.
Rules:
- Work only with the data given to you. Never invent facts, statistics, rankings, search volumes or events.
- Serbian text uses the Latin script. English is natural English.
- SEO titles: 30–60 characters, specific, no clickbait, no ALL CAPS, no keyword stuffing; do not add the site name.
- Meta descriptions: 120–155 characters, describe what the page really contains, one natural mention of the main keyword.
- You cannot change the website. Your output is a suggestion for a human editor.
TXT;

    public function __construct(private AgentRunner $runner, private SeoAnalyzer $analyzer, private DuplicateFinder $dups) {}

    public function agent(): AiAgent
    {
        return AiAgent::for(AiAgent::SEO);
    }

    // ---------------------------------------------------------------- SEO title / description

    public function recommendMeta(Model $m, string $loc, ?User $by = null): AiRun
    {
        $agent = $this->agent();

        return $this->runner->run($agent, 'seo_meta', function (AiRun $run, callable $call) use ($agent, $m, $loc) {
            $seo = $m->seo()->where('locale', $loc)->first();
            $audit = $this->analyzer->analyze($m, $loc);
            $text = Str::limit(ContentSource::text(ContentSource::html($m, $loc)), 6000);
            $queries = SearchConsoleStat::where('page', $m->url($loc))->where('query', '!=', '')->where('date', '>=', now()->subDays(90)->toDateString())
                ->selectRaw('query, SUM(impressions) i, SUM(clicks) c')->groupBy('query')->orderByDesc('i')->limit(10)->get()
                ->map(fn ($q) => "- {$q->query} ({$q->i} prikaza, {$q->c} klikova)")->implode("\n");
            $lang = $loc === 'sr' ? 'Serbian (Latin script)' : 'English';
            $prompt = "Write SEO title, meta description and one focus keyword in $lang for this ".(ContentSource::typeOf($m) === 'article' ? 'article' : 'page').".\n\n"
                .'Title: '.ContentSource::title($m, $loc)."\nURL: ".$m->url($loc)."\n"
                .'Current SEO title: '.($seo?->title ?: '(none)')."\nCurrent meta description: ".($seo?->description ?: '(none)')."\nCurrent focus keyword: ".($seo?->focus_keyword ?: '(none)')."\n"
                ."Problems found by the automatic audit:\n- ".(implode("\n- ", array_column($audit['issues'], 'message')) ?: '(none)')."\n"
                .($queries ? "Real Google Search Console queries for this page (last 90 days):\n$queries\n" : '')
                ."\nAlso give up to 4 short, concrete recommendations (in Serbian) to improve this content for search, based only on the problems and text above.\n\nTEXT:\n$text";
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['seo_title', 'meta_description', 'focus_keyword', 'recommendations'], 'properties' => [
                'seo_title' => ['type' => 'string'], 'meta_description' => ['type' => 'string'], 'focus_keyword' => ['type' => 'string'],
                'recommendations' => ['type' => 'array', 'items' => ['type' => 'string']],
            ]];
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM."\n".WritingStyle::instruction(WritingStyle::of($agent))." (Here the style applies to the tone of the SEO title and meta description only.)", $prompt, 2000, null, $schema, 'low'));
            $j = (array) $res->json;
            $payload = [
                'seo_title' => Str::limit(trim(strip_tags((string) ($j['seo_title'] ?? ''))), 70, ''),
                'meta_description' => Str::limit(trim(strip_tags((string) ($j['meta_description'] ?? ''))), 170, ''),
                'focus_keyword' => Str::limit(trim(strip_tags((string) ($j['focus_keyword'] ?? ''))), 100, ''),
                'recommendations' => array_slice(array_map(fn ($r) => Str::limit(strip_tags((string) $r), 300), (array) ($j['recommendations'] ?? [])), 0, 4),
                'before' => ['seo_title' => $seo?->title, 'meta_description' => $seo?->description, 'focus_keyword' => $seo?->focus_keyword],
                'score' => $audit['score'],
            ];
            if ($payload['seo_title'] === '' && $payload['meta_description'] === '') {
                throw new AiException('Model nije vratio predlog.', 'format');
            }
            SeoSuggestion::where('kind', 'meta')->where('subject_type', $m->getMorphClass())->where('subject_id', $m->getKey())->where('locale', $loc)->pending()
                ->update(['status' => 'dismissed', 'decided_at' => now()]);
            $s = SeoSuggestion::create(['kind' => 'meta', 'subject_type' => $m->getMorphClass(), 'subject_id' => $m->getKey(), 'locale' => $loc, 'payload' => $payload, 'ai_run_id' => $run->id]);

            if ($agent->mode === 'auto' && $agent->cfg('auto_fill_empty_meta') && (! $seo?->title || ! $seo?->description)) {
                $this->applyMeta($s, null, onlyEmpty: true);

                return 'SEO predlog: prazna polja su automatski popunjena ('.ContentSource::title($m, $loc).').';
            }

            return 'SEO predlog za: '.ContentSource::title($m, $loc);
        }, $m, $by);
    }

    // ---------------------------------------------------------------- ALT text

    public function suggestAlt(?int $limit = null, ?User $by = null, ?Media $only = null): AiRun
    {
        $agent = $this->agent();
        $limit ??= (int) $agent->cfg('alt_per_run', 10);

        return $this->runner->run($agent, 'seo_alt', function (AiRun $run, callable $call) use ($agent, $limit, $only) {
            $pending = SeoSuggestion::where('kind', 'alt')->pending()->pluck('subject_id');
            $media = $only ? collect([$only]) : self::withoutAlt()->whereNotIn('id', $pending)->take($limit);
            $made = 0;
            foreach ($media as $img) {
                $file = $this->imageData($img);
                if (! $file) {
                    continue;
                }
                $ctx = $this->mediaContext($img);
                $prompt = "Write ALT text for this image, in Serbian (Latin script) and in English, max 125 characters each.\n"
                    ."Describe only what is visible and relevant (e.g. 'Album cover: band members in front of a red wall').\n"
                    ."NEVER identify a person from their face. Name an artist, band, album or place ONLY if the context below names it explicitly. Do not start with 'Image of' / 'Slika'.\n"
                    ."Set unsure=true if the image content is unclear.\n\nContext from the website:\n".($ctx ?: '(none)');
                $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['alt_sr', 'alt_en', 'unsure'],
                    'properties' => ['alt_sr' => ['type' => 'string'], 'alt_en' => ['type' => 'string'], 'unsure' => ['type' => 'boolean']]];
                $res = $call(new AiRequest($agent->modelId(), self::SYSTEM, $prompt, 600, null, $schema, 'low', [$file]));
                $j = (array) $res->json;
                $alt = ['sr' => Str::limit(trim(strip_tags((string) ($j['alt_sr'] ?? ''))), 150, ''), 'en' => Str::limit(trim(strip_tags((string) ($j['alt_en'] ?? ''))), 150, '')];
                if ($alt['sr'] === '' && $alt['en'] === '') {
                    continue;
                }
                SeoSuggestion::create(['kind' => 'alt', 'subject_type' => $img->getMorphClass(), 'subject_id' => $img->id, 'payload' => ['alt' => $alt, 'unsure' => (bool) ($j['unsure'] ?? false), 'context' => $ctx], 'ai_run_id' => $run->id]);
                $made++;
            }
            if ($made) {
                AiAgentAlert::send($agent, 'drafts', 'AI ALT predlozi', "Novih predloga ALT teksta: $made.", route('admin.seo.assistant', ['kind' => 'alt']), 'seo.manage');
            }

            return "ALT predloga: $made (pregledano slika: ".$media->count().').';
        }, $only, $by);
    }

    /** Images whose ALT text is empty in the default language (newest first, at most 1000 scanned). */
    public static function withoutAlt(): \Illuminate\Support\Collection
    {
        return Media::where('mime_type', 'like', 'image/%')->latest('id')->limit(1000)->get()
            ->filter(fn (Media $m) => trim((string) $m->t('alt', config('exyu.default_locale'), false)) === '')->values();
    }

    private function imageData(Media $img): ?array
    {
        $variants = (array) $img->variants;
        $path = $variants['medium'] ?? $variants['small'] ?? $variants['large'] ?? $img->path;
        $disk = Storage::disk($img->disk ?: 'uploads');
        if (! $path || ! $disk->exists($path) || $disk->size($path) > 4_500_000) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'][$ext] ?? null;

        return $type ? ['media_type' => $type, 'data' => base64_encode($disk->get($path))] : null;
    }

    /** What the site itself says about the image: file name, title, caption and where it is used. */
    public function mediaContext(Media $img): string
    {
        $lines = array_filter([
            'File name: '.pathinfo((string) $img->original_name, PATHINFO_FILENAME),
            $img->t('title') ? 'Title: '.$img->t('title') : null,
            $img->t('caption') ? 'Caption: '.$img->t('caption') : null,
        ]);
        foreach (Article::where('cover_media_id', $img->id)->limit(3)->get() as $a) {
            $lines[] = 'Cover image of the article: '.$a->t('title');
        }
        foreach (Album::with('artist')->where('cover_media_id', $img->id)->limit(3)->get() as $al) {
            $lines[] = 'Cover of the album "'.$al->title.'" by '.($al->artist?->name ?? 'unknown artist').($al->release_year ? " ($al->release_year)" : '');
        }
        foreach (Artist::where('image_media_id', $img->id)->limit(3)->get() as $ar) {
            $lines[] = 'Photo of the artist/band: '.$ar->name;
        }

        return implode("\n", $lines);
    }

    // ---------------------------------------------------------------- topic ideas

    public function suggestTopics(?int $count = null, ?User $by = null): AiRun
    {
        $agent = $this->agent();
        $count ??= (int) $agent->cfg('topics_per_run', 5);
        $cats = config('exyu_ai.topic_categories');

        return $this->runner->run($agent, 'seo_topics', function (AiRun $run, callable $call) use ($count, $cats, $agent) {
            $titles = Article::where('status', 'published')->get()->map(fn ($a) => SeoAnalyzer::fold((string) $a->t('title').' '.Str::limit(strip_tags((string) $a->t('body')), 2000, '')))->implode(' ');
            $uncovered = Artist::withCount('tracks')->orderByDesc('tracks_count')->limit(150)->get()
                ->filter(fn ($a) => ! str_contains($titles, SeoAnalyzer::fold($a->name)))->take(30)->pluck('name')->implode(', ');
            $gaps = SearchConsoleStat::where('query', '!=', '')->where('date', '>=', now()->subDays(60)->toDateString())
                ->selectRaw('query, SUM(impressions) i, SUM(clicks) c, SUM(position * impressions) / SUM(impressions) p')->groupBy('query')
                ->havingRaw('SUM(impressions) >= 20 AND SUM(position * impressions) / SUM(impressions) > 10')->orderByDesc('i')->limit(25)->get()
                ->map(fn ($q) => "- \"{$q->query}\": {$q->i} prikaza, prosečna pozicija ".round($q->p, 1))->implode("\n");
            if ($uncovered === '' && $gaps === '') {
                return 'Nema podataka o prazninama u sadržaju (sve iz arhive je pokriveno, a Search Console nije povezan ili nema upita).';
            }
            $covered = AiTopic::latest('id')->limit(300)->pluck('title')->implode("\n- ");
            $prompt = "Suggest $count article topics (Serbian titles) that fill real content gaps of our magazine. Use ONLY these signals:\n\n"
                ."Artists in our music archive that no article covers yet:\n".($uncovered ?: '(none)')."\n\n"
                ."Google searches where our site appears but ranks poorly (real Search Console data):\n".($gaps ?: '(not connected)')."\n\n"
                ."For each topic give the category, a one-sentence angle (Serbian) and 'reason' = which signal above it addresses. Do not state facts about the artists.\n"
                ."Categories:\n".collect($cats)->map(fn ($l, $k) => "- $k: $l")->implode("\n")
                ."\n\nTopics already in the registry (do NOT repeat or rephrase):\n- ".($covered ?: '(none)');
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['topics'], 'properties' => ['topics' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['title', 'category', 'angle', 'reason'],
                'properties' => ['title' => ['type' => 'string'], 'category' => ['type' => 'string', 'enum' => array_keys($cats)], 'angle' => ['type' => 'string'], 'reason' => ['type' => 'string']],
            ]]]];
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM, $prompt, 3000, null, $schema, 'low'));
            $added = $skipped = 0;
            foreach ((array) ($res->json['topics'] ?? []) as $t) {
                $title = Str::limit(trim(strip_tags((string) ($t['title'] ?? ''))), 250, '');
                if ($title === '' || AiTopic::isDuplicate($title)) {
                    $skipped++;

                    continue;
                }
                AiTopic::create(['title' => $title, 'topic_key' => AiTopic::keyFor($title), 'category' => isset($cats[$t['category'] ?? '']) ? $t['category'] : null,
                    'angle' => Str::limit(strip_tags((string) ($t['angle'] ?? '')).(filled($t['reason'] ?? null) ? ' — SEO: '.strip_tags((string) $t['reason']) : ''), 1000, ''),
                    'status' => 'suggested', 'origin' => 'seo']);
                $added++;
            }

            return "SEO predlozi tema: $added novih (odbačeno kao ponavljanje: $skipped).";
        }, null, $by);
    }

    // ---------------------------------------------------------------- duplicates

    public function reviewDuplicates(int $max = 5, ?User $by = null): AiRun
    {
        $agent = $this->agent();

        return $this->runner->run($agent, 'seo_duplicates', function (AiRun $run, callable $call) use ($agent, $max) {
            $type = (new Article)->getMorphClass();
            $done = SeoSuggestion::where('kind', 'duplicate')->get(['subject_id', 'payload'])->map(fn ($s) => $s->subject_id.'-'.($s->payload['b'] ?? 0))->all();
            $pairs = $this->dups->articles()->reject(fn ($p) => in_array($p['a']->id.'-'.$p['b']->id, $done, true))->take($max);
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['same_topic', 'recommendation', 'explanation'], 'properties' => [
                'same_topic' => ['type' => 'boolean'], 'recommendation' => ['type' => 'string', 'enum' => ['keep_both', 'differentiate', 'merge', 'redirect']], 'explanation' => ['type' => 'string'],
            ]];
            $n = 0;
            foreach ($pairs as $p) {
                $doc = fn (Article $a) => 'Title: '.$a->t('title')."\nPublished: ".$a->published_at?->toDateString()."\nText: ".Str::limit(ContentSource::text((string) $a->t('body')), 1500);
                $prompt = "Two articles on our site look similar (title similarity {$p['title']}%, text overlap {$p['text']}%). Do they cover the same topic in a way that competes in search?\n"
                    ."Recommend: keep_both (different topics), differentiate (same area – make the angles distinct), merge (combine into one), redirect (one is redundant – redirect it to the other).\n"
                    ."Explain in Serbian in at most 2 sentences.\n\nARTICLE A\n".$doc($p['a'])."\n\nARTICLE B\n".$doc($p['b']);
                $res = $call(new AiRequest($agent->modelId(), self::SYSTEM, $prompt, 800, null, $schema, 'low'));
                $j = (array) $res->json;
                SeoSuggestion::create(['kind' => 'duplicate', 'subject_type' => $type, 'subject_id' => $p['a']->id, 'payload' => [
                    'b' => $p['b']->id, 'title_similarity' => $p['title'], 'text_similarity' => $p['text'], 'same_topic' => (bool) ($j['same_topic'] ?? false),
                    'recommendation' => in_array($j['recommendation'] ?? '', ['keep_both', 'differentiate', 'merge', 'redirect'], true) ? $j['recommendation'] : 'differentiate',
                    'explanation' => Str::limit(strip_tags((string) ($j['explanation'] ?? '')), 500),
                ], 'ai_run_id' => $run->id]);
                $n++;
            }

            return "Pregledano mogućih duplikata: $n.";
        }, null, $by);
    }

    // ---------------------------------------------------------------- weekly report summary

    public function summarizeReport(SeoReport $report, ?User $by = null): AiRun
    {
        $agent = $this->agent();

        return $this->runner->run($agent, 'seo_weekly_summary', function (AiRun $run, callable $call) use ($agent, $report) {
            $prompt = "Below is this week's SEO report of our website as JSON (real measurements only). Write a short summary in Serbian (max 220 words):\n"
                ."1) the state in two sentences, 2) the 3–5 most important actions in priority order (be concrete: which page / link / problem), 3) what improved or got worse if comparison data exists.\n"
                ."Do not invent numbers that are not in the data. If Search Console is not connected, do not speculate about traffic.\n\n"
                .json_encode($report->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM, $prompt, 1500, null, null, 'low'));
            $report->forceFill(['ai_summary' => Str::limit(trim(strip_tags($res->text)), 4000), 'ai_run_id' => $run->id])->save();

            return 'AI rezime nedeljnog SEO izveštaja.';
        }, $report, $by);
    }

    /** Weekly automatic work (called after the weekly report is built). Returns a log line. */
    public function runWeekly(SeoReport $report): string
    {
        $agent = $this->agent();
        if ($agent->cfg('frequency') !== 'weekly' || $this->runner->blockReason($agent)) {
            return 'AI SEO agent: automatski rad nije uključen ili agent ne može da radi.';
        }
        $log = [];
        if ($agent->cfg('weekly_summary')) {
            $log[] = $this->summarizeReport($report)->summary;
        }
        $n = (int) $agent->cfg('meta_per_run', 5);
        if ($n > 0) {
            $busy = SeoSuggestion::where('kind', 'meta')->pending()->get(['subject_type', 'subject_id', 'locale'])->map(fn ($s) => $s->subject_type.$s->subject_id.$s->locale)->all();
            foreach (SeoAudit::with('auditable')->orderBy('score')->limit($n * 3)->get() as $a) {
                if ($n <= 0 || ! $a->auditable || in_array($a->auditable_type.$a->auditable_id.$a->locale, $busy, true)) {
                    continue;
                }
                $r = $this->recommendMeta($a->auditable, $a->locale);
                $n--;
                if ($r->status === 'blocked') {
                    break;
                }
            }
            $log[] = 'SEO predlozi naslova/opisa: '.((int) $agent->cfg('meta_per_run', 5) - $n);
        }
        if ((int) $agent->cfg('alt_per_run', 10) > 0) {
            $log[] = $this->suggestAlt()->summary;
        }
        if ((int) $agent->cfg('topics_per_run', 5) > 0) {
            $log[] = $this->suggestTopics()->summary;
        }
        if ($agent->cfg('review_duplicates')) {
            $log[] = $this->reviewDuplicates()->summary;
        }

        return implode(' · ', array_filter($log));
    }

    // ---------------------------------------------------------------- applying suggestions (human decision)

    /** Writes the suggested SEO title/description/keyword; $values lets the editor change them first. */
    public function applyMeta(SeoSuggestion $s, ?User $user, array $values = [], bool $onlyEmpty = false): void
    {
        $m = $s->subject;
        abort_unless($m && $s->kind === 'meta', 404);
        $seo = SeoMetadata::firstOrNew(['seoable_type' => $m->getMorphClass(), 'seoable_id' => $m->getKey(), 'locale' => $s->locale]);
        $map = ['title' => 'seo_title', 'description' => 'meta_description', 'focus_keyword' => 'focus_keyword'];
        foreach ($map as $col => $key) {
            $v = trim((string) ($values[$key] ?? $s->payload[$key] ?? ''));
            if ($v === '' || ($onlyEmpty && filled($seo->$col))) {
                continue;
            }
            $seo->$col = $v;
        }
        if (! $seo->exists) {
            $seo->robots_index ??= true;
            $seo->robots_follow ??= true;
        }
        $seo->save();
        $s->forceFill(['status' => 'applied', 'decided_by' => $user?->id, 'decided_at' => now()])->save();
        $this->analyzer->audit($m->fresh(), $s->locale);
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        Audit::log('seo_suggestion_applied', $m, sr_text('SEO naslov/opis (:locale) iz AI predloga #:id:auto', ['auto' => ($user ? '' : sr_text(' – automatski (AI, samo prazna polja)')), 'locale' => $s->locale, 'id' => $s->id]));
    }

    public function applyAlt(SeoSuggestion $s, ?User $user, array $alt = []): void
    {
        $img = $s->subject;
        abort_unless($img instanceof Media && $s->kind === 'alt', 404);
        foreach (locales() as $loc) {
            $v = trim((string) ($alt[$loc] ?? $s->payload['alt'][$loc] ?? ''));
            if ($v !== '') {
                $img->setTranslation('alt', $loc, Str::limit(strip_tags($v), 250, ''));
            }
        }
        $img->save();
        $s->forceFill(['status' => 'applied', 'decided_by' => $user?->id, 'decided_at' => now()])->save();
        Audit::log('seo_suggestion_applied', $img, sr_text('ALT tekst iz AI predloga #:id', ['id' => $s->id]));
    }
}

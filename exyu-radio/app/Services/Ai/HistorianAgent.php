<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\MusicFact;
use App\Models\Track;
use App\Models\User;
use App\Notifications\AiAgentAlert;
use App\Services\HtmlSanitizer;
use App\Support\Audit;
use Illuminate\Support\Str;

/**
 * AI Agent 1 – ExYu music historian & content creator.
 *
 * Anti-fabrication design:
 *  1. Research step uses the server-side web search tool; only URLs that the search actually
 *     returned are accepted as sources (the model cannot add a URL of its own).
 *  2. Writing step must tie every factual claim to one of those URLs; unsupported claims lower
 *     the confidence score and are listed for the editor.
 *  3. Too few independent sources → status "needs_sources" (never publishable automatically).
 *  4. Long articles are always "pending_approval" – a human approves every article.
 */
class HistorianAgent
{
    public const SYSTEM = <<<'TXT'
You are the music historian and editor of EXYU RADIO, a radio station dedicated to Yugoslav pop and rock music (1960s–1990s) and its legacy.
Hard rules – they override everything else:
- Never invent facts, dates, chart positions, sales figures, interviews, quotes, events or people. If something cannot be verified in the sources you found, leave it out or list it under "uncertain".
- Do not quote anyone verbatim. Paraphrase and attribute ("according to ...").
- Write original text in your own words; never copy sentences from sources.
- Prefer reliable sources: encyclopedias, national libraries and archives, reputable newspapers and music magazines, official artist or label pages, discographic databases. Avoid forums and anonymous blogs.
- Serbian text is written in Latin script (ijekavian/ekavian as in the artist's origin is not required – use standard ekavian Serbian). English text is natural British/American English.
- Be respectful to all former Yugoslav nations; avoid political commentary.
TXT;

    public function __construct(private AgentRunner $runner, private HtmlSanitizer $sanitizer) {}

    private function agent(): AiAgent
    {
        return AiAgent::for(AiAgent::HISTORIAN);
    }

    // ------------------------------------------------------------------ topics

    /** Daily topic suggestions, de-duplicated against the topic registry. */
    public function suggestTopics(?User $by = null, ?int $count = null): AiRun
    {
        $agent = $this->agent();
        $count ??= (int) $agent->cfg('topics_per_run', 5);
        $cats = array_intersect_key(config('exyu_ai.topic_categories'), array_flip((array) $agent->cfg('categories')));
        $cats = $cats ?: config('exyu_ai.topic_categories');

        return $this->runner->run($agent, 'suggest_topics', function (AiRun $run, callable $call) use ($agent, $count, $cats) {
            $covered = AiTopic::latest('id')->limit(300)->pluck('title')->implode("\n- ");
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['topics'], 'properties' => ['topics' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['title', 'category', 'angle'],
                'properties' => ['title' => ['type' => 'string'], 'category' => ['type' => 'string', 'enum' => array_keys($cats)], 'angle' => ['type' => 'string']],
            ]]]];
            $prompt = "Suggest $count new article topics for our magazine (Serbian titles). Categories:\n".collect($cats)->map(fn ($l, $k) => "- $k: $l")->implode("\n")
                ."\n\nEach topic must be about real, well-documented artists, albums, songs, events, places or media. 'angle' = one sentence (Serbian) describing the story to research. Do not state facts you are unsure about in the angle."
                ."\n\nTopics already covered or planned (do NOT repeat or rephrase them):\n- ".($covered ?: '(none yet)');
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM, $prompt, 4000, null, $schema, 'low'));
            $added = 0;
            $skipped = 0;
            foreach ((array) ($res->json['topics'] ?? []) as $t) {
                $title = Str::limit(trim(strip_tags((string) ($t['title'] ?? ''))), 250, '');
                if ($title === '' || AiTopic::isDuplicate($title)) {
                    $skipped++;

                    continue;
                }
                AiTopic::create(['title' => $title, 'topic_key' => AiTopic::keyFor($title), 'category' => isset($cats[$t['category'] ?? '']) ? $t['category'] : null,
                    'angle' => Str::limit(strip_tags((string) ($t['angle'] ?? '')), 1000, ''), 'status' => 'suggested', 'origin' => 'ai']);
                $added++;
            }

            return "Predloženo novih tema: $added (odbačeno kao ponavljanje: $skipped).";
        }, null, $by);
    }

    // ------------------------------------------------------------------ articles

    public function writeArticle(AiTopic $topic, ?User $by = null): AiRun
    {
        $agent = $this->agent();
        $topic->update(['status' => 'in_progress']);

        $run = $this->runner->run($agent, 'write_article', function (AiRun $run, callable $call) use ($agent, $topic) {
            $research = $call(new AiRequest(
                $agent->modelId(), self::SYSTEM,
                "Research this topic for a magazine article: \"{$topic->title}\".\nAngle: {$topic->angle}\n\n"
                ."Use web search to find reliable sources. Then write concise research notes in English: a numbered list of verified facts, each with the URL it comes from. "
                .'Finish with a section "UNVERIFIED" listing things you could not confirm. Do not include anything you did not find in a source.',
                12000, (int) $agent->cfg('max_searches', 6), null, 'medium',
            ));
            $allowed = $this->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor – nacrt nije napravljen.', 'no_sources');
            }

            $compose = $call(new AiRequest(
                $agent->modelId(), self::SYSTEM."\n".WritingStyle::instruction(WritingStyle::of($agent)),
                "Write a magazine article about \"{$topic->title}\" using ONLY the research notes below.\n\n"
                ."RESEARCH NOTES:\n".Str::limit($research->text, 30000)."\n\nALLOWED SOURCE URLS (use only these, copied exactly):\n".implode("\n", array_keys($allowed))
                ."\n\nRequirements:\n- Serbian (sr) and English (en) versions with the same facts; 600–1100 words each.\n"
                ."- body_html: simple HTML using <p>, <h2>, <h3>, <ul>, <li>, <strong>, <em> only; 3–5 sections, each starting with an <h2>. No links, no images, no quotes in quotation marks.\n"
                ."- title (max 90 chars), subtitle (one sentence), excerpt (max 300 chars), seo_title (max 60 chars), seo_description (120–155 chars), keywords (3–8, the first is the focus keyword), social_post (max 280 chars, no hashtags spam, max 3 hashtags).\n"
                ."- photos: plan 3–5 real photos, the cover first (role \"cover\"), then photos for other people, places or events in the text (role \"inline\"): subject (exactly what must be visible), queries (1–3 short archive search terms, names in original spelling), caption_sr, caption_en. Photos are found only in licensed collections and checked by the system; no URLs.\n"
                ."- claims: every factual statement used in the article (dates, names, places, albums, events) with the source URL(s) supporting it.\n"
                ."- related: artists, albums and songs mentioned.\n- confidence: your honest 0–100 estimate that every statement is correct.\n- uncertain: anything the editor should double-check.",
                16000, null, $this->articleSchema(), 'medium',
            ));

            $draft = $this->storeDraft('article', $compose->json, $allowed, $agent, $run, $topic);
            $topic->update(['status' => 'drafted']);
            $this->planPhotos($draft, (array) $compose->json, $agent, $call);
            if ($published = $this->autoPublishArticle($draft, $agent, $call)) {
                return "Članak #{$published->id} automatski objavljen (prošao sve provere kvaliteta, {$draft->confidence}% pouzdanost).";
            }
            AiAgentAlert::send($agent, 'drafts', 'Novi AI nacrt članka čeka odobrenje', $draft->title(), route('admin.ai.drafts.show', $draft), 'ai.review');

            return "Nacrt članka #{$draft->id} ({$draft->confidence}% pouzdanost, ".count($draft->sources ?? []).' izvora) – '.AiDraft::STATUSES[$draft->status];
        }, $topic, $by);

        if ($run->status !== 'success') {
            $topic->update(['status' => 'suggested']);
        }

        return $run;
    }

    // ------------------------------------------------------------------ short facts

    public function writeFacts(?User $by = null, ?int $count = null): AiRun
    {
        $agent = $this->agent();
        $count ??= (int) $agent->cfg('facts_per_run', 3);

        return $this->runner->run($agent, 'write_facts', function (AiRun $run, callable $call) use ($agent, $count) {
            $existing = MusicFact::latest('id')->limit(200)->get()->map(fn ($f) => $f->t('body', 'sr'))->filter()->map(fn ($b) => Str::limit($b, 120))->implode("\n- ");
            $research = $call(new AiRequest(
                $agent->modelId(), self::SYSTEM,
                "Find $count interesting, little-known but well-documented facts about Yugoslav pop and rock music (artists, albums, songs, festivals, studios, labels, magazines, radio/TV shows). "
                ."Use web search; for each fact give the exact source URL. Avoid facts similar to these already published:\n- ".($existing ?: '(none)'),
                8000, (int) $agent->cfg('max_searches', 6), null, 'medium',
            ));
            $allowed = $this->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor.', 'no_sources');
            }
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['facts'], 'properties' => ['facts' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['sr_title', 'sr_body', 'en_title', 'en_body', 'year', 'source_url', 'confidence'],
                'properties' => ['sr_title' => ['type' => 'string'], 'sr_body' => ['type' => 'string'], 'en_title' => ['type' => 'string'], 'en_body' => ['type' => 'string'],
                    'year' => ['type' => ['integer', 'null']], 'source_url' => ['type' => 'string'], 'confidence' => ['type' => 'integer']],
            ]]]];
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "From the research notes below, write $count short homepage facts (max 280 characters each, Serbian and English). Use only facts with a source; source_url must be one of the allowed URLs.\n\n"
                ."NOTES:\n".Str::limit($research->text, 20000)."\n\nALLOWED URLS:\n".implode("\n", array_keys($allowed)), 6000, null, $schema, 'low'));

            $made = [];
            foreach ((array) ($res->json['facts'] ?? []) as $f) {
                $content = ['sr' => ['title' => $f['sr_title'] ?? '', 'body' => $f['sr_body'] ?? ''], 'en' => ['title' => $f['en_title'] ?? '', 'body' => $f['en_body'] ?? ''], 'year' => $f['year'] ?? null];
                $draft = $this->storeDraft('fact', ['sr' => $content['sr'], 'en' => $content['en'], 'year' => $content['year'],
                    'claims' => [['text' => $f['sr_body'] ?? '', 'source_urls' => [$f['source_url'] ?? '']]], 'confidence' => (int) ($f['confidence'] ?? 0),
                    'related' => ['artists' => [], 'albums' => [], 'tracks' => []], 'uncertain' => []], $allowed, $agent, $run, null);
                $made[] = $draft;
                $this->maybeAutoPublish($draft, $agent);
            }

            return 'Napravljeno zanimljivosti: '.count($made).', automatski objavljeno: '.collect($made)->where('status', 'published')->count().'.';
        }, null, $by);
    }

    // ------------------------------------------------------------------ scheduling

    /** Called by the scheduler every hour; runs only when the configured frequency is due. */
    public function runScheduled(): ?string
    {
        $agent = $this->agent();
        $freq = $agent->cfg('frequency', 'off');
        if ($freq === 'off' || ! $agent->isActive() || now()->hour !== (int) $agent->cfg('run_hour', 6)) {
            return null;
        }
        $last = AiRun::where('agent', $agent->key)->where('task', 'scheduled')->latest('id')->value('created_at');
        if ($last && $last->gt(now()->subHours($freq === 'weekly' ? 24 * 7 - 1 : 23))) {
            return null;
        }
        AiRun::create(['agent' => $agent->key, 'task' => 'scheduled', 'status' => 'success', 'model' => '', 'summary' => 'Planirano pokretanje ('.$freq.')']);

        $out = [];
        if (AiTopic::where('status', 'suggested')->count() < 3) {
            $out[] = $this->suggestTopics()->summary;
        }
        for ($i = 0; $i < (int) $agent->cfg('articles_per_run', 1); $i++) {
            $topic = AiTopic::where('status', 'suggested')->oldest('id')->first();
            if (! $topic) {
                break;
            }
            $out[] = $this->writeArticle($topic)->summary;
        }
        if ((int) $agent->cfg('facts_per_run', 3) > 0) {
            $out[] = $this->writeFacts()->summary;
        }

        return implode(' | ', array_filter($out));
    }

    // ------------------------------------------------------------------ review actions

    /** Approve an article draft → creates a CMS article (draft or published). Facts → MusicFact. */
    public function approve(AiDraft $draft, User $user, bool $publish = false): AiDraft
    {
        if (in_array($draft->status, ['published', 'rejected'], true)) {
            throw new \RuntimeException('Nacrt je već obrađen.');
        }
        if ($draft->agent === AiAgent::JOURNALIST) {
            throw new \RuntimeException('Članci AI novinara odobravaju se na stranici „AI novinar“.');
        }
        if ($draft->type === 'fact') {
            $fact = $this->publishFact($draft);
            $draft->forceFill(['status' => 'published', 'published_type' => $fact->getMorphClass(), 'published_id' => $fact->id])->save();
        } else {
            $article = $this->createArticle($draft, $user, $publish);
            $draft->forceFill(['status' => $publish ? 'published' : 'approved', 'published_type' => $article->getMorphClass(), 'published_id' => $article->id])->save();
            $draft->topic?->update(['status' => 'used', 'article_id' => $article->id, 'used_at' => now()]);
        }
        $draft->forceFill(['reviewed_by' => $user->id, 'reviewed_at' => now()])->save();
        Audit::log('ai_draft_approved', $draft, sr_text('AI nacrt #:id odobren:publish', ['id' => $draft->id, 'publish' => ($publish ? sr_text(' i objavljen') : '')]));

        return $draft;
    }

    public function reject(AiDraft $draft, User $user, ?string $note = null): void
    {
        $draft->forceFill(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note ? Str::limit($note, 490) : null])->save();
        $draft->topic?->update(['status' => 'rejected']);
        Audit::log('ai_draft_rejected', $draft, sr_text('AI nacrt #:id odbijen', ['id' => $draft->id]));
    }

    private function createArticle(AiDraft $draft, User $user, bool $publish): Article
    {
        $title = $body = $excerpt = $slug = $tstatus = $seo = [];
        foreach (locales() as $loc) {
            $c = (array) data_get($draft->content, $loc, []);
            if (empty($c['title'])) {
                continue;
            }
            $title[$loc] = $c['title'];
            $slug[$loc] = Str::slug($c['title']).'-'.Str::lower(Str::random(4));
            $excerpt[$loc] = $c['excerpt'] ?? '';
            $body[$loc] = $this->sanitizer->clean(($c['body_html'] ?? '').$this->sourcesHtml($draft, $loc));
            $tstatus[$loc] = $publish ? 'published' : 'draft';
            $seo[$loc] = ['title' => Str::limit($c['seo_title'] ?? '', 70, ''), 'description' => Str::limit($c['seo_description'] ?? '', 170, ''),
                'focus_keyword' => Str::limit(trim(strip_tags((string) (((array) data_get($draft->seo, "keywords.$loc", []))[0] ?? ''))), 60, '') ?: null];
        }
        $article = Article::create([
            'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'body' => $body, 'author_id' => $user->id,
            'status' => $publish ? 'published' : 'draft', 'published_at' => $publish ? now() : null, 'translation_status' => $tstatus,
        ]);
        $article->saveSeo($seo);
        $catId = $this->agent()->cfg('magazine_category_id') ?: AiAgent::for(AiAgent::JOURNALIST)->cfg('magazine_category_id')
            ?: \App\Models\Category::where('is_active', true)->orderBy('sort_order')->value('id');
        if ($catId && \App\Models\Category::whereKey($catId)->exists()) {
            $article->categories()->sync([(int) $catId]);
        }
        if ($photos = (array) data_get($draft->seo, 'photos', [])) {
            app(PhotoFinder::class)->applyToArticle($article, $photos);
        }

        return $article;
    }

    /** Photo plan from the AI → real licensed photos checked by the AI (2.6.0). Stored on the draft; used when the article is created. */
    private function planPhotos(AiDraft $draft, array $json, AiAgent $agent, callable $call): void
    {
        $seo = (array) $draft->seo;
        foreach (['sr', 'en'] as $loc) {
            $seo['keywords'][$loc] = array_values(array_slice(array_filter(array_map(fn ($k) => Str::limit(trim(strip_tags((string) $k)), 60, ''), (array) data_get($json, "$loc.keywords", []))), 0, 8));
        }
        $plan = array_values(array_map(fn ($p) => [
            'role' => ($p['role'] ?? '') === 'cover' ? 'cover' : 'inline', 'subject' => Str::limit(strip_tags((string) ($p['subject'] ?? '')), 300, ''),
            'queries' => array_values(array_slice(array_map(fn ($q) => Str::limit(strip_tags((string) $q), 80, ''), (array) ($p['queries'] ?? [])), 0, 3)),
            'caption_sr' => Str::limit(strip_tags((string) ($p['caption_sr'] ?? '')), 250, ''), 'caption_en' => Str::limit(strip_tags((string) ($p['caption_en'] ?? '')), 250, ''),
        ], array_slice((array) ($json['photos'] ?? []), 0, 6)));
        $seo['photo_plan'] = $plan;
        if ($agent->cfg('photos', true) && $plan && PhotoFinder::enabledSources()) {
            try {
                $seo['photos'] = app(PhotoFinder::class)->illustrate($plan, $agent, $call, max(1, min(5, (int) $agent->cfg('photos_max', 4))));
            } catch (AiException $e) {
                if ($e->kind === 'blocked') {
                    throw $e;
                }
                $seo['photos_error'] = Str::limit($e->getMessage(), 200);
            } catch (\Throwable $e) {
                report($e);
                $seo['photos_error'] = Str::limit($e->getMessage(), 200);
            }
        }
        $draft->forceFill(['seo' => $seo])->save();
    }

    /**
     * Automatic publishing of historian articles (2.6.0, only when the owner enabled it): the same fact check
     * and the same quality checks as the AI journalist. An article that does not pass is NOT published – the
     * draft waits for an editor as before.
     */
    private function autoPublishArticle(AiDraft $draft, AiAgent $agent, callable $call): ?Article
    {
        $owner = User::where('is_owner', true)->first();
        if (! $agent->cfg('auto_publish_articles', false) || ! $owner || $draft->status !== 'pending_approval' || $draft->confidence < (int) $agent->cfg('min_confidence', 80) || is_staging()) {
            return null;
        }
        $journalist = app(JournalistAgent::class);
        $rules = $journalist->agent();
        try {
            $fc = $journalist->factCheck($draft, $call, $agent);
        } catch (AiException $e) {
            if ($e->kind === 'blocked') {
                throw $e;
            }

            return null;
        }
        $draft->forceFill(['quality' => ['fact_check' => $fc]])->save();
        $article = $this->createArticle($draft, $owner, false);
        $draft->forceFill(['published_type' => $article->getMorphClass(), 'published_id' => $article->id])->save();
        $report = app(ArticleQuality::class)->run($draft, $rules);
        $draft->forceFill(['quality' => $report, 'checked_at' => now()])->save();
        if (! ArticleQuality::readyForAutoPublish($report, (bool) $rules->cfg('auto_publish_without_photo', false))) {
            $article->forceDelete(); // never public; the editor approves the draft later as usual
            $draft->forceFill(['published_type' => null, 'published_id' => null])->save();

            return null;
        }
        $status = [];
        foreach (array_keys((array) $article->title) as $loc) {
            $status[$loc] = 'published';
        }
        $article->forceFill(['status' => 'published', 'published_at' => now(), 'translation_status' => $status])->save();
        $draft->forceFill(['status' => 'published', 'reviewed_at' => now(), 'review_note' => 'Automatski objavljeno po pravilima vlasnika.'])->save();
        $draft->topic?->update(['status' => 'used', 'article_id' => $article->id, 'used_at' => now()]);
        Audit::log('ai_auto_published', $article, sr_text('AI članak #:id automatski objavljen (prošao sve provere kvaliteta)', ['id' => $article->id]));

        return $article;
    }

    private function sourcesHtml(AiDraft $draft, string $loc): string
    {
        return JournalistAgent::sourcesList((array) ($draft->sources ?? []), $loc);
    }

    private function publishFact(AiDraft $draft): MusicFact
    {
        $src = collect($draft->sources ?? [])->firstWhere('used', true);

        return MusicFact::create([
            'title' => ['sr' => $draft->c('sr', 'title'), 'en' => $draft->c('en', 'title')],
            'body' => ['sr' => $draft->c('sr', 'body'), 'en' => $draft->c('en', 'body')],
            'year' => data_get($draft->content, 'year'),
            'source' => $src ? Str::limit(($src['title'] ?: parse_url($src['url'], PHP_URL_HOST)).' – '.$src['url'], 250, '') : null,
            'is_active' => true,
        ]);
    }

    /** Facts / social posts may be auto-published only when the admin whitelisted the type and mode is automatic. */
    private function maybeAutoPublish(AiDraft $draft, AiAgent $agent): void
    {
        if ($draft->type === 'article' || $agent->mode !== 'auto' || ! in_array($draft->type, (array) $agent->cfg('auto_publish_types', []), true)) {
            return;
        }
        if ($draft->status !== 'pending_approval' || $draft->confidence < (int) $agent->cfg('min_confidence', 80)) {
            return;
        }
        $fact = $this->publishFact($draft);
        $draft->forceFill(['status' => 'published', 'published_type' => $fact->getMorphClass(), 'published_id' => $fact->id, 'review_note' => 'Automatski objavljeno (unapred odobren tip sadržaja).'])->save();
        Audit::log('ai_auto_published', $draft, sr_text('AI zanimljivost #:id automatski objavljena', ['id' => $draft->id]));
    }

    // ------------------------------------------------------------------ verification

    /** @return array<string,array> url => source (only http(s) URLs that the web search returned) */
    public function allowedSources(array $sources): array
    {
        $out = [];
        foreach ($sources as $s) {
            $url = trim((string) ($s['url'] ?? ''));
            if (preg_match('#^https?://#i', $url)) {
                $out[$this->normUrl($url)] = ['url' => $url, 'title' => Str::limit((string) ($s['title'] ?? ''), 200, ''), 'cited' => $s['cited'] ?? null, 'used' => false];
            }
        }

        return $out;
    }

    public function normUrl(string $url): string
    {
        return rtrim(preg_replace('#^https?://(www\.)?#i', '', trim($url)), '/');
    }

    /** Creates the draft and computes the verification score. */
    public function storeDraft(string $type, ?array $json, array $allowed, AiAgent $agent, ?AiRun $run, ?AiTopic $topic): AiDraft
    {
        $json ??= [];
        $claims = [];
        $verified = 0;
        $domains = [];
        foreach ((array) ($json['claims'] ?? []) as $c) {
            $ok = [];
            foreach ((array) ($c['source_urls'] ?? []) as $u) {
                $k = $this->normUrl((string) $u);
                if (isset($allowed[$k])) {
                    $ok[] = $allowed[$k]['url'];
                    $allowed[$k]['used'] = true;
                    $domains[preg_replace('#^www\.#', '', (string) parse_url($allowed[$k]['url'], PHP_URL_HOST))] = true;
                }
            }
            $claims[] = ['text' => Str::limit(strip_tags((string) ($c['text'] ?? '')), 500, ''), 'sources' => $ok, 'verified' => (bool) $ok];
            $verified += $ok ? 1 : 0;
        }
        $ratio = $claims ? $verified / count($claims) : 0;
        $modelConf = max(0, min(100, (int) ($json['confidence'] ?? 0)));
        $confidence = (int) round(min($modelConf, $ratio * 100));

        $uncertain = array_map(fn ($u) => Str::limit(strip_tags((string) $u), 300, ''), (array) ($json['uncertain'] ?? []));
        foreach ($claims as $c) {
            if (! $c['verified']) {
                $uncertain[] = 'Bez potvrđenog izvora: '.$c['text'];
            }
        }

        $content = [];
        foreach (['sr', 'en'] as $loc) {
            $c = (array) ($json[$loc] ?? []);
            $clean = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $c);
            if (isset($clean['body_html'])) {
                $clean['body_html'] = $this->sanitizer->clean(strip_tags($clean['body_html'], '<p><h2><h3><ul><ol><li><strong><em><br>'));
                if (preg_match('/[„“"«][^„“"«»”]{40,}[”"»“]/u', strip_tags($clean['body_html']))) {
                    $uncertain[] = ($loc === 'sr' ? 'Srpska' : 'Engleska').' verzija sadrži tekst pod navodnicima – proverite da nije izmišljen citat.';
                }
            }
            foreach (['title', 'subtitle', 'excerpt', 'seo_title', 'seo_description', 'social_post', 'body'] as $f) {
                if (isset($clean[$f])) {
                    $clean[$f] = Str::limit(strip_tags((string) $clean[$f]), $f === 'body' ? 600 : 400, '');
                }
            }
            $content[$loc] = $clean;
        }
        if (isset($json['year'])) {
            $content['year'] = is_numeric($json['year']) ? (int) $json['year'] : null;
        }

        $status = count($domains) < (int) $agent->cfg('min_sources', 2) && $type === 'article' ? 'needs_sources' : 'pending_approval';
        if ($type === 'fact' && ! $verified) {
            $status = 'needs_sources';
        }

        return AiDraft::create([
            'type' => $type, 'ai_topic_id' => $topic?->id, 'ai_run_id' => $run?->id, 'status' => $status, 'content' => $content,
            'sources' => array_values($allowed), 'claims' => $claims, 'related' => $this->matchRelated((array) ($json['related'] ?? [])),
            'confidence' => $confidence, 'uncertain' => $uncertain ? implode("\n", array_unique($uncertain)) : null,
        ]);
    }

    /** Links names the AI mentioned to records in our own archive (no new records are created). */
    private function matchRelated(array $rel): array
    {
        $norm = fn ($s) => Track::makeMatchKey((string) $s, '');
        $out = ['artists' => [], 'albums' => [], 'tracks' => []];
        foreach (array_slice((array) ($rel['artists'] ?? []), 0, 20) as $name) {
            $name = Str::limit(strip_tags((string) $name), 150, '');
            $a = Artist::where('name', $name)->first() ?? Artist::all(['id', 'name', 'slug'])->first(fn ($x) => $norm($x->name) === $norm($name));
            $out['artists'][] = ['name' => $name, 'id' => $a?->id];
        }
        foreach (array_slice((array) ($rel['albums'] ?? []), 0, 20) as $title) {
            $title = Str::limit(strip_tags((string) $title), 150, '');
            $out['albums'][] = ['title' => $title, 'id' => Album::where('title', $title)->value('id')];
        }
        foreach (array_slice((array) ($rel['tracks'] ?? []), 0, 30) as $t) {
            $artist = Str::limit(strip_tags((string) ($t['artist'] ?? '')), 150, '');
            $title = Str::limit(strip_tags((string) ($t['title'] ?? '')), 150, '');
            $out['tracks'][] = ['artist' => $artist, 'title' => $title, 'id' => Track::where('match_key', Track::makeMatchKey($artist, $title))->value('id')];
        }

        return $out;
    }

    private function articleSchema(): array
    {
        $loc = ['type' => 'object', 'additionalProperties' => false, 'required' => ['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'keywords', 'social_post'],
            'properties' => array_fill_keys(['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'social_post'], ['type' => 'string'])
                + ['keywords' => ['type' => 'array', 'items' => ['type' => 'string']]]];

        return ['type' => 'object', 'additionalProperties' => false, 'required' => ['sr', 'en', 'photos', 'claims', 'related', 'confidence', 'uncertain'], 'properties' => [
            'sr' => $loc, 'en' => $loc,
            'photos' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['role', 'subject', 'queries', 'caption_sr', 'caption_en'],
                'properties' => ['role' => ['type' => 'string', 'enum' => ['cover', 'inline']], 'subject' => ['type' => 'string'], 'queries' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'caption_sr' => ['type' => 'string'], 'caption_en' => ['type' => 'string']]]],
            'claims' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['text', 'source_urls'],
                'properties' => ['text' => ['type' => 'string'], 'source_urls' => ['type' => 'array', 'items' => ['type' => 'string']]]]],
            'related' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['artists', 'albums', 'tracks'], 'properties' => [
                'artists' => ['type' => 'array', 'items' => ['type' => 'string']],
                'albums' => ['type' => 'array', 'items' => ['type' => 'string']],
                'tracks' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['artist', 'title'],
                    'properties' => ['artist' => ['type' => 'string'], 'title' => ['type' => 'string']]]],
            ]],
            'confidence' => ['type' => 'integer'],
            'uncertain' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]];
    }
}

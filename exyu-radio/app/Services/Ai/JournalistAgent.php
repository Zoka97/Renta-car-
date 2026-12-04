<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Notifications\AiAgentAlert;
use App\Services\HtmlSanitizer;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * ExYu AI music journalist (2.4.1) – researches, writes and checks articles for ExYu Magazine.
 *
 * Flow of one article:
 *  1. research with web search (only URLs the search really returned count as sources);
 *  2. original Serbian and English text written ONLY from the research notes, with the SEO package
 *     (SEO title, meta description, slug, keywords, category, photo suggestion, alt text, internal links);
 *  3. second pass: the claims are checked again with web search, plus a language review;
 *  4. the article is saved in the CMS as a DRAFT and the quality checks run (ArticleQuality);
 *  5. real photos from licensed sources are added (PhotoFinder, 2.6.0): a cover and 2–4 photos in the text;
 *  6. a person approves it – or, when the owner enabled automatic publishing, it is published
 *     automatically after a delay when every check passes (drafts that fail are discarded after N days).
 */
class JournalistAgent
{
    public const SYSTEM = HistorianAgent::SYSTEM.<<<'TXT'

You are now working as the staff music journalist of EXYU RADIO's online magazine "ExYu Magazine".
- Write original journalism in your own words. Never copy or closely paraphrase sentences from sources; summarise and attribute.
- When a fact cannot be confirmed, either leave it out or say clearly in the text that it is not confirmed ("prema nekim izvorima", "according to some accounts").
- The Serbian and the English text are both written for their own readers: natural, idiomatic language, not a literal translation of each other.
- Photos are found by the system itself, only in licensed collections (the radio's own Media Library, Wikimedia Commons, Creative Commons via Openverse), and every photo is checked before use. You only plan them: what each photo must show and short search terms. Never put image URLs or <img> tags in the text.
TXT;

    public function __construct(private AgentRunner $runner, private HistorianAgent $historian, private HtmlSanitizer $sanitizer, private ArticleQuality $quality) {}

    public function agent(): AiAgent
    {
        return AiAgent::for(AiAgent::JOURNALIST);
    }

    public static function categories(): array
    {
        return config('exyu_ai.journalist_categories');
    }

    // ------------------------------------------------------------------ schedule

    /** The schedule for a day: the first N configured times. */
    public function slots(?AiAgent $agent = null): array
    {
        $agent ??= $this->agent();
        $times = array_values(array_filter((array) $agent->cfg('times'), fn ($t) => preg_match('/^\d{2}:\d{2}$/', (string) $t)));

        return array_slice($times, 0, max(1, min(5, (int) $agent->cfg('articles_per_day', 2))));
    }

    /** Slots of today with the run that served them (or null). */
    public function todaySlots(): array
    {
        $agent = $this->agent();
        $markers = AiRun::where('agent', $agent->key)->where('task', 'slot')->where('created_at', '>=', now()->startOfDay())->pluck('summary')->all();

        return collect($this->slots($agent))->map(fn ($t) => ['time' => $t, 'done' => in_array(now()->format('Y-m-d').' '.$t, $markers, true), 'due' => now()->format('H:i') >= $t])->all();
    }

    /** Called by the scheduler every 5 minutes: writes at most one article per call, for a slot that is due (within 90 minutes). */
    public function runScheduled(): ?string
    {
        $agent = $this->agent();
        if (! $agent->isActive() || ! $agent->cfg('schedule_on', true) || ! module_enabled('ai') || is_staging()) {
            return null;
        }
        foreach ($this->slots($agent) as $time) {
            $at = Carbon::parse(now()->format('Y-m-d').' '.$time);
            $key = $at->format('Y-m-d H:i');
            if (now()->lt($at) || now()->gt($at->copy()->addMinutes(90))) {
                continue;
            }
            if (AiRun::where('agent', $agent->key)->where('task', 'slot')->where('summary', $key)->exists()) {
                continue;
            }
            AiRun::create(['agent' => $agent->key, 'task' => 'slot', 'status' => 'success', 'model' => '', 'summary' => $key]);

            return $this->write($this->nextCategory($agent))->summary;
        }

        return null;
    }

    /** The selected theme with the fewest articles in the last 30 days (simple rotation). */
    public function nextCategory(?AiAgent $agent = null): string
    {
        $agent ??= $this->agent();
        $cats = array_values(array_intersect((array) $agent->cfg('categories'), array_keys(self::categories()))) ?: array_keys(self::categories());
        $counts = AiDraft::agent(AiAgent::JOURNALIST)->where('created_at', '>=', now()->subDays(30))->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category');

        return collect($cats)->sortBy(fn ($c, $i) => ($counts[$c] ?? 0) * 100 + $i)->first();
    }

    // ------------------------------------------------------------------ writing

    public function write(string $category, ?AiTopic $topic = null, ?User $by = null): AiRun
    {
        $agent = $this->agent();
        $category = isset(self::categories()[$category]) ? $category : $this->nextCategory($agent);
        $topic ??= AiTopic::where('status', 'suggested')->where('category', $category)->oldest('id')->first();
        $topic?->update(['status' => 'in_progress']);

        $run = $this->runner->run($agent, 'write_article', function (AiRun $run, callable $call) use ($agent, $category, $topic, $by) {
            $label = self::categories()[$category];
            $covered = AiTopic::latest('id')->limit(250)->pluck('title')
                ->merge(Article::latest('id')->limit(150)->get(['id', 'title'])->map(fn ($a) => (string) $a->t('title', 'sr')))
                ->filter()->unique()->implode("\n- ");
            $focus = match ($category) {
                'on_this_day' => 'The story must be about something that happened on '.now()->format('j F').' (any year) in Yugoslav pop/rock history – a release, concert, festival, birth or founding. The date must be confirmed by sources.',
                'news' => 'This is a NEWS piece: only events, releases, concerts, anniversaries or announcements reported by reliable media in the last 30 days (today is '.now()->toDateString().'). If there is no reliable recent news, say NO_ARTICLE.',
                default => 'Choose a well-documented subject: real artists, albums, songs, festivals, venues or events.',
            };
            $subject = $topic ? "Topic: \"{$topic->title}\". Angle: {$topic->angle}" : "Theme: $label. Pick ONE specific topic yourself.";

            $research = $call(new AiRequest(
                $agent->modelId(), self::SYSTEM,
                "Research a new article for ExYu Magazine.\n$subject\n$focus\n\n"
                ."Use web search and prefer encyclopedias, national libraries and archives, newspapers, music magazines, interviews published by reputable media, official artist/label pages and discographic databases. Avoid social networks, forums and anonymous blogs.\n"
                ."Write research notes in English: a numbered list of verified facts, each with the URL it comes from. Then a section \"UNVERIFIED\" with things you could not confirm.\n"
                .($topic ? '' : "The topic must NOT repeat or rephrase these (already covered or planned):\n- ".($covered ?: '(none)')."\n")
                ."Last line: \"TOPIC: <Serbian headline-style topic>\" – or, if you did not find reliable material, only \"NO_ARTICLE: <reason>\".",
                12000, max(1, min(20, (int) $agent->cfg('max_searches', 8))), null, 'medium',
            ));
            if (preg_match('/NO_ARTICLE:\s*(.+)$/mi', $research->text, $m) && ! preg_match('/^TOPIC:/mi', $research->text)) {
                return 'Nema pouzdanog materijala ('.$label.'): '.Str::limit(trim($m[1]), 200).' – članak nije napisan.';
            }
            $allowed = $this->historian->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor – članak nije napisan.', 'no_sources');
            }
            if (! $topic && preg_match('/^TOPIC:\s*(.+)$/mi', $research->text, $m)) {
                $title = Str::limit(trim(strip_tags($m[1]), " \"„“"), 250, '');
                if ($title === '' || AiTopic::isDuplicate($title)) {
                    return 'Tema „'.$title.'“ je već obrađena ili planirana – preskočeno (bez ponavljanja).';
                }
                $topic = AiTopic::create(['title' => $title, 'topic_key' => AiTopic::keyFor($title), 'category' => $category, 'angle' => $label, 'status' => 'in_progress', 'origin' => 'ai']);
            }

            $cats = Category::where('is_active', true)->orderBy('sort_order')->get();
            $catNames = $cats->map(fn ($c) => (string) $c->t('name', 'sr'))->filter()->values()->all();
            $links = Article::where('status', 'published')->latest('published_at')->limit(60)->get(['id', 'title'])
                ->map(fn ($a) => $a->id.': '.$a->t('title', 'sr'))->implode("\n");

            $compose = $call(new AiRequest(
                $agent->modelId(), self::SYSTEM."\n".WritingStyle::instruction(WritingStyle::of($agent)),
                "Write the ExYu Magazine article".($topic ? " \"{$topic->title}\"" : '')." using ONLY the research notes below.\n\n"
                ."RESEARCH NOTES:\n".Str::limit($research->text, 30000)."\n\nALLOWED SOURCE URLS (use only these, copied exactly):\n".implode("\n", array_keys($allowed))
                ."\n\nRequirements:\n- Serbian (sr, Latin script) and English (en) versions with the same facts, 600–1100 words each. Write the Serbian text first, then write the English text for an international reader – natural English, not a literal translation.\n"
                ."- body_html: <p>, <h2>, <h3>, <ul>, <li>, <strong>, <em> only. No links, no images, no quotations in quotation marks. If something is not confirmed, say so in the text.\n"
                ."- title (max 90), subtitle, excerpt (max 300), seo_title (max 60), seo_description (120–155), slug (lowercase ascii words joined by hyphens, max 70), keywords (3–8), image_alt (describes the suggested photo), social_post (max 280).\n"
                ."- magazine_category: one of the existing categories, or an empty string: ".($catNames ? implode(' | ', $catNames) : '(none)')."\n"
                ."- body_html: 3–5 sections, each starting with an <h2> subheading (photos are placed between sections).\n"
                ."- photos: plan 3–5 real photos, the cover first (role \"cover\", the main subject), then photos for other people, places or events in the text (role \"inline\"). For each: subject (exactly what must be visible, with names and years), queries (1–3 short search terms as used in photo archives, e.g. the artist or band name, \"<band> concert 1981\", \"<venue> <city>\" – names in their original spelling, no long sentences), caption_sr and caption_en (one factual sentence each). No URLs.\n"
                ."- internal_links: IDs (numbers) of up to 4 related published articles from this list, only if really related:\n".($links ?: '(none)')."\n"
                ."- claims: every factual statement (dates, names, places, albums, events) with the source URL(s).\n- related: artists, albums and songs mentioned.\n- confidence: honest 0–100.\n- uncertain: what the editor should double-check.",
                16000, null, $this->schema($catNames), 'medium',
            ));
            $json = $compose->json ?? [];

            $draft = $this->historian->storeDraft('article', $json, $allowed, $agent, $run, $topic);
            $draft->forceFill(['agent' => AiAgent::JOURNALIST, 'category' => $category, 'seo' => $this->seoPackage($json, $cats)])->save();
            $article = $this->createArticle($draft, $by);
            $draft->forceFill(['published_type' => $article->getMorphClass(), 'published_id' => $article->id])->save();
            $topic?->update(['status' => 'drafted', 'article_id' => $article->id]);
            $this->addPhotos($draft, $article, $agent, $call);

            $fc = ['done' => false];
            if ($agent->cfg('fact_check', true)) {
                try {
                    $fc = $this->factCheck($draft, $call, $agent);
                } catch (AiException $e) {
                    if ($e->kind === 'blocked') {
                        throw $e;
                    }
                    $fc = ['done' => false, 'error' => $e->getMessage()];
                }
            }
            $draft->forceFill(['quality' => ['fact_check' => $fc]])->save();
            $this->check($draft);

            AiAgentAlert::send($agent, 'drafts', 'AI novinar: novi članak čeka pregled', $draft->title(), route('admin.ai.journalist.show', $draft), 'ai.review');

            return 'Članak #'.$article->id.' sačuvan kao nacrt ('.$label.', '.$draft->confidence.'% pouzdanost, kontrola: '.($draft->qualityState() ?? '—').').';
        }, $topic, $by);

        if ($run->status !== 'success' && $topic && $topic->status === 'in_progress') {
            $topic->update(['status' => 'suggested']);
        }

        return $run;
    }

    /** Real photos from licensed sources (never a wrong photo: without a match the article keeps the category graphic). */
    private function addPhotos(AiDraft $draft, Article $article, AiAgent $agent, callable $call): void
    {
        $seo = (array) $draft->seo;
        if (! $agent->cfg('photos', true) || empty($seo['photo_plan']) || ! PhotoFinder::enabledSources()) {
            return;
        }
        try {
            $finder = app(PhotoFinder::class);
            $chosen = $finder->illustrate($seo['photo_plan'], $agent, $call, max(1, min(5, (int) $agent->cfg('photos_max', 4))));
            if ($chosen) {
                $finder->applyToArticle($article, $chosen);
            }
            $seo['photos'] = $chosen;
        } catch (AiException $e) {
            if ($e->kind === 'blocked') {
                throw $e;
            }
            $seo['photos_error'] = Str::limit($e->getMessage(), 200);
        } catch (\Throwable $e) {
            report($e);
            $seo['photos_error'] = Str::limit($e->getMessage(), 200);
        }
        $draft->forceFill(['seo' => $seo])->save();
    }

    /** Second pass: claims re-checked with web search + language review of both versions. */
    public function factCheck(AiDraft $draft, callable $call, AiAgent $agent): array
    {
        $claims = collect((array) $draft->claims)->values()->map(fn ($c, $i) => ($i + 1).'. '.$c['text'].' ['.implode(' ', $c['sources']).']')->implode("\n");
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['claims', 'language'], 'properties' => [
            'claims' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['index', 'status', 'note'],
                'properties' => ['index' => ['type' => 'integer'], 'status' => ['type' => 'string', 'enum' => ['confirmed', 'contradicted', 'unclear']], 'note' => ['type' => 'string']]]],
            'language' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['sr', 'en'], 'properties' => [
                'sr' => ['type' => 'array', 'items' => ['type' => 'string']], 'en' => ['type' => 'array', 'items' => ['type' => 'string']]]],
        ]];
        $res = $call(new AiRequest($agent->modelId(),
            'You are a strict fact-checker and copy editor. You never invent corrections; if you cannot confirm or refute a claim, mark it "unclear".',
            "Check each claim (dates, names, places, titles) with web search. Mark confirmed, contradicted (say what the reliable source says) or unclear.\n\nCLAIMS:\n".Str::limit($claims, 12000)
            ."\n\nThen list real spelling, grammar or style errors (max 6 per language, quote the wrong phrase and the fix). Serbian must be in Latin script; English must sound natural.\n\nSERBIAN TEXT:\n".Str::limit(strip_tags($draft->c('sr', 'body_html')), 12000)
            ."\n\nENGLISH TEXT:\n".Str::limit(strip_tags($draft->c('en', 'body_html')), 12000),
            8000, 3, $schema, 'medium'));
        $list = collect((array) $draft->claims)->values();
        $out = [];
        foreach ((array) ($res->json['claims'] ?? []) as $c) {
            $i = (int) ($c['index'] ?? 0) - 1;
            if (isset($list[$i])) {
                $out[] = ['text' => $list[$i]['text'], 'status' => in_array($c['status'] ?? '', ['confirmed', 'contradicted', 'unclear'], true) ? $c['status'] : 'unclear', 'note' => Str::limit(strip_tags((string) ($c['note'] ?? '')), 300, '')];
            }
        }
        $lang = [];
        foreach (['sr', 'en'] as $l) {
            $lang[$l] = array_map(fn ($x) => Str::limit(strip_tags((string) $x), 200, ''), array_slice((array) data_get($res->json, "language.$l", []), 0, 6));
        }

        return ['done' => true, 'claims' => $out, 'language' => $lang, 'at' => now()->toIso8601String()];
    }

    private function seoPackage(array $json, $cats): array
    {
        $out = [];
        foreach (['sr', 'en'] as $loc) {
            $c = (array) ($json[$loc] ?? []);
            $out[$loc] = [
                'slug' => Str::limit(Str::slug((string) ($c['slug'] ?? '') ?: (string) ($c['title'] ?? '')), 80, ''),
                'keywords' => array_values(array_slice(array_filter(array_map(fn ($k) => Str::limit(trim(strip_tags((string) $k)), 60, ''), (array) ($c['keywords'] ?? []))), 0, 8)),
                'image_alt' => Str::limit(strip_tags((string) ($c['image_alt'] ?? '')), 200, ''),
            ];
        }
        $name = trim((string) ($json['magazine_category'] ?? ''));
        $cat = $name !== '' ? $cats->first(fn ($c) => mb_strtolower((string) $c->t('name', 'sr')) === mb_strtolower($name)) : null;
        $out['category_id'] = $cat?->id;
        $out['category_name'] = $name;
        $out['photo_plan'] = array_values(array_map(fn ($p) => [
            'role' => ($p['role'] ?? '') === 'cover' ? 'cover' : 'inline', 'subject' => Str::limit(strip_tags((string) ($p['subject'] ?? '')), 300, ''),
            'queries' => array_values(array_slice(array_map(fn ($q) => Str::limit(strip_tags((string) $q), 80, ''), (array) ($p['queries'] ?? [])), 0, 3)),
            'caption_sr' => Str::limit(strip_tags((string) ($p['caption_sr'] ?? '')), 250, ''), 'caption_en' => Str::limit(strip_tags((string) ($p['caption_en'] ?? '')), 250, ''),
        ], array_slice((array) ($json['photos'] ?? []), 0, 6)));
        $out['internal_links'] = Article::whereIn('id', array_slice(array_filter(array_map('intval', (array) ($json['internal_links'] ?? []))), 0, 4))->where('status', 'published')->pluck('id')->all();

        return $out;
    }

    /** Saves the draft as an article DRAFT in the CMS (never published here). */
    private function createArticle(AiDraft $draft, ?User $by): Article
    {
        $agent = $this->agent();
        $seo = (array) $draft->seo;
        $linked = Article::whereIn('id', (array) ($seo['internal_links'] ?? []))->get();
        $title = $body = $excerpt = $slug = $tstatus = $seoData = [];
        foreach (['sr', 'en'] as $loc) {
            $c = (array) data_get($draft->content, $loc, []);
            if (empty($c['title'])) {
                continue;
            }
            $title[$loc] = $c['title'];
            $base = ($seo[$loc]['slug'] ?? '') ?: Str::slug($c['title']);
            $slug[$loc] = $this->uniqueSlug($base, $loc);
            $excerpt[$loc] = $c['excerpt'] ?? '';
            $more = $linked->filter(fn ($a) => $a->t('slug', $loc))->map(fn ($a) => '<li><a href="'.e($a->url($loc)).'">'.e($a->t('title', $loc)).'</a></li>')->implode('');
            $body[$loc] = $this->sanitizer->clean(($c['body_html'] ?? '')
                .($more ? '<h3>'.($loc === 'sr' ? 'Pročitajte i' : 'Read also').'</h3><ul>'.$more.'</ul>' : '')
                .$this->sourcesHtml($draft, $loc));
            $tstatus[$loc] = 'draft';
            $seoData[$loc] = ['title' => Str::limit($c['seo_title'] ?? '', 70, ''), 'description' => Str::limit($c['seo_description'] ?? '', 170, ''), 'focus_keyword' => $seo[$loc]['keywords'][0] ?? null];
        }
        $author = $by?->id ?? User::where('is_owner', true)->value('id') ?? User::orderBy('id')->value('id');
        $article = Article::create([
            'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'body' => $body, 'author_id' => $author,
            'status' => 'draft', 'published_at' => null, 'translation_status' => $tstatus,
        ]);
        $article->saveSeo($seoData);
        $catId = $agent->cfg('magazine_category_id') ?: ($seo['category_id'] ?? null);
        if ($catId && Category::whereKey($catId)->exists()) {
            $article->categories()->sync([(int) $catId]);
        }
        Audit::log('ai_article_drafted', $article, sr_text('AI novinar je sačuvao nacrt članka #:id', ['id' => $article->id]));

        return $article;
    }

    private function uniqueSlug(string $base, string $loc): string
    {
        $base = Str::limit(Str::slug($base) ?: 'clanak', 80, '');
        $slug = $base;
        for ($i = 2; Article::withTrashed()->where("slug->$loc", $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function sourcesHtml(AiDraft $draft, string $loc): string
    {
        return self::sourcesList((array) ($draft->sources ?? []), $loc);
    }

    /** Sources as short links ("Discogs ↗") – long URLs are never printed in the text (they broke the mobile layout). */
    public static function sourcesList(array $sources, string $loc): string
    {
        $items = collect($sources)->filter(fn ($s) => ! empty($s['used']) && ! empty($s['url']))->map(function ($s) {
            $host = preg_replace('#^www\.#', '', (string) parse_url($s['url'], PHP_URL_HOST));
            $title = Str::limit(trim(strip_tags((string) ($s['title'] ?? ''))), 90);

            return '<li><a href="'.e($s['url']).'" rel="noopener nofollow" target="_blank">'.e($title !== '' ? $title : $host).'</a>'
                .($title !== '' ? ' <span class="exyu-source-host">'.e($host).'</span>' : '').'</li>';
        });

        return $items->isEmpty() ? '' : '<h3>'.($loc === 'sr' ? 'Izvori' : 'Sources').'</h3><ul class="exyu-sources">'.$items->implode('').'</ul>';
    }

    // ------------------------------------------------------------------ quality and review

    public function check(AiDraft $draft): AiDraft
    {
        $report = $this->quality->run($draft, $this->agent());
        $draft->forceFill(['quality' => $report, 'checked_at' => now()])->save();

        return $draft;
    }

    /** A person publishes the article. Failing checks block publishing unless the editor explicitly overrides them. */
    public function approve(AiDraft $draft, User $user, bool $override = false): Article
    {
        if (in_array($draft->status, ['published', 'rejected'], true)) {
            throw new \RuntimeException(__('Članak je već obrađen.'));
        }
        $article = $draft->article();
        if (! $article || $article->trashed()) {
            throw new \RuntimeException(__('Članak u CMS-u ne postoji (obrisan je).'));
        }
        $this->check($draft);
        if ($draft->qualityState() === 'fail' && ! $override) {
            throw new \RuntimeException(__('Kontrola kvaliteta nije prošla. Ispravite članak ili potvrdite objavljivanje uprkos upozorenjima.'));
        }
        $this->publish($article);
        $draft->forceFill(['status' => 'published', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $override && $draft->qualityState() === 'fail' ? 'Objavljeno uprkos neuspešnoj kontroli kvaliteta.' : null])->save();
        $draft->topic?->update(['status' => 'used', 'article_id' => $article->id, 'used_at' => now()]);
        Audit::log('ai_article_published', $article, sr_text('AI članak #:id objavljen (odobrio urednik):override', ['id' => $article->id, 'override' => $override && $draft->qualityState() === 'fail' ? sr_text(' uprkos kontroli kvaliteta') : '']));

        return $article;
    }

    public function reject(AiDraft $draft, User $user, ?string $note = null): void
    {
        if (in_array($draft->status, ['published', 'rejected'], true)) {
            throw new \RuntimeException(__('Članak je već obrađen.'));
        }
        $article = $draft->article();
        if ($article && $article->status !== 'published' && ! $article->trashed()) {
            $article->delete(); // to the trash – can be restored
        }
        $draft->forceFill(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note ? Str::limit($note, 490) : null])->save();
        $draft->topic?->update(['status' => 'rejected']);
        Audit::log('ai_article_rejected', $draft, sr_text('AI članak (nacrt #:id) odbijen', ['id' => $draft->id]));
    }

    private function publish(Article $article): void
    {
        $status = (array) $article->translation_status;
        foreach (array_keys((array) $article->title) as $loc) {
            $status[$loc] = 'published';
        }
        $article->forceFill(['status' => 'published', 'published_at' => now(), 'translation_status' => $status])->save();
    }

    // ------------------------------------------------------------------ automatic publishing

    /** Why automatic publishing cannot be switched on by this user (null = it can). */
    public function autoPublishBlocker(User $user): ?string
    {
        if (! $user->isSuperAdmin()) {
            return __('Automatsko objavljivanje može da uključi samo Super Admin.');
        }
        if ($user->isOwner()) {
            return null; // 2.6.0: the owner decides alone – the quality checks still apply to every article
        }
        $reviewed = AiDraft::agent(AiAgent::JOURNALIST)->whereNotNull('reviewed_by')->whereIn('status', ['published', 'rejected'])->count();
        if ($reviewed < 3) {
            return __('Prvo ručno pregledajte bar 3 članka AI novinara (pregledano: :n).', ['n' => $reviewed]);
        }

        return null;
    }

    /** Publishes drafts that waited the configured delay and pass every quality check. Returns the number published. */
    public function autoPublishTick(): int
    {
        $agent = $this->agent();
        if (! $agent->cfg('auto_publish', false) || ! $agent->is_enabled || $agent->killed_at || ! module_enabled('ai') || is_staging()) {
            return 0;
        }
        $this->discardFailed($agent);
        $limit = max(1, min(5, (int) $agent->cfg('articles_per_day', 2)));
        $today = AiDraft::agent(AiAgent::JOURNALIST)->where('status', 'published')->whereNull('reviewed_by')->where('reviewed_at', '>=', now()->startOfDay())->count();
        $n = 0;
        $due = AiDraft::agent(AiAgent::JOURNALIST)->where('status', 'pending_approval')
            ->where('created_at', '<=', now()->subHours(max(0, (int) $agent->cfg('auto_publish_delay_hours', 3))))->oldest('id')->limit(10)->get();
        foreach ($due as $draft) {
            if ($today + $n >= $limit) {
                break;
            }
            $article = $draft->article();
            if (! $article || $article->trashed() || $article->status !== 'draft' || $draft->confidence < (int) $agent->cfg('min_confidence', 85)) {
                continue;
            }
            $this->check($draft);
            if (! ArticleQuality::readyForAutoPublish((array) $draft->quality, (bool) $agent->cfg('auto_publish_without_photo', false))) {
                continue;
            }
            $this->publish($article);
            $draft->forceFill(['status' => 'published', 'reviewed_at' => now(), 'review_note' => 'Automatski objavljeno po pravilima vlasnika.'])->save();
            $draft->topic?->update(['status' => 'used', 'used_at' => now()]);
            Audit::log('ai_auto_published', $article, sr_text('AI članak #:id automatski objavljen (prošao sve provere kvaliteta)', ['id' => $article->id]));
            $n++;
        }

        return $n;
    }

    /** With automatic publishing on: drafts that still do not pass the checks after N days go to the trash (no manual cleanup). */
    public function discardFailed(?AiAgent $agent = null): int
    {
        $agent ??= $this->agent();
        $days = (int) $agent->cfg('discard_failed_after_days', 7);
        if (! $agent->cfg('auto_publish', false) || $days <= 0) {
            return 0;
        }
        $n = 0;
        AiDraft::agent(AiAgent::JOURNALIST)->whereIn('status', ['pending_approval', 'needs_sources'])->where('created_at', '<=', now()->subDays($days))
            ->oldest('id')->limit(20)->get()->each(function (AiDraft $draft) use (&$n) {
                $article = $draft->article();
                if ($article && $article->status !== 'published' && ! $article->trashed()) {
                    $article->delete();
                }
                $draft->forceFill(['status' => 'rejected', 'reviewed_at' => now(), 'review_note' => 'Automatski odbačeno: članak nije prošao kontrolu kvaliteta u zadatom roku.'])->save();
                $draft->topic?->update(['status' => 'rejected']);
                Audit::log('ai_article_discarded', $draft, sr_text('AI članak (nacrt #:id) automatski odbačen – nije prošao kontrolu kvaliteta', ['id' => $draft->id]));
                $n++;
            });

        return $n;
    }

    private function schema(array $catNames): array
    {
        $loc = ['type' => 'object', 'additionalProperties' => false,
            'required' => ['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'slug', 'keywords', 'image_alt', 'social_post'],
            'properties' => array_fill_keys(['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'slug', 'image_alt', 'social_post'], ['type' => 'string'])
                + ['keywords' => ['type' => 'array', 'items' => ['type' => 'string']]]];

        return ['type' => 'object', 'additionalProperties' => false,
            'required' => ['sr', 'en', 'magazine_category', 'photos', 'internal_links', 'claims', 'related', 'confidence', 'uncertain'], 'properties' => [
                'sr' => $loc, 'en' => $loc,
                'magazine_category' => $catNames ? ['type' => 'string', 'enum' => array_merge([''], $catNames)] : ['type' => 'string'],
                'photos' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['role', 'subject', 'queries', 'caption_sr', 'caption_en'],
                    'properties' => ['role' => ['type' => 'string', 'enum' => ['cover', 'inline']], 'subject' => ['type' => 'string'], 'queries' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'caption_sr' => ['type' => 'string'], 'caption_en' => ['type' => 'string']]]],
                'internal_links' => ['type' => 'array', 'items' => ['type' => 'integer']],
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

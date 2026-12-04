<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\Category;
use App\Models\HistoricalEvent;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\User;
use App\Models\VideoEmbed;
use App\Notifications\AiAgentAlert;
use App\Services\HtmlSanitizer;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Ex-Yu Muzičke Zanimljivosti" (2.7.0) – a daily agent that finds verified stories from the ex-Yu music scene:
 * on this day, birthdays, anniversaries, concerts, song stories, little-known facts, collaborations, news …
 *
 * One story:
 *  1. candidates from our own encyclopedia (birthdays, anniversaries, events of the day) + web search;
 *  2. a topic that was NOT published before (topic registry + duplicate checks);
 *  3. research with web search – only URLs the search returned are sources; "NO_ITEM" when nothing reliable exists
 *     (the daily number is a maximum, never a quota – no story is invented to fill it);
 *  4. original Serbian (and English) text, title, subtitle, intro, SEO title, meta description, keywords;
 *  5. a second fact check, quality checks, media rights check;
 *  6. real photos only from licensed sources (PhotoFinder); photos with unclear rights are stored as LINKS only;
 *  7. official video embeds checked via oEmbed (never downloaded);
 *  8. artists linked with the encyclopedia; missing ones become draft encyclopedia entries;
 *  9. saved as a CMS draft that waits for an editor (default) – optional automatic mode only after every check.
 */
class TriviaAgent
{
    public const SYSTEM = HistorianAgent::SYSTEM.<<<'TXT'

You are now writing "Ex-Yu Muzičke Zanimljivosti" – short, lively, verified stories about the music of Yugoslavia and the ex-Yu countries (Serbia, Croatia, Bosnia and Herzegovina, Slovenia, Montenegro, North Macedonia), from the beginnings to today with focus on 1950–2000.
- Every date, name, place, title and number must come from your sources. Never invent quotes or statements – if an interview is mentioned, paraphrase and name the medium.
- Natural, warm Serbian (Latin script) like a good music journalist – no generic AI phrases ("u svetu muzike", "nezaboravno putovanje", "ostavio je neizbrisiv trag" …), no clichés, no empty superlatives.
- Original text: never copy sentences from sources.
- Photos and videos are checked by the system; you only propose them. Never put image URLs or <img> tags in the text.
TXT;

    /** Topics whose subject depends on today's date. */
    public const DATED = ['on_this_day', 'birthdays', 'remembrance', 'anniversaries'];

    public function __construct(
        private AgentRunner $runner,
        private HistorianAgent $historian,
        private JournalistAgent $journalist,
        private EncyclopediaCurator $curator,
        private VideoEmbeds $videos,
        private HtmlSanitizer $sanitizer,
        private ArticleQuality $quality,
    ) {}

    public function agent(): AiAgent
    {
        return AiAgent::for(AiAgent::TRIVIA);
    }

    public static function topics(): array
    {
        return config('exyu_ai.trivia_topics');
    }

    // ------------------------------------------------------------------ schedule

    public function slots(?AiAgent $agent = null): array
    {
        $agent ??= $this->agent();
        $times = array_values(array_filter((array) $agent->cfg('times'), fn ($t) => preg_match('/^\d{2}:\d{2}$/', (string) $t)));

        return array_slice($times, 0, max(1, min(3, (int) $agent->cfg('items_per_day', 2))));
    }

    public function todaySlots(): array
    {
        $agent = $this->agent();
        $markers = AiRun::where('agent', $agent->key)->where('task', 'slot')->where('created_at', '>=', now()->startOfDay())->pluck('summary')->all();

        return collect($this->slots($agent))->map(fn ($t) => ['time' => $t, 'done' => in_array(now()->format('Y-m-d').' '.$t, $markers, true), 'due' => now()->format('H:i') >= $t])->all();
    }

    /**
     * Called every 5 minutes. At most one story per call, for a slot that is due (within 90 minutes).
     * A slot whose run failed (not blocked) is retried once after 20 minutes.
     */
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
            $markers = AiRun::where('agent', $agent->key)->where('task', 'slot')->where('summary', 'like', $key.'%')->latest('id')->get();
            if ($markers->isNotEmpty()) {
                $last = $markers->first();
                $retry = $markers->count() === 1 && $last->created_at->lt(now()->subMinutes(20))
                    && AiRun::where('agent', $agent->key)->where('task', 'write_story')->where('created_at', '>=', $last->created_at)->latest('id')->value('status') === 'failed';
                if (! $retry) {
                    continue;
                }
            }
            AiRun::create(['agent' => $agent->key, 'task' => 'slot', 'status' => 'success', 'model' => '', 'summary' => $key.($markers->isNotEmpty() ? ' (ponovni pokušaj)' : '')]);
            $run = $this->write($this->nextTopic($agent));

            return $run?->summary ?? $run?->error;
        }

        return null;
    }

    /** Date-bound topics first when our encyclopedia has something for today; otherwise the least used topic. */
    public function nextTopic(?AiAgent $agent = null): string
    {
        $agent ??= $this->agent();
        $topics = array_values(array_intersect((array) $agent->cfg('topics'), array_keys(self::topics()))) ?: array_keys(self::topics());
        $counts = AiDraft::agent(AiAgent::TRIVIA)->where('created_at', '>=', now()->subDays(30))->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category');
        $today = AiDraft::agent(AiAgent::TRIVIA)->where('created_at', '>=', now()->startOfDay())->pluck('category')->all();
        $hints = $this->hints();
        foreach (['birthdays' => 'birthdays', 'remembrance' => 'remembrance', 'on_this_day' => 'events', 'anniversaries' => 'anniversaries'] as $topic => $h) {
            if (in_array($topic, $topics, true) && ! empty($hints[$h]) && ! in_array($topic, $today, true)) {
                return $topic;
            }
        }

        return collect($topics)->reject(fn ($t) => in_array($t, $today, true))->sortBy(fn ($t, $i) => ($counts[$t] ?? 0) * 100 + $i)->first() ?? $topics[0];
    }

    /** What our own encyclopedia knows about today (a starting point – every fact is still verified with sources). */
    public function hints(?Carbon $day = null): array
    {
        $day ??= now();
        $md = fn (string $col) => fn ($q) => DB::getDriverName() === 'sqlite'
            ? $q->whereRaw("strftime('%m-%d', $col) = ?", [$day->format('m-d')])
            : $q->whereMonth($col, $day->month)->whereDay($col, $day->day);
        $y = (int) $day->year;
        $round = fn ($q, string $col) => $q->whereNotNull($col)->where($col, '<', $y)->whereRaw("($y - $col) % 5 = 0");

        return [
            'birthdays' => Artist::whereNotNull('birth_date')->where($md('birth_date'))->limit(10)->get(['id', 'name', 'birth_date'])->map(fn ($a) => $a->name.' (rođen/a '.$a->birth_date->format('d.m.Y').')')->all(),
            'remembrance' => Artist::whereNotNull('death_date')->where($md('death_date'))->limit(10)->get(['id', 'name', 'death_date'])->map(fn ($a) => $a->name.' (preminuo/la '.$a->death_date->format('d.m.Y').')')->all(),
            'events' => HistoricalEvent::where('is_published', true)->where('event_month', $day->month)->where('event_day', $day->day)->limit(10)->get()->map(fn ($e) => $e->event_year.': '.$e->t('title', 'sr'))->all(),
            'anniversaries' => array_merge(
                $round(Artist::where('kind', 'band'), 'active_from')->whereRaw("($y - active_from) >= 10")->limit(8)->get(['name', 'active_from'])->map(fn ($a) => $a->name.' – osnovani '.$a->active_from.'. ('.($y - $a->active_from).' godina)')->all(),
                $round(Album::with('artist:id,name'), 'release_year')->whereRaw("($y - release_year) >= 10")->limit(8)->get(['id', 'title', 'release_year', 'artist_id'])->map(fn ($a) => $a->title.' – '.$a->artist?->name.' ('.$a->release_year.', '.($y - $a->release_year).' godina)')->all(),
            ),
        ];
    }

    // ------------------------------------------------------------------ writing

    public function write(string $topicKey, ?User $by = null): ?AiRun
    {
        $agent = $this->agent();
        $topicKey = isset(self::topics()[$topicKey]) ? $topicKey : $this->nextTopic($agent);
        $lock = Cache::lock('ai-trivia-write', 900);
        if (! $lock->get()) {
            return AiRun::create(['agent' => $agent->key, 'task' => 'write_story', 'status' => 'skipped', 'model' => '', 'summary' => 'Druga zanimljivost se upravo piše – preskočeno (bez dvostrukog pokretanja).']);
        }
        try {
            return $this->writeLocked($agent, $topicKey, $by);
        } finally {
            $lock->release();
        }
    }

    private function writeLocked(AiAgent $agent, string $topicKey, ?User $by): AiRun
    {
        $topic = null;
        $run = $this->runner->run($agent, 'write_story', function (AiRun $run, callable $call) use ($agent, $topicKey, $by, &$topic) {
            $label = self::topics()[$topicKey];
            $hints = $this->hints();
            $covered = AiTopic::latest('id')->limit(300)->pluck('title')
                ->merge(Article::latest('id')->limit(200)->get(['id', 'title'])->map(fn ($a) => (string) $a->t('title', 'sr')))->filter()->unique()->implode("\n- ");
            $today = now()->locale('sr_Latn')->translatedFormat('j. F');
            $focus = match ($topicKey) {
                'on_this_day' => "Something that happened on $today (any year): a release, concert, festival, founding, award, TV show. The exact date must be confirmed by sources.",
                'birthdays' => "A musician (singer, instrumentalist, composer, lyricist, producer) born on $today. The birth date must be confirmed by two sources.",
                'remembrance' => "A musician who died on $today – a respectful remembrance of their work. The date must be confirmed by two sources.",
                'anniversaries' => 'A round anniversary THIS YEAR ('.now()->year.') – the founding of a band, the release of an album or a song (10, 20, 25, 30, 40, 50 … years).',
                'news' => 'A NEWS story: releases, concerts, tours, reissues, awards or anniversaries reported by reliable media in the last 30 days (today is '.now()->toDateString().'). If there is nothing reliable, answer NO_ITEM.',
                default => "Theme: $label. Choose one concrete, well-documented story.",
            };
            $own = collect(['Rođendani' => $hints['birthdays'], 'Godišnjice smrti' => $hints['remembrance'], 'Događaji na današnji dan' => $hints['events'], 'Okrugle godišnjice' => $hints['anniversaries']])
                ->filter()->map(fn ($v, $k) => "$k: ".implode('; ', $v))->implode("\n");

            $research = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "Find ONE story for \"Ex-Yu Muzičke Zanimljivosti\".\nType: $label.\n$focus\n"
                .($own ? "Our encyclopedia lists these for today (starting points – verify them with sources, they may be incomplete):\n$own\n" : '')
                ."Search the web: encyclopedias, national libraries and archives, newspapers and music magazines, interviews published by reputable media, official artist/label pages, discographic databases. Avoid social networks, forums and anonymous blogs.\n"
                ."Also look for: real archive photos (Wikimedia Commons, museums, archives) and an OFFICIAL video (the artist's or label's YouTube channel, a TV archive) related to the story – give their URLs.\n"
                ."Research notes in English: numbered facts, each with its URL; then \"UNVERIFIED\" with what you could not confirm.\n"
                ."It must NOT repeat or rephrase these published or planned topics:\n- ".($covered ?: '(none)')."\n"
                .'Last line: "TOPIC: <Serbian headline-style topic>" – or, when you found nothing reliable and new, only "NO_ITEM: <reason>".',
                12000, max(1, min(20, (int) $agent->cfg('max_searches', 8))), null, 'medium'));
            if (preg_match('/NO_ITEM:\s*(.+)$/mi', $research->text, $m) && ! preg_match('/^TOPIC:/mi', $research->text)) {
                return 'Nema pouzdanog i novog materijala ('.$label.'): '.Str::limit(trim($m[1]), 200).' – zanimljivost nije napisana.';
            }
            $allowed = $this->historian->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor – zanimljivost nije napisana.', 'no_sources');
            }
            if (preg_match('/^TOPIC:\s*(.+)$/mi', $research->text, $m)) {
                $title = Str::limit(trim(strip_tags($m[1]), " \"„“"), 250, '');
                if ($title === '' || AiTopic::isDuplicate($title)) {
                    return 'Tema „'.$title.'“ je već obrađena – preskočeno (bez ponavljanja).';
                }
                $topic = AiTopic::create(['title' => $title, 'topic_key' => AiTopic::keyFor($title), 'category' => $topicKey, 'angle' => $label, 'status' => 'in_progress', 'origin' => 'ai']);
            }
            $cats = Category::where('is_active', true)->orderBy('sort_order')->get();
            $links = Article::where('status', 'published')->latest('published_at')->limit(60)->get(['id', 'title'])->map(fn ($a) => $a->id.': '.$a->t('title', 'sr'))->implode("\n");

            $compose = $call(new AiRequest($agent->modelId(), self::SYSTEM."\n".WritingStyle::instruction(WritingStyle::of($agent)),
                'Write the story'.($topic ? " \"{$topic->title}\"" : '').' using ONLY the research notes below.'."\n\nRESEARCH NOTES:\n".Str::limit($research->text, 30000)
                ."\n\nALLOWED SOURCE URLS (copy exactly; also the only allowed URLs for videos):\n".implode("\n", array_keys($allowed))
                ."\n\nRequirements:\n- sr (Serbian, Latin script) and en (English for international readers, not a literal translation), 350–700 words each.\n"
                ."- title (max 90), subtitle (one sentence), excerpt = the intro (max 300), body_html with <p>, <h2>, <h3>, <ul>, <li>, <strong>, <em> only: the story, then context and details (2–4 <h2> sections). No links, no images, no text in quotation marks presented as a quote.\n"
                ."- seo_title (max 60), seo_description (120–155), slug (ascii, hyphens, max 70), keywords (3–8, the first is the focus keyword), image_alt, social_post (max 280).\n"
                ."- photos: 1–3 real photos (the first is the cover): subject (exactly what must be visible), queries (1–3 short archive search terms, names in original spelling), caption_sr, caption_en. No URLs.\n"
                ."- videos: 0–2 videos from the allowed URLs (YouTube/Vimeo) that really show this artist/performance – official channels first. Empty when there is none.\n"
                ."- entities: every artist (band or person) and album the story is about: name, type (artist or album), artist (the performer, for albums), kind (band/solo, artists), country, year_from, summary_sr (one sentence), source_urls.\n"
                ."- internal_links: IDs of up to 3 related published articles from this list, only if really related:\n".($links ?: '(none)')."\n"
                ."- claims: every factual statement with its source URL(s). confidence: honest 0–100. uncertain: what the editor should double-check.",
                14000, null, $this->schema(), 'medium'));
            $json = (array) ($compose->json ?? []);

            $draft = $this->historian->storeDraft('article', $json, $allowed, $agent, $run, $topic);
            $seo = $this->seoPackage($json, $cats);
            $draft->forceFill(['agent' => AiAgent::TRIVIA, 'category' => $topicKey, 'seo' => $seo])->save();
            $article = $this->createArticle($draft, $by);
            $draft->forceFill(['published_type' => $article->getMorphClass(), 'published_id' => $article->id])->save();
            $topic?->update(['status' => 'drafted', 'article_id' => $article->id]);

            $linked = $agent->cfg('link_encyclopedia', true) ? $this->linkEntities($draft, $article, (array) ($json['entities'] ?? []), $allowed, $agent, $run) : ['artists' => [], 'suggested' => 0];
            $this->addPhotos($draft, $article, $agent, $call, $linked['artists'][0] ?? null);
            $this->addVideos($draft, $article, (array) ($json['videos'] ?? []), $allowed, $agent, $linked['artists']);

            $fc = ['done' => false];
            if ($agent->cfg('fact_check', true)) {
                try {
                    $fc = $this->journalist->factCheck($draft, $call, $agent);
                } catch (AiException $e) {
                    if ($e->kind === 'blocked') {
                        throw $e;
                    }
                    $fc = ['done' => false, 'error' => $e->getMessage()];
                }
            }
            $draft->forceFill(['quality' => ['fact_check' => $fc]])->save();
            $this->check($draft);

            AiAgentAlert::send($agent, 'drafts', 'Ex-Yu Muzičke Zanimljivosti: nova priča čeka pregled', $draft->title(), route('admin.ai.trivia.show', $draft), 'ai.review');

            return 'Zanimljivost #'.$article->id.' sačuvana kao nacrt ('.$label.', '.$draft->confidence.'% pouzdanost, kontrola: '.($draft->qualityState() ?? '—')
                .', povezano izvođača: '.count($linked['artists']).', predloga za enciklopediju: '.$linked['suggested'].').';
        }, null, $by);

        if ($run->status !== 'success' && $topic && $topic->status === 'in_progress') {
            $topic->update(['status' => 'suggested']);
        }

        return $run;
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
        $out['photo_plan'] = array_values(array_map(fn ($p) => [
            'role' => ($p['role'] ?? '') === 'cover' ? 'cover' : 'inline', 'subject' => Str::limit(strip_tags((string) ($p['subject'] ?? '')), 300, ''),
            'queries' => array_values(array_slice(array_map(fn ($q) => Str::limit(strip_tags((string) $q), 80, ''), (array) ($p['queries'] ?? [])), 0, 3)),
            'caption_sr' => Str::limit(strip_tags((string) ($p['caption_sr'] ?? '')), 250, ''), 'caption_en' => Str::limit(strip_tags((string) ($p['caption_en'] ?? '')), 250, ''),
        ], array_slice((array) ($json['photos'] ?? []), 0, 4)));
        $out['internal_links'] = Article::whereIn('id', array_slice(array_filter(array_map('intval', (array) ($json['internal_links'] ?? []))), 0, 3))->where('status', 'published')->pluck('id')->all();

        return $out;
    }

    /** CMS draft (never published here). */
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
                .JournalistAgent::sourcesList((array) ($draft->sources ?? []), $loc));
            $tstatus[$loc] = 'draft';
            $seoData[$loc] = ['title' => Str::limit($c['seo_title'] ?? '', 70, ''), 'description' => Str::limit($c['seo_description'] ?? '', 170, ''), 'focus_keyword' => $seo[$loc]['keywords'][0] ?? null];
        }
        $author = $by?->id ?? User::where('is_owner', true)->value('id') ?? User::orderBy('id')->value('id');
        $article = Article::create(['title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'body' => $body, 'author_id' => $author,
            'status' => 'draft', 'published_at' => null, 'translation_status' => $tstatus]);
        $article->saveSeo($seoData);
        $catId = $agent->cfg('magazine_category_id') ?: Category::where('is_active', true)->get()->first(fn ($c) => Str::contains(Str::lower(Str::ascii((string) $c->t('name', 'sr'))), ['zanimljiv', 'trivia']))?->id;
        if ($catId && Category::whereKey($catId)->exists()) {
            $article->categories()->sync([(int) $catId]);
        }
        Audit::log('ai_article_drafted', $article, sr_text('Ex-Yu Muzičke Zanimljivosti: sačuvan nacrt #:id', ['id' => $article->id]));

        return $article;
    }

    private function uniqueSlug(string $base, string $loc): string
    {
        $base = Str::limit(Str::slug($base) ?: 'zanimljivost', 80, '');
        $slug = $base;
        for ($i = 2; Article::withTrashed()->where("slug->$loc", $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Links the story with encyclopedia entries; missing artists/albums become "new entry" suggestions (drafts for an editor). */
    public function linkEntities(AiDraft $draft, Article $article, array $entities, array $allowed, AiAgent $agent, ?AiRun $run): array
    {
        $artists = [];
        $suggested = 0;
        foreach (array_slice($entities, 0, 12) as $e) {
            $type = ($e['type'] ?? '') === 'album' ? 'album' : 'artist';
            $name = Str::limit(trim(strip_tags((string) ($e['name'] ?? ''))), 150, '');
            if ($name === '') {
                continue;
            }
            $artistFor = $type === 'album' && ! empty($e['artist']) ? $this->curator->findByName('artist', (string) $e['artist']) : null;
            $found = $this->curator->findByName($type, $name, $artistFor?->id);
            if ($found) {
                DB::table('article_entities')->insertOrIgnore(['article_id' => $article->id, 'entity_type' => $type, 'entity_id' => $found->getKey(), 'created_at' => now(), 'updated_at' => now()]);
                if ($type === 'artist') {
                    $artists[] = $found;
                }
            } elseif ($this->curator->storeNewEntity($type, $e, $allowed, $this->curator->agent(), $run, 'trivia', $draft)) {
                $suggested++;
            }
        }
        $draft->forceFill(['related' => array_merge((array) $draft->related, ['linked' => collect($artists)->map(fn ($a) => ['id' => $a->id, 'name' => $a->name])->all(), 'suggested' => $suggested])])->save();

        return ['artists' => $artists, 'suggested' => $suggested];
    }

    /** Licensed photos only; for subjects without one, the unclear/restricted photos are stored as references (links). */
    private function addPhotos(AiDraft $draft, Article $article, AiAgent $agent, callable $call, ?Artist $artist): void
    {
        $seo = (array) $draft->seo;
        if (! $agent->cfg('photos', true) || empty($seo['photo_plan'])) {
            return;
        }
        $finder = app(PhotoFinder::class);
        try {
            $chosen = PhotoFinder::enabledSources() ? $finder->illustrate($seo['photo_plan'], $agent, $call, max(1, min(4, (int) $agent->cfg('photos_max', 3)))) : [];
            if ($chosen) {
                $finder->applyToArticle($article, $chosen);
            }
            $seo['photos'] = $chosen;
            $covered = collect($chosen)->pluck('subject')->all();
            foreach (array_slice($seo['photo_plan'], 0, 3) as $p) {
                if (in_array($p['subject'], $covered, true) || empty($p['queries'][0])) {
                    continue;
                }
                foreach ($finder->references($p['queries'][0], 2) as $r) {
                    if (empty($r['page']) || MediaReference::where('page_url', $r['page'])->where('owner_type', $draft->getMorphClass())->where('owner_id', $draft->id)->exists()) {
                        continue;
                    }
                    MediaReference::create(['page_url' => Str::limit($r['page'], 500, ''), 'source' => $r['source'], 'title' => $r['title'] ?: null, 'author' => $r['author'] ?: null,
                        'license' => $r['license'], 'rights' => $r['rights'], 'description' => $r['description'] ?: null, 'subject' => Str::limit($p['subject'], 300, ''),
                        'artist_id' => $artist?->id, 'owner_type' => $draft->getMorphClass(), 'owner_id' => $draft->id]);
                }
            }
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

    /** Official embeds only: each URL must be a search result, exist (oEmbed) and come from an official channel. */
    private function addVideos(AiDraft $draft, Article $article, array $videos, array $allowed, AiAgent $agent, array $artists): void
    {
        if (! $agent->cfg('videos', true)) {
            return;
        }
        $names = collect($artists)->pluck('name')->all();
        $embedded = [];
        $seo = (array) $draft->seo;
        $seo['videos'] = [];
        foreach (array_slice($videos, 0, 4) as $v) {
            $url = (string) ($v['url'] ?? '');
            $p = VideoEmbeds::parse($url);
            if (! $p) {
                continue;
            }
            // A URL the web search returned, or – when the model only proposed it – a video whose real title names the artist.
            $fromSearch = collect($allowed)->contains(fn ($s) => (VideoEmbeds::parse((string) $s['url'])['id'] ?? null) === $p['id']);
            $checked = $this->videos->check($url, $names, (string) $agent->cfg('official_channels', VideoEmbeds::OFFICIAL_CHANNELS));
            $relevant = $checked && ($fromSearch || collect($names)->contains(fn ($n) => ($k = EncyclopediaCurator::nameKey($n)) !== '' && str_contains(' '.EncyclopediaCurator::nameKey($checked['title']).' ', ' '.$k.' ')));
            $seo['videos'][] = ['url' => $p['url'], 'from_search' => $fromSearch, 'available' => (bool) $checked, 'relevant' => $relevant, 'official' => (bool) ($checked['official'] ?? false), 'title' => $checked['title'] ?? null, 'channel' => $checked['channel'] ?? null];
            $checked = $relevant ? $checked : null;
            if (! $checked) {
                continue;
            }
            $video = $this->videos->store($checked, $article, $artists[0]->id ?? null);
            if ($checked['official'] && count($embedded) < max(0, min(3, (int) $agent->cfg('videos_max', 2)))) {
                $embedded[] = $video;
            }
        }
        if ($embedded) {
            $body = (array) $article->body;
            foreach ($body as $loc => $html) {
                $figs = collect($embedded)->map(fn ($v) => VideoEmbeds::figureHtml($v, $loc))->implode('');
                $html = (string) $html;
                $pos = preg_match('~<h3>(Pročitajte i|Read also|Izvori|Sources)</h3>~u', $html, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : strlen($html);
                $body[$loc] = $this->sanitizer->clean(substr($html, 0, $pos).$figs.substr($html, $pos));
            }
            $article->forceFill(['body' => $body])->save();
        }
        $draft->forceFill(['seo' => $seo])->save();
    }

    // ------------------------------------------------------------------ quality and review

    /** ArticleQuality + two checks of this agent: media usage rights and video embeds. */
    public function check(AiDraft $draft): AiDraft
    {
        $agent = $this->agent();
        $report = $this->quality->run($draft, $agent);
        $article = $draft->article();
        if ($article) {
            $media = Media::whereIn('id', PhotoFinder::articleMediaIds($article))->get();
            $bad = $media->reject(fn (Media $m) => $m->hasUsageRights());
            $report['checks'][] = ['key' => 'media_rights', 'state' => $bad->isEmpty() ? 'pass' : 'fail', 'details' => [
                ['t' => $bad->isEmpty() ? 'Sve fotografije u članku imaju potvrđena prava korišćenja (:n).' : 'Fotografije bez potvrđenih prava: :n – zamenite ih ili potvrdite prava u Medijima.', 'p' => ['n' => $bad->isEmpty() ? $media->count() : $bad->count()]],
            ]];
            $videos = VideoEmbed::where('owner_type', $article->getMorphClass())->where('owner_id', $article->id)->get();
            preg_match_all('~youtube-nocookie\.com/embed/([A-Za-z0-9_-]{11})|player\.vimeo\.com/video/(\d+)~', (string) $article->t('body', 'sr'), $mm);
            $inBody = array_filter(array_merge($mm[1], $mm[2]));
            $unofficial = array_diff($inBody, $videos->where('is_official', true)->pluck('video_id')->all());
            $report['checks'][] = ['key' => 'videos', 'state' => $unofficial ? 'warn' : 'pass', 'details' => [
                ['t' => $unofficial ? 'U tekstu je video koji nije proveren kao zvaničan (:n) – proverite kanal.' : 'Video snimci: :n zvaničnih, provereno preko oEmbed-a (bez preuzimanja).', 'p' => ['n' => $unofficial ? count($unofficial) : count($inBody)]],
            ]];
        }
        $draft->forceFill(['quality' => $report, 'checked_at' => now()])->save();

        return $draft;
    }

    public const EXTRA_CHECKS = ['media_rights' => 'Prava na fotografije', 'videos' => 'Video (zvanični embed)'];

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
        Audit::log('ai_article_published', $article, sr_text('Zanimljivost #:id objavljena (odobrio urednik)', ['id' => $article->id]));

        return $article;
    }

    public function reject(AiDraft $draft, User $user, ?string $note = null): void
    {
        if (in_array($draft->status, ['published', 'rejected'], true)) {
            throw new \RuntimeException(__('Članak je već obrađen.'));
        }
        $article = $draft->article();
        if ($article && $article->status !== 'published' && ! $article->trashed()) {
            $article->delete();
        }
        $draft->forceFill(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note ? Str::limit($note, 490) : null])->save();
        $draft->topic?->update(['status' => 'rejected']); // the topic stays in the registry, so it is not proposed again
        Audit::log('ai_article_rejected', $draft, sr_text('Zanimljivost (nacrt #:id) odbijena', ['id' => $draft->id]));
    }

    private function publish(Article $article): void
    {
        $status = (array) $article->translation_status;
        foreach (array_keys((array) $article->title) as $loc) {
            $status[$loc] = 'published';
        }
        $article->forceFill(['status' => 'published', 'published_at' => now(), 'translation_status' => $status])->save();
    }

    public function autoPublishBlocker(User $user): ?string
    {
        if (! $user->isSuperAdmin()) {
            return __('Automatsko objavljivanje može da uključi samo Super Admin.');
        }
        if ($user->isOwner()) {
            return null;
        }
        $reviewed = AiDraft::agent(AiAgent::TRIVIA)->whereNotNull('reviewed_by')->whereIn('status', ['published', 'rejected'])->count();

        return $reviewed < 3 ? __('Prvo ručno pregledajte bar 3 zanimljivosti (pregledano: :n).', ['n' => $reviewed]) : null;
    }

    /**
     * Optional automatic mode: a draft is published after the delay only when the confidence is high enough,
     * the fact check found nothing contradicted and EVERY check passes – sources, originality, duplicates,
     * language, SEO, photo rights and official videos.
     */
    public function autoPublishTick(): int
    {
        $agent = $this->agent();
        if (! $agent->cfg('auto_publish', false) || ! $agent->is_enabled || $agent->killed_at || ! module_enabled('ai') || is_staging()) {
            return 0;
        }
        $limit = max(1, min(3, (int) $agent->cfg('items_per_day', 2)));
        $today = AiDraft::agent(AiAgent::TRIVIA)->where('status', 'published')->whereNull('reviewed_by')->where('reviewed_at', '>=', now()->startOfDay())->count();
        $n = 0;
        $due = AiDraft::agent(AiAgent::TRIVIA)->where('status', 'pending_approval')
            ->where('created_at', '<=', now()->subHours(max(0, (int) $agent->cfg('auto_publish_delay_hours', 3))))->oldest('id')->limit(10)->get();
        foreach ($due as $draft) {
            if ($today + $n >= $limit) {
                break;
            }
            $article = $draft->article();
            if (! $article || $article->trashed() || $article->status !== 'draft' || $draft->confidence < (int) $agent->cfg('min_confidence', 85)) {
                continue;
            }
            if (collect((array) data_get($draft->quality, 'fact_check.claims', []))->contains('status', 'contradicted') || ! data_get($draft->quality, 'fact_check.done')) {
                continue;
            }
            $this->check($draft);
            if (! ArticleQuality::readyForAutoPublish((array) $draft->quality, (bool) $agent->cfg('auto_publish_without_photo', true))) {
                continue;
            }
            $this->publish($article);
            $draft->forceFill(['status' => 'published', 'reviewed_at' => now(), 'review_note' => 'Automatski objavljeno po pravilima (sve provere su prošle).'])->save();
            $draft->topic?->update(['status' => 'used', 'used_at' => now()]);
            Audit::log('ai_auto_published', $article, sr_text('Zanimljivost #:id automatski objavljena (prošla sve provere)', ['id' => $article->id]));
            $n++;
        }

        return $n;
    }

    private function schema(): array
    {
        $loc = ['type' => 'object', 'additionalProperties' => false, 'required' => ['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'slug', 'keywords', 'image_alt', 'social_post'],
            'properties' => array_fill_keys(['title', 'subtitle', 'excerpt', 'body_html', 'seo_title', 'seo_description', 'slug', 'image_alt', 'social_post'], ['type' => 'string'])
                + ['keywords' => ['type' => 'array', 'items' => ['type' => 'string']]]];
        $src = ['type' => 'array', 'items' => ['type' => 'string']];

        return ['type' => 'object', 'additionalProperties' => false, 'required' => ['sr', 'en', 'photos', 'videos', 'entities', 'internal_links', 'claims', 'related', 'confidence', 'uncertain'], 'properties' => [
            'sr' => $loc, 'en' => $loc,
            'photos' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['role', 'subject', 'queries', 'caption_sr', 'caption_en'],
                'properties' => ['role' => ['type' => 'string', 'enum' => ['cover', 'inline']], 'subject' => ['type' => 'string'], 'queries' => $src, 'caption_sr' => ['type' => 'string'], 'caption_en' => ['type' => 'string']]]],
            'videos' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['url', 'why'], 'properties' => ['url' => ['type' => 'string'], 'why' => ['type' => 'string']]]],
            'entities' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['name', 'type', 'artist', 'kind', 'country', 'year_from', 'summary_sr', 'source_urls'],
                'properties' => ['name' => ['type' => 'string'], 'type' => ['type' => 'string', 'enum' => ['artist', 'album']], 'artist' => ['type' => 'string'], 'kind' => ['type' => 'string'],
                    'country' => ['type' => 'string'], 'year_from' => ['type' => ['integer', 'null']], 'summary_sr' => ['type' => 'string'], 'source_urls' => $src]]],
            'internal_links' => ['type' => 'array', 'items' => ['type' => 'integer']],
            'claims' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['text', 'source_urls'], 'properties' => ['text' => ['type' => 'string'], 'source_urls' => $src]]],
            'related' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['artists', 'albums', 'tracks'], 'properties' => [
                'artists' => $src, 'albums' => $src,
                'tracks' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['artist', 'title'], 'properties' => ['artist' => ['type' => 'string'], 'title' => ['type' => 'string']]]],
            ]],
            'confidence' => ['type' => 'integer'],
            'uncertain' => $src,
        ]];
    }
}

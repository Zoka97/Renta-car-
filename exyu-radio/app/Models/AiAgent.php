<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiAgent extends Model
{
    public const HISTORIAN = 'historian';

    public const MODERATOR = 'moderator';

    public const SEO = 'seo';

    public const JOURNALIST = 'journalist';

    public const ENCYCLOPEDIA = 'encyclopedia'; // 2.7.0: encyclopedia editor (gaps, research, suggestions)

    public const TRIVIA = 'trivia';             // 2.7.0: "Ex-Yu Muzičke Zanimljivosti"

    public const MODES = [
        'manual' => 'Ručno – AI samo predlaže, čovek odlučuje',
        'semi' => 'Poluautomatski – jednostavni i sigurni slučajevi automatski, nejasni idu moderatoru',
        'auto' => 'Automatski – u okviru strogo definisanih pravila',
    ];

    protected $fillable = ['key', 'name', 'is_enabled', 'mode', 'model', 'config', 'notifications', 'daily_request_limit', 'monthly_budget_usd', 'killed_at', 'killed_by', 'last_run_at'];

    protected $casts = ['is_enabled' => 'boolean', 'config' => 'array', 'notifications' => 'array', 'killed_at' => 'datetime', 'last_run_at' => 'datetime', 'monthly_budget_usd' => 'decimal:2'];

    /** Default rules for each agent (merged with what the admin saved). */
    public static function defaults(): array
    {
        return [
            self::HISTORIAN => [
                'name' => 'ExYu muzički istoričar i kreator sadržaja',
                'config' => [
                    'frequency' => 'off',          // off, daily, weekly
                    'run_hour' => 6,
                    'topics_per_run' => 5,
                    'articles_per_run' => 1,
                    'facts_per_run' => 3,
                    'categories' => array_keys(config('exyu_ai.topic_categories')),
                    'auto_publish_types' => [],    // fact, social – long articles are NEVER auto-published
                    'min_confidence' => 80,
                    'min_sources' => 2,
                    'max_searches' => 6,
                    'languages' => ['sr', 'en'],
                    'writing_style' => 'auto',     // 2.6.0: auto (AI picks per topic), professional, relaxed
                    'photos' => true,              // 2.6.0: real photos from licensed sources (PhotoFinder)
                    'photos_max' => 4,             // cover + inline photos
                    'auto_publish_articles' => false, // 2.6.0: owner only – articles that pass every quality check are published
                ],
            ],
            self::MODERATOR => [
                'name' => 'Moderator slušalaca i menadžer muzičkih želja',
                'config' => [
                    'moderate_messages' => true,
                    'process_requests' => true,
                    'use_ai_for_messages' => true,
                    'approve_threshold' => 0.9,
                    'reject_threshold' => 0.9,
                    'match_threshold' => 0.86,
                    'ambiguous_threshold' => 0.6,
                    'use_ai_for_ambiguous' => true,
                    'repeat_minutes' => 180,        // same song not again within N minutes
                    'artist_separation_minutes' => 30,
                    'max_per_listener_day' => 3,
                    'max_queue' => 20,
                    'max_sent_per_hour' => 6,
                    'hours_from' => 0,
                    'hours_to' => 24,
                    'request_expiry_hours' => 6,
                ],
            ],
            self::SEO => [
                'name' => 'AI SEO i menadžer sajta',
                'config' => [
                    'frequency' => 'off',          // off, weekly (Monday morning, with the weekly SEO report)
                    'weekly_summary' => true,      // AI summary and priorities in the weekly report
                    'meta_per_run' => 5,           // SEO title/description suggestions for the weakest content
                    'alt_per_run' => 10,           // ALT suggestions for images without ALT (the image is sent to the model)
                    'topics_per_run' => 5,         // topic ideas from content gaps → topic registry
                    'review_duplicates' => true,   // AI opinion on possible duplicate articles
                    'writing_style' => 'auto',     // 2.6.0: tone of suggested SEO titles and descriptions
                    'auto_fill_empty_meta' => false, // automatic mode only: fill EMPTY SEO title/description; never overwrite
                ],
            ],
            self::JOURNALIST => [
                'name' => 'ExYu AI muzički novinar',
                'enabled' => true,                 // default: writes 2 articles a day as drafts once the AI key is set and AI is enabled globally
                'budget' => 15,
                'daily_limit' => 30,
                'config' => [
                    'schedule_on' => true,
                    'articles_per_day' => 2,       // 1–5
                    'times' => ['07:00', '12:00', '17:00', '20:00', '22:00'], // the first N are used
                    'categories' => array_keys(config('exyu_ai.journalist_categories')),
                    'magazine_category_id' => null, // CMS category for new articles (null = AI picks from existing categories)
                    'max_searches' => 8,
                    'fact_check' => true,          // second pass: fact and language check with web search
                    'min_sources' => 3,            // distinct reliable domains
                    'min_confidence' => 85,
                    'similarity_limit' => 35,      // % – above this the article is too similar to an existing one
                    'trusted_domains' => "wikipedia.org\ndiscogs.com\nrts.rs\nhrt.hr\nrtvslo.si\nb92.net\npolitika.rs\nnovosti.rs\nvreme.com\nnin.rs\njutarnji.hr\nvecernji.hr\nindex.hr\ndelo.si\nrockovnik.com\nmusicbrainz.org\nallmusic.com\nbritannica.com\nnb.rs\nnsk.hr\nyugopapir.com",
                    'blocked_domains' => "facebook.com\ninstagram.com\ntiktok.com\nx.com\ntwitter.com\npinterest.com\nreddit.com\nquora.com\nblogspot.com\nwordpress.com\nforum",
                    'auto_publish' => false,       // the owner may enable it at once; another Super Admin after reviewing 3 articles
                    'auto_publish_by' => null,
                    'auto_publish_at' => null,
                    'auto_publish_delay_hours' => 3, // time for an editor to stop an article before it goes live
                    'auto_publish_without_photo' => false,
                    'discard_failed_after_days' => 7, // 2.6.0: with automatic publishing, drafts that still fail the checks go to the trash (0 = never)
                    'writing_style' => 'auto',     // 2.6.0: auto (AI picks per topic), professional, relaxed
                    'photos' => true,              // 2.6.0: real photos from licensed sources (PhotoFinder)
                    'photos_max' => 4,             // cover + inline photos (1–5)
                ],
            ],
            self::ENCYCLOPEDIA => [
                'name' => 'AI urednik muzičke enciklopedije',
                'enabled' => true,                 // works only when AI is enabled globally and the API key is set; writes NOTHING without an editor
                'budget' => 10,
                'daily_limit' => 40,
                'config' => [
                    'schedule_on' => true,
                    'run_hour' => 3,               // nightly: completeness, duplicates, research of the weakest entries
                    'research_per_day' => 4,       // entries researched per night (0–20)
                    'discover_weekly' => true,     // once a week: important artists/albums missing from the encyclopedia
                    'discover_count' => 8,
                    'max_searches' => 6,
                    'min_sources' => 2,            // a fact is "verified" only with this many independent sources
                    'research_again_after_days' => 120,
                    'trusted_domains' => self::TRUSTED_DOMAINS,
                    'blocked_domains' => self::BLOCKED_DOMAINS,
                ],
            ],
            self::TRIVIA => [
                'name' => 'Ex-Yu Muzičke Zanimljivosti',
                'enabled' => true,                 // default: 2 drafts a day that wait for approval (needs AI enabled globally + API key)
                'budget' => 15,
                'daily_limit' => 40,
                'config' => [
                    'schedule_on' => true,
                    'items_per_day' => 2,          // 1–3; fewer when there is no reliable material
                    'times' => ['09:00', '14:00', '19:00'],
                    'topics' => array_keys(config('exyu_ai.trivia_topics')),
                    'magazine_category_id' => null,
                    'max_searches' => 8,
                    'fact_check' => true,
                    'min_sources' => 2,
                    'min_confidence' => 85,
                    'similarity_limit' => 35,
                    'trusted_domains' => self::TRUSTED_DOMAINS,
                    'blocked_domains' => self::BLOCKED_DOMAINS,
                    'writing_style' => 'auto',
                    'photos' => true,
                    'photos_max' => 3,
                    'videos' => true,              // official embeds only (YouTube/Vimeo, checked via oEmbed)
                    'videos_max' => 2,
                    'link_encyclopedia' => true,   // link artists; missing ones become draft encyclopedia entries
                    'auto_publish' => false,       // optional; owner / Super Admin only, and only when every check passes
                    'auto_publish_by' => null,
                    'auto_publish_at' => null,
                    'auto_publish_delay_hours' => 3,
                    'auto_publish_without_photo' => true, // a story without a licensed photo is fine (category graphic)
                ],
            ],
        ];
    }

    public const TRUSTED_DOMAINS = "wikipedia.org\ndiscogs.com\nrts.rs\nhrt.hr\nrtvslo.si\nrtcg.me\nmrt.com.mk\nbhrt.ba\nb92.net\npolitika.rs\nnovosti.rs\nvreme.com\nnin.rs\njutarnji.hr\nvecernji.hr\nindex.hr\ndelo.si\nrockovnik.com\nmusicbrainz.org\nallmusic.com\nbritannica.com\nnb.rs\nnsk.hr\nyugopapir.com\nbalkanrock.com\nnsk.si\nnub.ba\nenciklopedija.hr\nhbl.lzmk.hr";

    public const BLOCKED_DOMAINS = "facebook.com\ninstagram.com\ntiktok.com\nx.com\ntwitter.com\npinterest.com\nreddit.com\nquora.com\nblogspot.com\nwordpress.com\nforum";

    public static function ensureDefaults(): void
    {
        foreach (static::defaults() as $key => $def) {
            static::firstOrCreate(['key' => $key], ['name' => $def['name'], 'config' => $def['config'], 'mode' => 'manual', 'is_enabled' => $def['enabled'] ?? false,
                'monthly_budget_usd' => $def['budget'] ?? 10, 'daily_request_limit' => $def['daily_limit'] ?? 50,
                'notifications' => ['escalation' => true, 'errors' => true, 'budget' => true]]);
        }
    }

    public static function for(string $key): self
    {
        static::ensureDefaults();

        return static::where('key', $key)->firstOrFail();
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    public function cfg(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, data_get(static::defaults(), "{$this->key}.config.$key", $default));
    }

    public function notify(string $event): bool
    {
        return (bool) data_get($this->notifications, $event, true);
    }

    /** Agent may act: enabled, kill switch not pulled and the global AI switch is on. */
    public function isActive(): bool
    {
        return $this->is_enabled && ! $this->killed_at && (bool) setting('ai.enabled', false);
    }

    public function modelId(): string
    {
        return $this->model ?: (string) setting('ai.default_model', config('exyu_ai.default_model'));
    }

    public function statusLabel(): string
    {
        return match (true) {
            (bool) $this->killed_at => 'Zaustavljen (kill switch)',
            ! $this->is_enabled => 'Isključen',
            ! setting('ai.enabled', false) => 'Isključen globalno',
            default => 'Uključen',
        };
    }
}

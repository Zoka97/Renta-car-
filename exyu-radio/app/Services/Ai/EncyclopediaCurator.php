<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\EncyclopediaSource;
use App\Models\EncyclopediaSuggestion;
use App\Models\Festival;
use App\Models\HistoricalEvent;
use App\Models\Label;
use App\Models\Track;
use App\Models\User;
use App\Notifications\AiAgentAlert;
use App\Services\HtmlSanitizer;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * AI editor of the ExYu music encyclopedia (2.7.0).
 *
 *  - completeness: a score (0–100 %) for every artist and album and a report per category, country and decade (no AI);
 *  - duplicates: entries whose names are the same after normalisation (no AI);
 *  - research: web search for ONE entry – every value must come from a URL the search really returned; a value is
 *    "verified" only with N independent sources, otherwise it is marked as unconfirmed;
 *  - discovery: important artists / albums / labels / festivals that are missing from the encyclopedia.
 *
 * The AI never writes to the encyclopedia. Everything becomes an EncyclopediaSuggestion; an editor applies it.
 * Applying fills EMPTY fields only – existing values are changed only when the editor explicitly ticks them,
 * and fields an editor confirmed earlier ("verified_fields") are never offered for overwriting.
 */
class EncyclopediaCurator
{
    public const SYSTEM = HistorianAgent::SYSTEM.<<<'TXT'

You are now working as the editor of the EXYU RADIO music encyclopedia (Serbia, Croatia, Bosnia and Herzegovina, Slovenia, Montenegro, North Macedonia – from the beginnings to today, focus 1950–2000).
- Return only facts you found in sources during this research, each with the exact source URL(s). Never guess dates, places, members or discographies.
- If sources disagree, report the value of the most reliable source and mention the disagreement in "uncertain".
- Names keep their original spelling with diacritics (č, ć, š, ž, đ). Serbian text in Latin script.
TXT;

    /** Facts the research may return per entity type: key => [label, kind]. */
    public const FACTS = [
        'artist' => [
            'kind' => ['Vrsta (band/solo)', 'enum'], 'roles' => ['Uloge', 'roles'], 'country' => ['Država', 'string'], 'city' => ['Grad', 'string'],
            'active_from' => ['Aktivni od / osnovani', 'year'], 'active_to' => ['Aktivni do / raspad', 'year'],
            'birth_year' => ['Godina rođenja', 'year'], 'birth_date' => ['Datum rođenja', 'date'], 'birth_place' => ['Mesto rođenja', 'string'],
            'death_year' => ['Godina smrti', 'year'], 'death_date' => ['Datum smrti', 'date'], 'website' => ['Zvanični sajt', 'url'],
            'bio_sr' => ['Biografija (srpski)', 'text'], 'bio_en' => ['Biografija (engleski)', 'text'],
            'awards_sr' => ['Nagrade', 'lines'], 'trivia_sr' => ['Zanimljivosti', 'lines'], 'aliases' => ['Drugi nazivi', 'lines'],
        ],
        'album' => [
            'release_year' => ['Godina izdanja', 'year'], 'label' => ['Izdavačka kuća', 'string'], 'format' => ['Format', 'string'], 'catalog_no' => ['Kataloški broj', 'string'],
            'description_sr' => ['Opis (srpski)', 'text'], 'description_en' => ['Opis (engleski)', 'text'],
        ],
        'label' => [
            'city' => ['Grad', 'string'], 'country' => ['Država', 'string'], 'founded_year' => ['Osnovana', 'year'], 'defunct_year' => ['Ugašena', 'year'],
            'website' => ['Sajt', 'url'], 'description_sr' => ['Opis (srpski)', 'text'], 'description_en' => ['Opis (engleski)', 'text'],
        ],
        'festival' => [
            'city' => ['Grad', 'string'], 'country' => ['Država', 'string'], 'first_year' => ['Prvo izdanje', 'year'], 'last_year' => ['Poslednje izdanje', 'year'],
            'website' => ['Sajt', 'url'], 'description_sr' => ['Opis (srpski)', 'text'], 'description_en' => ['Opis (engleski)', 'text'],
        ],
    ];

    public const COUNTRIES = ['Srbija', 'Hrvatska', 'Bosna i Hercegovina', 'Slovenija', 'Crna Gora', 'Severna Makedonija'];

    public function __construct(private AgentRunner $runner, private HistorianAgent $historian, private HtmlSanitizer $sanitizer) {}

    public function agent(): AiAgent
    {
        return AiAgent::for(AiAgent::ENCYCLOPEDIA);
    }

    // ================================================================== completeness (no AI)

    /** Per-entry checks: key => [label, filled?]. */
    public function entryChecks(Model $m): array
    {
        $filled = fn ($v) => $v !== null && $v !== '' && $v !== [] && $v !== '[]';
        $tr = fn ($v) => is_array($v) && collect($v)->filter(fn ($x) => trim(strip_tags((string) $x)) !== '')->isNotEmpty();
        $sources = fn () => EncyclopediaSource::where('subject_type', $m->getMorphClass())->where('subject_id', $m->getKey())->exists();
        if ($m instanceof Artist) {
            $band = $m->kind === 'band';

            return array_filter([
                'bio' => ['Biografija', $tr($m->bio)],
                'country' => ['Država', $filled($m->country)],
                'origin' => ['Grad / mesto', $filled($m->city) || $m->origin_place_id || $filled($m->birth_place)],
                'years' => [$band ? 'Godina osnivanja' : 'Godina rođenja', $band ? (bool) $m->active_from : ($m->birth_year || $m->birth_date)],
                'members' => $band ? ['Članovi', ArtistMember::where('band_id', $m->id)->exists()] : null,
                'roles' => $band ? null : ['Uloge (pevač, kompozitor…)', $filled($m->roles)],
                'image' => ['Fotografija', (bool) $m->image_media_id],
                'albums' => ['Diskografija', Album::where('artist_id', $m->id)->exists()],
                'top_songs' => ['Najpoznatije pesme', $filled($m->top_songs) || Track::where('artist_id', $m->id)->exists()],
                'sources' => ['Izvori', $sources()],
            ]);
        }
        if ($m instanceof Album) {
            return [
                'release_year' => ['Godina izdanja', (bool) $m->release_year],
                'label' => ['Izdavačka kuća', $m->label_id || $filled($m->label)],
                'cover' => ['Omot', (bool) $m->cover_media_id],
                'description' => ['Opis', $tr($m->description)],
                'tracks' => ['Spisak pesama', Track::where('album_id', $m->id)->exists()],
                'genre' => ['Žanr', (bool) $m->genre_id],
                'sources' => ['Izvori', $sources()],
            ];
        }

        return [];
    }

    public function score(Model $m): int
    {
        $checks = $this->entryChecks($m);

        return $checks ? (int) round(collect($checks)->filter(fn ($c) => $c[1])->count() / count($checks) * 100) : 0;
    }

    /** Recomputes the stored completeness of artists and albums (chunked, cheap). */
    public function refreshScores(): int
    {
        $n = 0;
        foreach ([Artist::class, Album::class] as $class) {
            $class::query()->select('*')->chunkById(300, function ($rows) use (&$n) {
                foreach ($rows as $m) {
                    $s = $this->score($m);
                    if ((int) $m->completeness !== $s) {
                        $m->forceFill(['completeness' => $s])->saveQuietly();
                    }
                    $n++;
                }
            });
        }

        return $n;
    }

    /** SQL "filled" conditions per category for the report. */
    private function categoryFields(string $type): array
    {
        $nonEmpty = fn (string $col) => fn (Builder $q) => $q->whereNotNull($col)->where($col, '!=', '');
        $json = fn (string $col) => fn (Builder $q) => $q->whereNotNull($col)->where($col, 'like', '%:"_%');
        $artistMorph = (new Artist)->getMorphClass();
        $src = fn (string $morph) => fn (Builder $q) => $q->whereExists(fn ($s) => $s->selectRaw('1')->from('encyclopedia_sources')
            ->whereColumn('encyclopedia_sources.subject_id', $q->getModel()->getTable().'.id')->where('encyclopedia_sources.subject_type', $morph));

        return match ($type) {
            'artist_band' => ['Biografija' => $json('bio'), 'Država' => $nonEmpty('country'), 'Grad' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('origin_place_id')->orWhere('city', '!=', '')),
                'Godina osnivanja' => fn ($q) => $q->whereNotNull('active_from'), 'Članovi' => fn ($q) => $q->has('members'), 'Fotografija' => fn ($q) => $q->whereNotNull('image_media_id'),
                'Diskografija' => fn ($q) => $q->has('albums'), 'Izvori' => $src($artistMorph)],
            'artist_person' => ['Biografija' => $json('bio'), 'Država' => $nonEmpty('country'), 'Mesto rođenja / grad' => fn ($q) => $q->where(fn ($w) => $w->where('birth_place', '!=', '')->orWhere('city', '!=', '')),
                'Godina rođenja' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('birth_year')->orWhereNotNull('birth_date')), 'Uloge' => $nonEmpty('roles'),
                'Fotografija' => fn ($q) => $q->whereNotNull('image_media_id'), 'Diskografija / grupe' => fn ($q) => $q->where(fn ($w) => $w->has('albums')->orHas('memberships')), 'Izvori' => $src($artistMorph)],
            'album' => ['Godina' => fn ($q) => $q->whereNotNull('release_year'), 'Izdavač' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('label_id')->orWhere('label', '!=', '')),
                'Omot' => fn ($q) => $q->whereNotNull('cover_media_id'), 'Opis' => $json('description'), 'Pesme' => fn ($q) => $q->has('tracks'), 'Izvori' => $src((new Album)->getMorphClass())],
            'track' => ['Godina' => fn ($q) => $q->whereNotNull('release_year'), 'Album' => fn ($q) => $q->whereNotNull('album_id'), 'Kompozitor' => $nonEmpty('composer'), 'Tekstopisac' => $nonEmpty('lyricist')],
            'label' => ['Grad' => $nonEmpty('city'), 'Država' => $nonEmpty('country'), 'Godina osnivanja' => fn ($q) => $q->whereNotNull('founded_year'), 'Opis' => $json('description'), 'Logo' => fn ($q) => $q->whereNotNull('logo_media_id')],
            'festival' => ['Grad' => $nonEmpty('city'), 'Prvo izdanje' => fn ($q) => $q->whereNotNull('first_year'), 'Opis' => $json('description'), 'Izdanja' => fn ($q) => $q->has('editions')],
            'event' => ['Tačan datum' => fn ($q) => $q->whereNotNull('event_day'), 'Tekst' => $json('body'), 'Izvor' => $nonEmpty('source_url'),
                'Povezano (izvođač/album/festival)' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('artist_id')->orWhereNotNull('album_id')->orWhereNotNull('festival_id'))],
            default => [],
        };
    }

    /** Categories of the report: key => [label, base query, field set]. */
    public function categories(): array
    {
        $role = fn (string $r) => fn () => Artist::where(fn ($q) => $q->where('roles', $r)->orWhere('roles', 'like', "$r,%")->orWhere('roles', 'like', "%,$r")->orWhere('roles', 'like', "%,$r,%"));
        $cats = [
            'bands' => ['Bendovi', fn () => Artist::where('kind', 'band'), 'artist_band'],
            'solo' => ['Solo izvođači', fn () => Artist::where('kind', 'solo'), 'artist_person'],
        ];
        foreach (Artist::ROLES as $k => $label) {
            $cats['role_'.$k] = [$label, $role($k), 'artist_person'];
        }

        return $cats + [
            'albums' => ['Albumi', fn () => Album::query(), 'album'],
            'songs' => ['Pesme', fn () => Track::query(), 'track'],
            'labels' => ['Izdavačke kuće', fn () => Label::query(), 'label'],
            'festivals' => ['Festivali', fn () => Festival::query(), 'festival'],
            'events' => ['Koncerti, turneje i događaji', fn () => HistoricalEvent::query(), 'event'],
        ];
    }

    /** Completeness report (cached for 10 minutes): per category total, % filled and the weakest fields; per country and decade. */
    public function report(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('encyclopedia.report');
        }

        return Cache::remember('encyclopedia.report', 600, function () {
            $out = ['categories' => [], 'countries' => [], 'decades' => [], 'album_decades' => [], 'at' => now()->toIso8601String()];
            foreach ($this->categories() as $key => [$label, $base, $set]) {
                $total = $base()->count();
                $fields = [];
                foreach ($this->categoryFields($set) as $fl => $cond) {
                    $fields[$fl] = $total ? (int) round($cond($base())->count() / $total * 100) : 0;
                }
                $pct = $fields && $total ? (int) round(array_sum($fields) / count($fields)) : 0;
                asort($fields);
                $out['categories'][$key] = ['label' => $label, 'total' => $total, 'pct' => $pct, 'weakest' => array_slice($fields, 0, 3, true), 'fields' => $fields];
            }
            $norm = fn ($c) => $this->normalizeCountry((string) $c) ?? ($c ? 'Ostalo' : 'Nepoznato');
            foreach (Artist::selectRaw('country, count(*) as n, avg(completeness) as pct')->groupBy('country')->get() as $r) {
                $k = $norm($r->country);
                $prev = $out['countries'][$k] ?? ['n' => 0, 'sum' => 0];
                $out['countries'][$k] = ['n' => $prev['n'] + $r->n, 'sum' => $prev['sum'] + $r->pct * $r->n];
            }
            foreach (self::COUNTRIES as $c) {
                $out['countries'][$c] ??= ['n' => 0, 'sum' => 0];
            }
            $out['countries'] = collect($out['countries'])->map(fn ($v) => ['n' => $v['n'], 'pct' => $v['n'] ? (int) round($v['sum'] / $v['n']) : 0])->sortByDesc('n')->all();
            foreach (Artist::get(['active_from', 'birth_year']) as $a) {
                $y = $a->active_from ?: ($a->birth_year ? $a->birth_year + 20 : null);
                $d = $y ? (string) (intdiv($y, 10) * 10) : '—';
                $out['decades'][$d] = ($out['decades'][$d] ?? 0) + 1;
            }
            foreach (Album::whereNotNull('release_year')->selectRaw('release_year')->pluck('release_year') as $y) {
                $out['album_decades'][(string) (intdiv((int) $y, 10) * 10)] = ($out['album_decades'][(string) (intdiv((int) $y, 10) * 10)] ?? 0) + 1;
            }
            ksort($out['decades']);
            ksort($out['album_decades']);
            $out['overall'] = (int) round(collect($out['categories'])->whereIn('label', ['Bendovi', 'Solo izvođači', 'Albumi', 'Izdavačke kuće', 'Festivali'])->avg('pct') ?? 0);

            return $out;
        });
    }

    /** Thin categories: few entries or a low average – shown in the admin and in the final report. */
    public function thin(array $report): array
    {
        return collect($report['categories'])->filter(fn ($c) => $c['total'] < 10 || $c['pct'] < 50)->map(fn ($c) => $c['label'].' ('.$c['total'].', '.$c['pct'].'%)')->values()->all();
    }

    public function normalizeCountry(string $c): ?string
    {
        $k = Str::lower(Str::ascii(trim($c)));
        foreach (['Srbija' => ['srbija', 'serbia', 'sr', 'rs'], 'Hrvatska' => ['hrvatska', 'croatia', 'hr'], 'Bosna i Hercegovina' => ['bosna i hercegovina', 'bih', 'bosnia and herzegovina', 'bosnia', 'ba'],
            'Slovenija' => ['slovenija', 'slovenia', 'si'], 'Crna Gora' => ['crna gora', 'montenegro', 'me'], 'Severna Makedonija' => ['severna makedonija', 'makedonija', 'north macedonia', 'macedonia', 'mk'],
            'Jugoslavija' => ['jugoslavija', 'yugoslavia', 'sfrj', 'sfr jugoslavija', 'yu']] as $name => $keys) {
            if (in_array($k, $keys, true)) {
                return $name;
            }
        }

        return null;
    }

    /** The entries that need work first: weakest completeness among the most played / most linked artists. */
    public function gaps(int $limit = 25)
    {
        return Artist::where('completeness', '<', 80)->withSum('tracks', 'play_count')->withCount('albums')
            ->orderByDesc('tracks_sum_play_count')->orderBy('completeness')->orderBy('name')->limit($limit)->get();
    }

    // ================================================================== duplicates (no AI)

    public static function nameKey(string $name): string
    {
        $n = Str::lower(Str::ascii(str_replace(['đ', 'Đ'], ['dj', 'dj'], $name)));
        $n = preg_replace('/^(the|grupa|bend|band|orkestar)\s+/', '', trim($n));

        return mb_substr(trim(preg_replace('/[^a-z0-9]+/', ' ', $n)), 0, 191);
    }

    /** Existing entry with the same normalised name (or alias for artists). */
    public function findByName(string $type, string $name, ?int $artistId = null): ?Model
    {
        $key = self::nameKey($name);
        if ($key === '') {
            return null;
        }
        $match = fn ($rows, string $col) => $rows->first(fn ($r) => self::nameKey((string) $r->{$col}) === $key);

        return match ($type) {
            'artist' => Artist::where('name', $name)->first() ?? $match(Artist::get(['id', 'name', 'slug', 'kind']), 'name')
                ?? Artist::whereNotNull('aliases')->get(['id', 'name', 'slug', 'aliases'])->first(fn ($a) => collect(preg_split('/\R/', (string) $a->aliases))->contains(fn ($x) => self::nameKey($x) === $key)),
            'album' => $match(Album::when($artistId, fn ($q) => $q->where('artist_id', $artistId))->get(['id', 'title', 'artist_id', 'slug']), 'title'),
            'label' => $match(Label::get(['id', 'name']), 'name'),
            'festival' => $match(Festival::get(['id', 'name']), 'name'),
            default => null,
        };
    }

    /** Artists whose names are equal after normalisation → "possible duplicate" suggestions (an editor decides). */
    public function findDuplicates(): int
    {
        $n = 0;
        Artist::get(['id', 'name'])->groupBy(fn ($a) => self::nameKey($a->name))->filter(fn ($g, $k) => $k !== '' && $g->count() > 1)
            ->each(function ($group, $key) use (&$n) {
                $dk = 'dup:artist:'.$group->pluck('id')->sort()->implode(',');
                if (EncyclopediaSuggestion::where('dedupe_key', mb_substr($dk, 0, 191))->exists()) {
                    return;
                }
                EncyclopediaSuggestion::create(['kind' => 'duplicate', 'entity_type' => 'artist', 'entity_id' => $group->first()->id, 'name' => $group->first()->name,
                    'dedupe_key' => mb_substr($dk, 0, 191), 'payload' => ['ids' => $group->pluck('id')->all(), 'names' => $group->pluck('name')->all()], 'origin' => 'encyclopedia', 'confidence' => 100]);
                $n++;
            });

        return $n;
    }

    // ================================================================== sources

    public function reliability(string $url, ?AiAgent $agent = null): int
    {
        $agent ??= $this->agent();
        $host = EncyclopediaSource::domainOf($url);
        $lines = fn ($t) => array_filter(array_map(fn ($l) => Str::lower(trim($l)), preg_split('/\R/', (string) $t)));
        foreach ($lines($agent->cfg('blocked_domains', AiAgent::BLOCKED_DOMAINS)) as $d) {
            if ($d !== '' && str_contains($host, $d)) {
                return 0;
            }
        }
        foreach ($lines($agent->cfg('trusted_domains', AiAgent::TRUSTED_DOMAINS)) as $d) {
            if ($host === $d || str_ends_with($host, '.'.$d)) {
                return 90;
            }
        }

        return preg_match('/\.(gov|edu|ac)\.|\.(gov|edu)$|arhiv|archive|muzej|museum|biblioteka|library/', $host) ? 80 : 50;
    }

    /**
     * Keeps only source URLs the web search really returned and that are not blocked.
     * Returns [urls[], domains[], verified(bool), reliability(int)].
     */
    private function checkSources(array $urls, array $allowed, AiAgent $agent): array
    {
        $ok = [];
        $domains = [];
        $rel = [];
        foreach (array_slice($urls, 0, 6) as $u) {
            $k = $this->historian->normUrl((string) $u);
            if (! isset($allowed[$k])) {
                continue;
            }
            $r = $this->reliability($allowed[$k]['url'], $agent);
            if ($r === 0) {
                continue;
            }
            $ok[] = $allowed[$k]['url'];
            $domains[EncyclopediaSource::domainOf($allowed[$k]['url'])] = true;
            $rel[] = $r;
        }

        return [array_values(array_unique($ok)), array_keys($domains), count($domains) >= max(1, (int) $agent->cfg('min_sources', 2)), $rel ? (int) round(array_sum($rel) / count($rel)) : 0];
    }

    // ================================================================== AI: research one entry

    public function current(Model $m): array
    {
        $type = $this->typeOf($m);
        $out = [];
        foreach (array_keys(self::FACTS[$type] ?? []) as $f) {
            $out[$f] = $this->valueOf($m, $f);
        }

        return $out;
    }

    public function typeOf(Model $m): string
    {
        return match (true) {
            $m instanceof Artist => 'artist', $m instanceof Album => 'album', $m instanceof Label => 'label', $m instanceof Festival => 'festival', default => 'other',
        };
    }

    private function valueOf(Model $m, string $f): mixed
    {
        if (preg_match('/^(bio|awards|trivia|description)_(sr|en)$/', $f, $x)) {
            $v = data_get($m->getAttribute($x[1]), $x[2]);

            return is_string($v) ? trim(strip_tags($v)) : $v;
        }
        if ($f === 'label' && $m instanceof Album) {
            return $m->labelName();
        }
        $v = $m->getAttribute($f);

        return $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v;
    }

    public function research(Model $entity, ?User $by = null): AiRun
    {
        $agent = $this->agent();
        $type = $this->typeOf($entity);
        abort_unless(isset(self::FACTS[$type]), 422);

        return $this->runner->run($agent, 'research_'.$type, function (AiRun $run, callable $call) use ($agent, $entity, $type) {
            $name = $type === 'album' ? $entity->title.' ('.$entity->artist?->name.')' : $entity->name;
            $current = array_filter($this->current($entity), fn ($v) => $v !== null && $v !== '');
            $extra = match ($type) {
                'artist' => 'Members (for bands, including former members, with instrument/role and years), discography (studio albums with year and label), the best-known songs, awards, little-known facts.',
                'album' => 'Release year, label, format, catalog number, a short description, and credits (composer, lyricist, arranger) of its songs.',
                default => 'Basic data and a short description.',
            };
            $research = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "Research this encyclopedia entry: \"$name\" ($type).\nWhat we already have (do not repeat unless a source contradicts it):\n".json_encode($current, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                ."\n\nFind: $extra\nUse web search, prefer encyclopedias, national libraries, discographic databases (Discogs, MusicBrainz), reputable media and official pages. Make sure it is the right $type (Yugoslav / ex-Yu scene), not a namesake.\n"
                .'Write research notes in English: numbered facts, each with the URL it comes from. Then "UNVERIFIED": things you could not confirm. If you cannot identify the entry reliably, write only "NOT_FOUND: <reason>".',
                10000, max(1, min(15, (int) $agent->cfg('max_searches', 6))), null, 'medium'));
            $entity->forceFill(['researched_at' => now()])->saveQuietly();
            if (preg_match('/^NOT_FOUND:\s*(.+)$/mi', $research->text, $m) && ! $research->sources) {
                return 'Nije pronađeno pouzdano: '.Str::limit(trim($m[1]), 200);
            }
            $allowed = $this->historian->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor – predlog nije napravljen.', 'no_sources');
            }
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "From the research notes below, extract structured data for \"$name\". Use ONLY facts from the notes; source_urls must be copied exactly from the allowed list. Omit anything without a source.\n"
                ."Fields allowed in facts: ".implode(', ', array_keys(self::FACTS[$type])).". Years as 4 digits, dates as YYYY-MM-DD (only when the full date is confirmed), kind = band or solo, roles = comma list of: ".implode(', ', array_keys(Artist::ROLES)).".\n"
                ."bio_sr / description_sr: 80–200 words of original Serbian (Latin) text; bio_en / description_en: the same facts in English. awards_sr and trivia_sr: one item per line, Serbian.\n\n"
                ."NOTES:\n".Str::limit($research->text, 25000)."\n\nALLOWED URLS:\n".implode("\n", array_keys($allowed)),
                8000, null, $this->researchSchema($type), 'low'));

            $suggestion = $this->storeResearch($entity, $type, (array) $res->json, $allowed, $agent, $run);
            if (! $suggestion) {
                return 'Nema novih podataka sa izvorima za „'.$name.'“.';
            }
            AiAgentAlert::send($agent, 'drafts', 'Enciklopedija: novi predlog dopune', $name, route('admin.encyclopedia-ai.show', $suggestion), 'encyclopedia.manage');

            return 'Predlog #'.$suggestion->id.' za „'.$name.'“: '.count((array) $suggestion->payload['facts']).' podataka, '
                .count((array) ($suggestion->payload['members'] ?? [])).' članova, '.count((array) ($suggestion->payload['albums'] ?? [])).' albuma, '.count((array) $suggestion->conflicts).' razlika.';
        }, $entity, $by);
    }

    /** Validates the AI answer and stores a fill_fields suggestion (or null when nothing new and sourced came back). */
    public function storeResearch(Model $entity, string $type, array $json, array $allowed, AiAgent $agent, ?AiRun $run): ?EncyclopediaSuggestion
    {
        $verifiedFields = (array) ($entity->verified_fields ?? []);
        $facts = [];
        $conflicts = [];
        $used = [];
        foreach ((array) ($json['facts'] ?? []) as $f) {
            $field = (string) ($f['field'] ?? '');
            if (! isset(self::FACTS[$type][$field])) {
                continue;
            }
            $value = $this->cleanValue(self::FACTS[$type][$field][1], $f['value'] ?? null);
            if ($value === null || $value === '') {
                continue;
            }
            [$urls, $domains, $verified, $rel] = $this->checkSources((array) ($f['source_urls'] ?? []), $allowed, $agent);
            if (! $urls) {
                continue; // never a value without a source
            }
            $used = array_merge($used, $urls);
            $item = ['field' => $field, 'value' => $value, 'sources' => $urls, 'domains' => $domains, 'verified' => $verified, 'reliability' => $rel];
            $current = $this->valueOf($entity, $field);
            if ($current === null || $current === '' || $current === []) {
                $facts[$field] = $item;
            } elseif ($this->differs($current, $value) && ! in_array($this->column($field), $verifiedFields, true)) {
                $conflicts[$field] = $item + ['current' => is_string($current) ? Str::limit($current, 300) : $current];
            }
        }
        $lists = [];
        foreach (['members' => 'name', 'albums' => 'title', 'top_songs' => 'title', 'credits' => 'title'] as $list => $key) {
            foreach (array_slice((array) ($json[$list] ?? []), 0, 40) as $row) {
                $label = Str::limit(trim(strip_tags((string) ($row[$key] ?? ''))), 150, '');
                if ($label === '') {
                    continue;
                }
                [$urls, $domains, $verified, $rel] = $this->checkSources((array) ($row['source_urls'] ?? []), $allowed, $agent);
                if (! $urls) {
                    continue;
                }
                $used = array_merge($used, $urls);
                $clean = [$key => $label, 'sources' => $urls, 'verified' => $verified, 'reliability' => $rel];
                foreach (['role', 'label', 'format', 'composer', 'lyricist', 'arranger'] as $s) {
                    if (isset($row[$s]) && trim((string) $row[$s]) !== '') {
                        $clean[$s] = Str::limit(trim(strip_tags((string) $row[$s])), 150, '');
                    }
                }
                foreach (['from_year', 'to_year', 'year'] as $y) {
                    $clean[$y] = $this->cleanValue('year', $row[$y] ?? null);
                }
                $clean['exists'] = $this->listItemExists($entity, $list, $clean);
                if (! $clean['exists']) {
                    $lists[$list][] = $clean;
                }
            }
        }
        if (! $facts && ! $conflicts && ! $lists) {
            return null;
        }
        $sources = collect($allowed)->filter(fn ($s) => in_array($s['url'], $used, true))->map(fn ($s) => ['url' => $s['url'], 'title' => $s['title'], 'reliability' => $this->reliability($s['url'], $agent)])->values()->all();
        $verifiedCount = collect($facts)->where('verified', true)->count() + collect($lists)->flatten(1)->where('verified', true)->count();
        $all = count($facts) + collect($lists)->flatten(1)->count();

        return EncyclopediaSuggestion::create([
            'kind' => 'fill_fields', 'entity_type' => $type, 'entity_id' => $entity->getKey(), 'name' => $type === 'album' ? $entity->title : $entity->name,
            'dedupe_key' => mb_substr('fill:'.$type.':'.$entity->getKey().':'.now()->format('Ymd'), 0, 191),
            'payload' => ['facts' => $facts] + $lists + ['uncertain' => array_slice(array_map(fn ($u) => Str::limit(strip_tags((string) $u), 300, ''), (array) ($json['uncertain'] ?? [])), 0, 15)],
            'conflicts' => $conflicts, 'sources' => $sources, 'confidence' => $all ? (int) round($verifiedCount / $all * 100) : 0,
            'origin' => 'encyclopedia', 'ai_run_id' => $run?->id,
        ]);
    }

    private function listItemExists(Model $entity, string $list, array $row): bool
    {
        if (! $entity instanceof Artist && ! $entity instanceof Album) {
            return false;
        }

        return match ($list) {
            'members' => ($m = $this->findByName('artist', $row['name'])) && ArtistMember::where('band_id', $entity->id)->where('member_id', $m->id)->exists(),
            'albums' => $entity instanceof Artist && (bool) $this->findByName('album', $row['title'], $entity->id),
            'top_songs' => $entity instanceof Artist && collect((array) $entity->top_songs)->contains(fn ($s) => self::nameKey((string) ($s['title'] ?? '')) === self::nameKey($row['title'])),
            default => false,
        };
    }

    private function differs(mixed $current, mixed $value): bool
    {
        if (is_numeric($current) && is_numeric($value)) {
            return (int) $current !== (int) $value;
        }

        return self::nameKey((string) $current) !== self::nameKey((string) $value);
    }

    private function cleanValue(string $kind, mixed $v): mixed
    {
        if ($v === null) {
            return null;
        }
        $s = trim(strip_tags((string) $v));

        return match ($kind) {
            'year' => preg_match('/^(1[89]\d\d|20\d\d)$/', $s) && (int) $s <= (int) date('Y') ? (int) $s : null,
            'date' => preg_match('/^(1[89]\d\d|20\d\d)-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4)) && $s <= date('Y-m-d') ? $s : null,
            'enum' => in_array($s, ['band', 'solo'], true) ? $s : null,
            'roles' => implode(',', array_values(array_intersect(array_map('trim', explode(',', Str::lower($s))), array_keys(Artist::ROLES)))) ?: null,
            'url' => preg_match('#^https?://[^\s]+$#i', $s) ? Str::limit($s, 250, '') : null,
            'text' => Str::limit($s, 3000, ''),
            'lines' => Str::limit(implode("\n", array_filter(array_map('trim', preg_split('/\R/', $s)))), 3000, ''),
            default => Str::limit($s, 150, ''),
        };
    }

    private function column(string $field): string
    {
        return preg_replace('/_(sr|en)$/', '', $field);
    }

    private function researchSchema(string $type): array
    {
        $src = ['type' => 'array', 'items' => ['type' => 'string']];
        $props = [
            'facts' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['field', 'value', 'source_urls'],
                'properties' => ['field' => ['type' => 'string', 'enum' => array_keys(self::FACTS[$type])], 'value' => ['type' => 'string'], 'source_urls' => $src]]],
            'uncertain' => ['type' => 'array', 'items' => ['type' => 'string']],
        ];
        $row = fn (array $p) => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => array_merge(array_keys($p), ['source_urls']), 'properties' => $p + ['source_urls' => $src]]];
        $int = ['type' => ['integer', 'null']];
        if ($type === 'artist') {
            $props['members'] = $row(['name' => ['type' => 'string'], 'role' => ['type' => 'string'], 'from_year' => $int, 'to_year' => $int]);
            $props['albums'] = $row(['title' => ['type' => 'string'], 'year' => $int, 'label' => ['type' => 'string'], 'format' => ['type' => 'string']]);
            $props['top_songs'] = $row(['title' => ['type' => 'string'], 'year' => $int]);
        }
        if ($type === 'album') {
            $props['credits'] = $row(['title' => ['type' => 'string'], 'composer' => ['type' => 'string'], 'lyricist' => ['type' => 'string'], 'arranger' => ['type' => 'string']]);
        }

        return ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($props), 'properties' => $props];
    }

    // ================================================================== AI: discover missing entries

    public function discover(string $entityType = 'artist', ?string $country = null, ?int $decade = null, ?User $by = null, ?int $count = null): AiRun
    {
        $agent = $this->agent();
        $entityType = isset(EncyclopediaSuggestion::ENTITY_TYPES[$entityType]) ? $entityType : 'artist';
        $count = max(1, min(20, $count ?? (int) $agent->cfg('discover_count', 8)));

        return $this->runner->run($agent, 'discover_'.$entityType, function (AiRun $run, callable $call) use ($agent, $entityType, $country, $decade, $count) {
            $existing = match ($entityType) {
                'artist' => Artist::orderBy('name')->pluck('name'),
                'album' => Album::with('artist:id,name')->get(['id', 'title', 'artist_id'])->map(fn ($a) => $a->title.' – '.$a->artist?->name),
                'label' => Label::orderBy('name')->pluck('name'),
                'festival' => Festival::orderBy('name')->pluck('name'),
            };
            $pending = EncyclopediaSuggestion::where('kind', 'new_entity')->where('entity_type', $entityType)->whereIn('status', ['pending', 'rejected'])->pluck('name');
            $slice = trim(($country ? "from $country " : 'from any ex-Yu country ').($decade ? "active / released in the {$decade}s" : '(from the beginnings to today, focus 1950–2000)'));
            $what = ['artist' => 'artists (bands, singers, composers, lyricists, producers, instrumentalists)', 'album' => 'albums', 'label' => 'record labels', 'festival' => 'music festivals'][$entityType];
            $research = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "Our encyclopedia of Yugoslav and ex-Yu popular music is missing important entries. Find $count important, well-documented $what $slice that are NOT in this list:\n"
                .Str::limit($existing->merge($pending)->unique()->implode('; '), 20000, '…')
                ."\n\nUse web search to confirm each one exists and why it matters (encyclopedias, discographic databases, reputable media). Research notes in English: for each entry the name, basic data (country, city, years, type) and the source URLs. Skip entries you cannot confirm.",
                10000, max(1, min(15, (int) $agent->cfg('max_searches', 6))), null, 'medium'));
            $allowed = $this->historian->allowedSources($research->sources);
            if (! $allowed) {
                throw new AiException('Pretraga nije vratila nijedan izvor.', 'no_sources');
            }
            $src = ['type' => 'array', 'items' => ['type' => 'string']];
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['entries'], 'properties' => ['entries' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['name', 'artist', 'kind', 'roles', 'country', 'city', 'year_from', 'year_to', 'summary_sr', 'source_urls'],
                'properties' => ['name' => ['type' => 'string'], 'artist' => ['type' => 'string'], 'kind' => ['type' => 'string'], 'roles' => ['type' => 'string'], 'country' => ['type' => 'string'], 'city' => ['type' => 'string'],
                    'year_from' => ['type' => ['integer', 'null']], 'year_to' => ['type' => ['integer', 'null']], 'summary_sr' => ['type' => 'string'], 'source_urls' => $src],
            ]]]];
            $res = $call(new AiRequest($agent->modelId(), self::SYSTEM,
                "From the notes, list the confirmed entries ($entityType). artist = the performer (albums only, else empty). kind = band or solo (artists only). roles = comma list of ".implode(', ', array_keys(Artist::ROLES))." (people only). year_from/year_to = founding/birth or release year and end year when known. summary_sr = 1–2 sentences in Serbian (Latin). source_urls only from the allowed list.\n\nNOTES:\n"
                .Str::limit($research->text, 20000)."\n\nALLOWED URLS:\n".implode("\n", array_keys($allowed)), 6000, null, $schema, 'low'));
            $added = 0;
            $skipped = 0;
            foreach ((array) ($res->json['entries'] ?? []) as $e) {
                $s = $this->storeNewEntity($entityType, $e, $allowed, $agent, $run, 'encyclopedia');
                $s ? $added++ : $skipped++;
            }

            return "Predloženo novih odrednica ($entityType): $added (preskočeno – već postoje ili bez izvora: $skipped).";
        }, null, $by);
    }

    /**
     * Stores a "new entry" suggestion after the duplicate check (existing entries, aliases, pending and rejected suggestions).
     * Used by discovery and by the trivia agent for artists mentioned in a story but missing from the encyclopedia.
     */
    public function storeNewEntity(string $entityType, array $e, array $allowed, ?AiAgent $agent, ?AiRun $run, string $origin, ?AiDraft $draft = null): ?EncyclopediaSuggestion
    {
        $agent ??= $this->agent();
        $name = Str::limit(trim(strip_tags((string) ($e['name'] ?? ''))), 150, '');
        $artistName = Str::limit(trim(strip_tags((string) ($e['artist'] ?? ''))), 150, '');
        if ($name === '' || mb_strlen($name) < 2) {
            return null;
        }
        $artist = $entityType === 'album' && $artistName !== '' ? $this->findByName('artist', $artistName) : null;
        if ($this->findByName($entityType, $name, $artist?->id)) {
            return null;
        }
        $key = mb_substr('new:'.$entityType.':'.self::nameKey(($artistName ? $artistName.' ' : '').$name), 0, 191);
        if (EncyclopediaSuggestion::where('dedupe_key', $key)->exists()) {
            return null;
        }
        [$urls, $domains, $verified, $rel] = $this->checkSources((array) ($e['source_urls'] ?? []), $allowed, $agent);
        if (! $urls) {
            return null;
        }
        $facts = array_filter([
            'kind' => $entityType === 'artist' ? $this->cleanValue('enum', $e['kind'] ?? null) : null,
            'roles' => $entityType === 'artist' ? $this->cleanValue('roles', $e['roles'] ?? null) : null,
            'country' => $this->normalizeCountry((string) ($e['country'] ?? '')) ?? (trim((string) ($e['country'] ?? '')) !== '' ? Str::limit(trim(strip_tags((string) $e['country'])), 80, '') : null),
            'city' => trim((string) ($e['city'] ?? '')) !== '' ? Str::limit(trim(strip_tags((string) $e['city'])), 80, '') : null,
            'year_from' => $this->cleanValue('year', $e['year_from'] ?? null),
            'year_to' => $this->cleanValue('year', $e['year_to'] ?? null),
            'summary_sr' => trim((string) ($e['summary_sr'] ?? '')) !== '' ? Str::limit(trim(strip_tags((string) $e['summary_sr'])), 1000, '') : null,
        ], fn ($v) => $v !== null && $v !== '');

        return EncyclopediaSuggestion::create([
            'kind' => 'new_entity', 'entity_type' => $entityType, 'entity_id' => null, 'name' => $name, 'dedupe_key' => $key,
            'payload' => ['facts' => $facts, 'artist' => $artistName ?: null, 'artist_id' => $artist?->id, 'verified' => $verified, 'domains' => $domains],
            'sources' => collect($urls)->map(fn ($u) => ['url' => $u, 'title' => $allowed[$this->historian->normUrl($u)]['title'] ?? '', 'reliability' => $this->reliability($u, $agent)])->all(),
            'confidence' => $verified ? max(60, $rel) : min(55, $rel), 'origin' => $origin, 'ai_draft_id' => $draft?->id, 'ai_run_id' => $run?->id,
        ]);
    }

    // ================================================================== review: apply / reject

    /**
     * Applies a suggestion. $accept = keys the editor ticked: "fact:<field>", "conflict:<field>", "<list>:<index>".
     * Empty fields are filled; a conflicting (non-empty) value is replaced only when the editor ticked it.
     * Every written value gets its sources; fields written here become editor-verified.
     */
    public function apply(EncyclopediaSuggestion $s, User $user, ?array $accept = null): array
    {
        if ($s->status !== 'pending') {
            throw new \RuntimeException(__('Predlog je već obrađen.'));
        }
        $applied = match ($s->kind) {
            'new_entity' => $this->applyNew($s),
            'fill_fields' => $this->applyFill($s, $accept ?? $this->defaultAccept($s)),
            default => ['note' => 'Duplikat je označen kao pregledan – spajanje radi urednik ručno.'],
        };
        $s->forceFill(['status' => 'applied', 'applied' => $applied, 'reviewed_by' => $user->id, 'reviewed_at' => now()])->save();
        Cache::forget('encyclopedia.report');
        Audit::log('encyclopedia_suggestion_applied', $s, sr_text('Enciklopedija: primenjen predlog #:id (:name)', ['id' => $s->id, 'name' => $s->name]));

        return $applied;
    }

    /** By default only verified facts and new list items are ticked; conflicts and unconfirmed facts need an explicit tick. */
    public function defaultAccept(EncyclopediaSuggestion $s): array
    {
        $keys = [];
        foreach ((array) data_get($s->payload, 'facts', []) as $f => $item) {
            if (! empty($item['verified'])) {
                $keys[] = 'fact:'.$f;
            }
        }
        foreach (['members', 'albums', 'top_songs', 'credits'] as $list) {
            foreach ((array) data_get($s->payload, $list, []) as $i => $row) {
                if (! empty($row['verified'])) {
                    $keys[] = $list.':'.$i;
                }
            }
        }

        return $keys;
    }

    public function reject(EncyclopediaSuggestion $s, User $user, ?string $note = null): void
    {
        if ($s->status !== 'pending') {
            throw new \RuntimeException(__('Predlog je već obrađen.'));
        }
        $s->forceFill(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note ? Str::limit($note, 490, '') : null])->save();
        Audit::log('encyclopedia_suggestion_rejected', $s, sr_text('Enciklopedija: odbijen predlog #:id (:name)', ['id' => $s->id, 'name' => $s->name]));
    }

    private function applyNew(EncyclopediaSuggestion $s): array
    {
        $f = (array) data_get($s->payload, 'facts', []);
        $artistId = data_get($s->payload, 'artist_id') ?: ($s->entity_type === 'album' && data_get($s->payload, 'artist') ? $this->findByName('artist', (string) data_get($s->payload, 'artist'))?->id : null);
        if ($existing = $this->findByName($s->entity_type, $s->name, $artistId)) {
            $s->forceFill(['entity_id' => $existing->getKey()])->save();

            return ['note' => 'Odrednica u međuvremenu već postoji – ništa nije dodato.', 'id' => $existing->getKey()];
        }
        $desc = ! empty($f['summary_sr']) ? ['sr' => $f['summary_sr']] : null;
        $m = match ($s->entity_type) {
            'artist' => Artist::create(['name' => $s->name, 'slug' => $this->slug(Artist::class, $s->name), 'kind' => $f['kind'] ?? 'band', 'roles' => $f['roles'] ?? null,
                'country' => $f['country'] ?? null, 'city' => $f['city'] ?? null,
                'active_from' => ($f['kind'] ?? 'band') === 'band' ? ($f['year_from'] ?? null) : null, 'active_to' => ($f['kind'] ?? 'band') === 'band' ? ($f['year_to'] ?? null) : null,
                'birth_year' => ($f['kind'] ?? 'band') === 'solo' ? ($f['year_from'] ?? null) : null, 'bio' => $desc]),
            'album' => $artistId ? Album::create(['artist_id' => $artistId, 'title' => $s->name, 'slug' => $this->slug(Album::class, $s->name), 'release_year' => $f['year_from'] ?? null, 'description' => $desc]) : null,
            'label' => Label::create(['name' => $s->name, 'slug' => $this->slug(Label::class, $s->name), 'city' => $f['city'] ?? null, 'country' => $f['country'] ?? null,
                'founded_year' => $f['year_from'] ?? null, 'defunct_year' => $f['year_to'] ?? null, 'description' => $desc]),
            'festival' => Festival::create(['name' => $s->name, 'slug' => $this->slug(Festival::class, $s->name), 'city' => $f['city'] ?? null, 'country' => $f['country'] ?? null,
                'first_year' => $f['year_from'] ?? null, 'last_year' => $f['year_to'] ?? null, 'description' => $desc]),
            default => null,
        };
        if (! $m) {
            throw new \RuntimeException(__('Album ne može da se doda: izvođač „:name“ nije u enciklopediji. Prvo dodajte izvođača.', ['name' => (string) data_get($s->payload, 'artist')]));
        }
        foreach ((array) $s->sources as $src) {
            $this->addSource($m, null, (string) $src['url'], (string) ($src['title'] ?? ''), $s->ai_run_id);
        }
        $s->forceFill(['entity_id' => $m->getKey()])->save();
        if ($m instanceof Artist || $m instanceof Album) {
            $m->forceFill(['completeness' => $this->score($m)])->saveQuietly();
        }

        return ['created' => $s->entity_type, 'id' => $m->getKey()];
    }

    private function applyFill(EncyclopediaSuggestion $s, array $accept): array
    {
        $m = $s->entity();
        if (! $m) {
            throw new \RuntimeException(__('Odrednica više ne postoji.'));
        }
        $done = ['fields' => [], 'members' => [], 'albums' => [], 'top_songs' => [], 'credits' => [], 'skipped' => []];
        $verified = (array) ($m->verified_fields ?? []);
        $write = function (string $field, array $item, bool $overwrite) use ($m, &$done, &$verified, $s) {
            $col = $this->column($field);
            $current = $this->valueOf($m, $field);
            $empty = $current === null || $current === '' || $current === [];
            if (! $empty && ! $overwrite) {
                $done['skipped'][] = $field;

                return;
            }
            if (preg_match('/^(bio|awards|trivia|description)_(sr|en)$/', $field, $x)) {
                $val = $x[1] === 'bio' || $x[1] === 'description' ? '<p>'.nl2br(e($item['value'])).'</p>' : $item['value'];
                $m->setTranslation($x[1], $x[2], $x[1] === 'bio' || $x[1] === 'description' ? $this->sanitizer->clean($val) : $val);
            } elseif ($field === 'aliases') {
                $m->aliases = trim(implode("\n", array_unique(array_filter(array_merge(preg_split('/\R/', (string) $m->aliases), preg_split('/\R/', (string) $item['value']))))));
            } elseif ($field === 'label' && $m instanceof Album) {
                $label = $this->findByName('label', (string) $item['value']);
                $label ? $m->label_id = $label->id : $m->label = $item['value'];
            } else {
                $m->setAttribute($field, $item['value']);
            }
            $verified[] = $col;
            foreach ((array) $item['sources'] as $u) {
                $this->addSource($m, $col, $u, '', $s->ai_run_id);
            }
            $done['fields'][] = $field;
        };
        foreach ((array) data_get($s->payload, 'facts', []) as $field => $item) {
            if (in_array('fact:'.$field, $accept, true)) {
                $write($field, $item, false);
            }
        }
        foreach ((array) $s->conflicts as $field => $item) {
            if (in_array('conflict:'.$field, $accept, true)) {
                $write($field, $item, true);
            }
        }
        $m->verified_fields = array_values(array_unique($verified));
        $m->researched_at ??= now();
        $m->save();

        foreach ((array) data_get($s->payload, 'members', []) as $i => $row) {
            if (! $m instanceof Artist || ! in_array('members:'.$i, $accept, true)) {
                continue;
            }
            $person = $this->findByName('artist', $row['name']) ?? Artist::create(['name' => $row['name'], 'slug' => $this->slug(Artist::class, $row['name']), 'kind' => 'solo', 'roles' => $this->roleFromText((string) ($row['role'] ?? ''))]);
            ArtistMember::firstOrCreate(['band_id' => $m->id, 'member_id' => $person->id], ['role' => $row['role'] ?? null, 'from_year' => $row['from_year'] ?? null, 'to_year' => $row['to_year'] ?? null,
                'sort_order' => (int) ArtistMember::where('band_id', $m->id)->max('sort_order') + 1]);
            foreach ((array) $row['sources'] as $u) {
                $this->addSource($m, 'members', $u, '', $s->ai_run_id);
            }
            $done['members'][] = $row['name'];
        }
        foreach ((array) data_get($s->payload, 'albums', []) as $i => $row) {
            if (! $m instanceof Artist || ! in_array('albums:'.$i, $accept, true) || $this->findByName('album', $row['title'], $m->id)) {
                continue;
            }
            $label = ! empty($row['label']) ? $this->findByName('label', $row['label']) : null;
            $album = Album::create(['artist_id' => $m->id, 'title' => $row['title'], 'slug' => $this->slug(Album::class, $m->name.' '.$row['title']), 'release_year' => $row['year'] ?? null,
                'label' => $label ? null : ($row['label'] ?? null), 'label_id' => $label?->id, 'format' => $row['format'] ?? null]);
            foreach ((array) $row['sources'] as $u) {
                $this->addSource($album, null, $u, '', $s->ai_run_id);
            }
            $done['albums'][] = $row['title'];
        }
        if ($m instanceof Artist) {
            $songs = (array) ($m->top_songs ?? []);
            foreach ((array) data_get($s->payload, 'top_songs', []) as $i => $row) {
                if (in_array('top_songs:'.$i, $accept, true) && ! collect($songs)->contains(fn ($x) => self::nameKey((string) ($x['title'] ?? '')) === self::nameKey($row['title']))) {
                    $songs[] = ['title' => $row['title'], 'year' => $row['year'] ?? null];
                    $done['top_songs'][] = $row['title'];
                    foreach ((array) $row['sources'] as $u) {
                        $this->addSource($m, 'top_songs', $u, '', $s->ai_run_id);
                    }
                }
            }
            $m->forceFill(['top_songs' => $songs ?: null])->saveQuietly();
        }
        foreach ((array) data_get($s->payload, 'credits', []) as $i => $row) {
            if (! $m instanceof Album || ! in_array('credits:'.$i, $accept, true)) {
                continue;
            }
            $track = Track::where('artist_id', $m->artist_id)->get(['id', 'title', 'composer', 'lyricist', 'arranger'])->first(fn ($t) => self::nameKey($t->title) === self::nameKey($row['title']));
            if (! $track) {
                continue;
            }
            foreach (['composer', 'lyricist', 'arranger'] as $c) {
                if (! empty($row[$c]) && empty($track->{$c})) {
                    $track->{$c} = $row[$c];
                }
            }
            $track->save();
            foreach ((array) $row['sources'] as $u) {
                $this->addSource($track, 'credits', $u, '', $s->ai_run_id);
            }
            $done['credits'][] = $row['title'];
        }
        if ($m instanceof Artist || $m instanceof Album) {
            $m->forceFill(['completeness' => $this->score($m->fresh())])->saveQuietly();
        }

        return $done;
    }

    public function addSource(Model $m, ?string $field, string $url, string $title = '', ?int $runId = null): void
    {
        if (! preg_match('#^https?://#i', $url)) {
            return;
        }
        EncyclopediaSource::firstOrCreate(
            ['subject_type' => $m->getMorphClass(), 'subject_id' => $m->getKey(), 'field' => $field, 'url' => Str::limit($url, 500, '')],
            ['title' => Str::limit($title, 250, '') ?: null, 'domain' => EncyclopediaSource::domainOf($url), 'reliability' => $this->reliability($url), 'origin' => $runId ? 'ai' : 'editor', 'ai_run_id' => $runId],
        );
    }

    private function roleFromText(string $t): ?string
    {
        $t = Str::lower(Str::ascii($t));
        $map = ['bas' => 'bassist', 'gitar' => 'guitarist', 'guitar' => 'guitarist', 'bubanj' => 'drummer', 'bubnj' => 'drummer', 'drum' => 'drummer', 'klavijat' => 'keyboardist', 'keyboard' => 'keyboardist',
            'vokal' => 'singer', 'vocal' => 'singer', 'pevac' => 'singer', 'pevacica' => 'female_singer', 'kompoz' => 'composer', 'producent' => 'producer', 'producer' => 'producer', 'aranz' => 'arranger', 'tekst' => 'lyricist'];
        $roles = [];
        foreach ($map as $needle => $role) {
            if (str_contains($t, $needle)) {
                $roles[$role] = true;
            }
        }
        if (isset($roles['female_singer'])) {
            unset($roles['singer']);
        }

        return $roles ? implode(',', array_keys($roles)) : null;
    }

    private function slug(string $class, string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'odrednica', 160, '');
        $slug = $base;
        for ($i = 2; $class::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    // ================================================================== schedule

    /**
     * Called every hour by the scheduler; works once a night at the configured hour:
     * completeness scores, duplicate scan, research of the weakest entries and (Mondays) discovery of missing entries.
     * A cache lock prevents two runs at the same time (scheduler + button).
     */
    public function runScheduled(bool $force = false): ?string
    {
        $agent = $this->agent();
        if (! $force && (! $agent->cfg('schedule_on', true) || now()->hour !== (int) $agent->cfg('run_hour', 3))) {
            return null;
        }
        if (! module_enabled('encyclopedia')) {
            return null;
        }
        $last = AiRun::where('agent', $agent->key)->where('task', 'nightly')->latest('id')->value('created_at');
        if (! $force && $last && $last->gt(now()->subHours(20))) {
            return null;
        }
        $lock = Cache::lock('ai-encyclopedia-nightly', 3600);
        if (! $lock->get()) {
            return null;
        }
        try {
            AiRun::create(['agent' => $agent->key, 'task' => 'nightly', 'status' => 'success', 'model' => '', 'summary' => now()->format('Y-m-d')]);
            $out = ['Ocena kompletnosti: '.$this->refreshScores().' odrednica', 'Mogući duplikati: '.$this->findDuplicates()];
            Cache::forget('encyclopedia.report');
            if (! $agent->isActive() || $this->runner->blockReason($agent)) {
                return implode(' | ', $out);
            }
            $n = max(0, min(20, (int) $agent->cfg('research_per_day', 4)));
            $again = now()->subDays(max(7, (int) $agent->cfg('research_again_after_days', 120)));
            $busy = EncyclopediaSuggestion::where('status', 'pending')->where('kind', 'fill_fields')->where('entity_type', 'artist')->pluck('entity_id');
            $todo = Artist::where('completeness', '<', 90)->whereNotIn('id', $busy)->where(fn ($q) => $q->whereNull('researched_at')->orWhere('researched_at', '<', $again))
                ->withSum('tracks', 'play_count')->orderByDesc('tracks_sum_play_count')->orderBy('completeness')->limit($n)->get();
            foreach ($todo as $artist) {
                $run = $this->research($artist);
                $out[] = $run->status.': '.Str::limit((string) ($run->summary ?? $run->error), 120);
                if ($run->status === 'blocked') {
                    break;
                }
            }
            if ($agent->cfg('discover_weekly', true) && now()->isMonday()) {
                $slices = collect(['artist', 'album', 'label', 'festival'])->crossJoin(array_merge(self::COUNTRIES, [null]))->all();
                [$type, $country] = $slices[(int) now()->weekOfYear % count($slices)];
                $out[] = $this->discover($type, $country)->summary;
            }

            return implode(' | ', array_filter($out));
        } finally {
            $lock->release();
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\AdPlacement;
use App\Models\Category;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\StreamSetting;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Database\Seeder;

/**
 * Structural data only (settings, menus, sections, categories, legal pages, ad placements).
 * No fake songs, fake articles or fake "now playing" information is seeded.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        Audit::withoutAudit(function () {
            $this->call(RolesAndPermissionsSeeder::class);
            $this->settings();
            $this->categories();
            $this->genres();
            $this->pages();
            $this->menus();
            $this->homeSections();
            static::addRetroSections();
            \App\Models\AiAgent::ensureDefaults();
            $this->placements();
            StreamSetting::current();
        });
        app(Settings::class)->flush();
    }

    private function settings(): void
    {
        foreach (config('exyu_settings') as $group => $def) {
            foreach ($def['fields'] as $key => $field) {
                if (! SiteSetting::where('key', $key)->exists() && array_key_exists('default', $field)) {
                    SiteSetting::create(['key' => $key, 'value' => json_encode($field['default'], JSON_UNESCAPED_UNICODE), 'group' => $group]);
                }
            }
        }
        foreach (collect(config('modules'))->reject(fn ($m) => ($m['core'] ?? false) || ($m['status'] ?? 'ready') !== 'ready')->keys() as $m) {
            SiteSetting::firstOrCreate(['key' => 'modules.'.$m], ['value' => 'true', 'group' => 'modules']);
        }
    }

    private function categories(): void
    {
        $cats = [
            ['ExYu muzička istorija', 'ExYu music history', 'exyu-muzicka-istorija', 'exyu-music-history'],
            ['Legendarni izvođači', 'Legendary artists', 'legendarni-izvodjaci', 'legendary-artists'],
            ['Kultni albumi', 'Cult albums', 'kultni-albumi', 'cult-albums'],
            ['Zanimljivosti o pesmama', 'Song stories', 'zanimljivosti-o-pesmama', 'song-stories'],
            ['Muzičke grupe', 'Bands', 'muzicke-grupe', 'bands'],
            ['Koncerti i festivali', 'Concerts and festivals', 'koncerti-i-festivali', 'concerts-and-festivals'],
            ['Osamdesete', 'The eighties', 'osamdesete', 'the-eighties'],
            ['Devedesete', 'The nineties', 'devedesete', 'the-nineties'],
            ['Dvehiljadite', 'The two-thousands', 'dvehiljadite', 'the-2000s'],
            ['Muzičke godišnjice', 'Music anniversaries', 'muzicke-godisnjice', 'music-anniversaries'],
        ];
        foreach ($cats as $i => [$sr, $en, $ssr, $sen]) {
            if (! Category::where('slug->sr', $ssr)->exists()) {
                Category::create(['name' => ['sr' => $sr, 'en' => $en], 'slug' => ['sr' => $ssr, 'en' => $sen], 'sort_order' => $i, 'is_active' => true, 'translation_status' => ['sr' => 'published', 'en' => 'published']]);
            }
        }
    }

    private function genres(): void
    {
        foreach ([['pop', 'Pop', 'Pop'], ['rock', 'Rock', 'Rock'], ['zabavna', 'Zabavna', 'Easy listening'], ['evergreen', 'Evergreen', 'Evergreen'], ['new-wave', 'Novi talas', 'New wave'], ['pop-rock', 'Pop-rock', 'Pop rock']] as [$slug, $sr, $en]) {
            Genre::firstOrCreate(['slug' => $slug], ['name' => ['sr' => $sr, 'en' => $en]]);
        }
    }

    private function block(string $type, array $data): array
    {
        return ['id' => bin2hex(random_bytes(6)), 'type' => $type, 'data' => $data];
    }

    private function pages(): void
    {
        $pages = [
            'about' => [['sr' => 'O nama', 'en' => 'About us'], ['sr' => 'o-nama', 'en' => 'about-us'],
                ['sr' => [$this->block('heading', ['text' => 'ExYu Radio', 'level' => 'h2']), $this->block('text', ['html' => '<p>ExYu Radio je internet radio stanica posvećena pop, rock, zabavnoj i evergreen muzici sa prostora bivše Jugoslavije – hitovima osamdesetih, devedesetih, dvehiljaditih i svih generacija.</p><p>Ovaj tekst možete izmeniti u administraciji: <em>Sadržaj → Stranice → O nama</em>.</p>'])],
                    'en' => [$this->block('heading', ['text' => 'ExYu Radio', 'level' => 'h2']), $this->block('text', ['html' => '<p>ExYu Radio is an internet radio station dedicated to pop, rock and evergreen music from the former Yugoslavia – the hits of the eighties, nineties, two-thousands and every generation.</p><p>Edit this text in the admin panel: <em>Content → Pages → About us</em>.</p>'])]]],
            'privacy' => [['sr' => 'Politika privatnosti', 'en' => 'Privacy policy'], ['sr' => 'politika-privatnosti', 'en' => 'privacy-policy'],
                ['sr' => [$this->block('text', ['html' => '<p><strong>Napomena:</strong> ovo je polazni tekst koji pre objavljivanja treba da pregleda i prilagodi vlasnik sajta.</p><h3>Koje podatke prikupljamo</h3><p>Kada pošaljete poruku, pozdrav ili muzičku želju čuvamo ime (ili nadimak), opcioni grad/državu i tekst poruke. IP adrese ne čuvamo u izvornom obliku već isključivo kao jednosmerni heš radi zaštite od zloupotrebe. Kontakt formular čuva ime, email i poruku.</p><h3>Analitika</h3><p>Interna statistika poseta ne koristi kolačiće. Google Analytics se učitava tek nakon vašeg pristanka.</p><h3>Brisanje podataka</h3><p>Zahtev za brisanje podataka pošaljite putem kontakt stranice.</p>'])],
                    'en' => [$this->block('text', ['html' => '<p><strong>Note:</strong> this is a starter text that the site owner must review and adapt before publishing.</p><h3>What we collect</h3><p>When you send a message, greeting or song request we store your name (or nickname), optional city/country and the message. IP addresses are never stored in plain form, only as a one-way hash for abuse protection. The contact form stores name, email and message.</p><h3>Analytics</h3><p>Internal visit statistics use no cookies. Google Analytics is only loaded after your consent.</p><h3>Data deletion</h3><p>Send a deletion request through the contact page.</p>'])]]],
            'cookies' => [['sr' => 'Kolačići', 'en' => 'Cookies'], ['sr' => 'kolacici', 'en' => 'cookies'],
                ['sr' => [$this->block('text', ['html' => '<p>Sajt koristi neophodne kolačiće (sesija, CSRF zaštita, izbor jezika, pristanak). Analitički i reklamni kolačići (Google Analytics, AdSense) koriste se samo uz vaš pristanak.</p>'])],
                    'en' => [$this->block('text', ['html' => '<p>This site uses essential cookies (session, CSRF protection, language, consent). Analytics and advertising cookies (Google Analytics, AdSense) are only used with your consent.</p>'])]]],
            'terms' => [['sr' => 'Uslovi korišćenja', 'en' => 'Terms of use'], ['sr' => 'uslovi-koriscenja', 'en' => 'terms-of-use'],
                ['sr' => [$this->block('text', ['html' => '<p><strong>Napomena:</strong> polazni tekst – prilagodite ga pre objavljivanja.</p><p>Slanjem poruke potvrđujete da je sadržaj vaš i da ne vređa druge. Redakcija zadržava pravo da ne objavi ili ukloni bilo koju poruku.</p>'])],
                    'en' => [$this->block('text', ['html' => '<p><strong>Note:</strong> starter text – adapt it before publishing.</p><p>By sending a message you confirm the content is yours and does not offend others. The editors may decline or remove any message.</p>'])]]],
            'advertising' => [['sr' => 'Oglašavanje', 'en' => 'Advertising'], ['sr' => 'oglasavanje', 'en' => 'advertising'],
                ['sr' => [$this->block('text', ['html' => '<p>Želite da se vaš brend čuje među ljubiteljima ExYu muzike? Dostupne su banner pozicije na sajtu (hero, sidebar, članci, footer, mobilni). Kontaktirajte nas za ponudu.</p>']), $this->block('contact_form', [])],
                    'en' => [$this->block('text', ['html' => '<p>Want your brand to be heard by ExYu music lovers? Banner positions are available on the site (hero, sidebar, articles, footer, mobile). Contact us for an offer.</p>']), $this->block('contact_form', [])]]],
        ];
        foreach ($pages as [$title, $slug, $blocks]) {
            if (! Page::where('slug->sr', $slug['sr'])->exists()) {
                Page::create(['title' => $title, 'slug' => $slug, 'blocks' => $blocks, 'status' => 'published', 'published_at' => now(), 'is_system' => true,
                    'translation_status' => ['sr' => 'published', 'en' => 'published']]);
            }
        }
    }

    private function item(Menu $menu, array $label, string $type, ?string $target, int $order, ?int $parent = null, ?array $url = null): MenuItem
    {
        return MenuItem::create(['menu_id' => $menu->id, 'parent_id' => $parent, 'label' => $label, 'type' => $type, 'target' => $target, 'url' => $url, 'sort_order' => $order, 'is_active' => true]);
    }

    private function menus(): void
    {
        $header = Menu::firstOrCreate(['location' => 'header'], ['name' => 'Glavna navigacija']);
        if ($header->items()->doesntExist()) {
            $this->item($header, ['sr' => 'Početna', 'en' => 'Home'], 'route', 'home', 0);
            $this->item($header, ['sr' => 'Magazin', 'en' => 'Magazine'], 'route', 'magazine', 1);
            $this->item($header, ['sr' => 'Top lista', 'en' => 'Top chart'], 'route', 'chart', 2);
            $this->item($header, ['sr' => 'Muzičke želje', 'en' => 'Requests'], 'route', 'requests', 3);
            $this->item($header, ['sr' => 'Poruke', 'en' => 'Messages'], 'route', 'messages', 4);
            $more = $this->item($header, ['sr' => 'Još', 'en' => 'More'], 'url', null, 5, null, ['sr' => '#', 'en' => '#']);
            $this->item($header, ['sr' => 'Muzička arhiva', 'en' => 'Music archive'], 'route', 'archive', 0, $more->id);
            $this->item($header, ['sr' => 'Istorija emitovanja', 'en' => 'Played history'], 'route', 'history', 1, $more->id);
            $this->item($header, ['sr' => 'Slušaj uživo', 'en' => 'Listen live'], 'route', 'live', 4, $more->id);
            $this->item($header, ['sr' => 'Trenutno se emituje', 'en' => 'Now playing'], 'route', 'now_playing', 5, $more->id);
            $this->item($header, ['sr' => 'Zanimljivosti', 'en' => 'Facts'], 'route', 'facts', 2, $more->id);
            $this->item($header, ['sr' => 'Kontakt', 'en' => 'Contact'], 'route', 'contact', 3, $more->id);
        }
        $footer = Menu::firstOrCreate(['location' => 'footer'], ['name' => 'Footer – radio']);
        if ($footer->items()->doesntExist()) {
            $this->item($footer, ['sr' => 'Magazin', 'en' => 'Magazine'], 'route', 'magazine', 0);
            $this->item($footer, ['sr' => 'Top lista', 'en' => 'Top chart'], 'route', 'chart', 1);
            $this->item($footer, ['sr' => 'Muzička arhiva', 'en' => 'Music archive'], 'route', 'archive', 2);
            $this->item($footer, ['sr' => 'Istorija emitovanja', 'en' => 'Played history'], 'route', 'history', 3);
            $about = Page::where('slug->sr', 'o-nama')->first();
            if ($about) {
                $this->item($footer, ['sr' => 'O nama', 'en' => 'About us'], 'page', (string) $about->id, 4);
            }
        }
        $legal = Menu::firstOrCreate(['location' => 'footer_legal'], ['name' => 'Footer – pravne informacije']);
        if ($legal->items()->doesntExist()) {
            $i = 0;
            foreach (['politika-privatnosti', 'kolacici', 'uslovi-koriscenja', 'oglasavanje'] as $slug) {
                $p = Page::where('slug->sr', $slug)->first();
                if ($p) {
                    $this->item($legal, $p->title, 'page', (string) $p->id, $i++);
                }
            }
            $this->item($legal, ['sr' => 'Kontakt', 'en' => 'Contact'], 'route', 'contact', $i);
        }
    }

    private function homeSections(): void
    {
        if (HomeSection::exists()) {
            return;
        }
        $sections = [
            ['player', ['sr' => 'Slušajte uživo', 'en' => 'Listen live'], null, []],
            ['ad', null, null, ['placement' => 'hero']],
            ['now_playing', ['sr' => 'Emitovanje', 'en' => 'On air'], ['sr' => 'Trenutno, sledeće i prethodno emitovane pesme', 'en' => 'Now, next and recently played'], []],
            ['requests', ['sr' => 'Muzičke želje', 'en' => 'Song requests'], ['sr' => 'Poželite pesmu i posvetite je nekome', 'en' => 'Request a song and dedicate it'], []],
            ['live_feed', ['sr' => 'Live feed slušalaca', 'en' => 'Listeners live feed'], ['sr' => 'Pozdravi, poruke i posvete', 'en' => 'Greetings, messages and dedications'], []],
            ['latest_articles', ['sr' => 'ExYu magazin', 'en' => 'ExYu magazine'], ['sr' => 'Najnoviji članci', 'en' => 'Latest stories'], ['count' => 6]],
            ['chart', ['sr' => 'Top lista', 'en' => 'Top chart'], ['sr' => 'Glasajte za omiljene ExYu pesme', 'en' => 'Vote for your favourite ExYu songs'], ['count' => 10]],
            ['facts', ['sr' => 'Da li ste znali?', 'en' => 'Did you know?'], ['sr' => 'ExYu muzičke zanimljivosti', 'en' => 'ExYu music facts'], ['count' => 3]],
            ['newsletter', ['sr' => 'Budite u toku', 'en' => 'Stay tuned'], ['sr' => 'Prijavite se na ExYu Radio newsletter', 'en' => 'Subscribe to the ExYu Radio newsletter'], []],
            ['contact', ['sr' => 'Kontakt i mreže', 'en' => 'Contact & social'], null, []],
            ['ad', null, null, ['placement' => 'footer']],
        ];
        foreach ($sections as $i => [$type, $title, $subtitle, $settings]) {
            HomeSection::create(['type' => $type, 'title' => $title, 'subtitle' => $subtitle, 'settings' => $settings, 'is_active' => true, 'sort_order' => $i]);
        }
    }

    private function placements(): void
    {
        foreach ([
            ['hero', 'Hero banner', 'Ispod velikog playera na početnoj', 1200, 250],
            ['sidebar', 'Sidebar banner', 'Bočna kolona (magazin, članci)', 300, 600],
            ['article', 'Article banner', 'Unutar članka, posle teksta', 728, 90],
            ['footer', 'Footer banner', 'Iznad footera', 970, 90],
            ['mobile', 'Mobile banner', 'Prikazuje se samo na mobilnim uređajima', 320, 100],
        ] as [$code, $name, $desc, $w, $h]) {
            AdPlacement::firstOrCreate(['code' => $code], ['name' => $name, 'description' => $desc, 'width' => $w, 'height' => $h, 'is_active' => true]);
        }
    }

    /** Sections added in 1.1 (Retro Pop & Rock homepage). Idempotent: only types not present yet are added. */
    public static function addRetroSections(): void
    {
        $defs = [
            ['hero', -10, ['sr' => 'Radio koji pamti', 'en' => 'The radio that remembers'], null, []],
            ['generations', 1, ['sr' => 'Muzika koja je obeležila generacije', 'en' => 'Music that defined generations'], ['sr' => '70-e · 80-e · 90-e', 'en' => '70s · 80s · 90s'], ['count' => 5]],
            ['popular', 2, ['sr' => 'Najpopularniji izvođači i pesme', 'en' => 'Most popular artists and songs'], null, ['count' => 8, 'days' => 30]],
            ['featured', 3, ['sr' => 'Priče i zanimljivosti', 'en' => 'Stories and facts'], null, ['count' => 3, 'facts_count' => 2]],
            ['request_cta', 4, ['sr' => 'Pošalji muzičku želju', 'en' => 'Send a song request'], null, ['show_form' => true]],
        ];
        $added = [];
        foreach ($defs as [$type, $offset, $title, $subtitle, $settings]) {
            if (HomeSection::where('type', $type)->exists()) {
                continue;
            }
            $added[$type] = HomeSection::create(['type' => $type, 'title' => $title, 'subtitle' => $subtitle, 'settings' => $settings, 'is_active' => true, 'sort_order' => 999])->id;
        }
        if (! $added) {
            return;
        }
        // New order: hero, player, then the new sections, then everything else as before.
        $existing = HomeSection::whereNotIn('id', array_values($added))->orderBy('sort_order')->orderBy('id')->get();
        $order = [];
        if (isset($added['hero'])) {
            $order[] = $added['hero'];
        }
        $rest = [];
        foreach ($existing as $sec) {
            if ($sec->type === 'player' && ! in_array($sec->id, $order, true)) {
                $order[] = $sec->id;
                foreach (['generations', 'popular', 'featured', 'request_cta'] as $t) {
                    if (isset($added[$t])) {
                        $order[] = $added[$t];
                    }
                }
            } else {
                $rest[] = $sec->id;
            }
        }
        foreach (['generations', 'popular', 'featured', 'request_cta'] as $t) {
            if (isset($added[$t]) && ! in_array($added[$t], $order, true)) {
                $order[] = $added[$t];
            }
        }
        foreach (array_merge($order, $rest) as $i => $id) {
            HomeSection::whereKey($id)->update(['sort_order' => $i]);
        }
    }
}

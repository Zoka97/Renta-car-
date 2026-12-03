<?php

/*
| Module manifests (EXYU RADIO CMS 2.0).
|
| status:   ready        – implemented, can be switched on/off
|           coming_soon  – planned (docs/ARCHITECTURE-2.0.md), cannot be enabled yet; shown as "Coming Soon"
| core:     true         – part of the core, always on (cannot be disabled)
| requires: modules that must be enabled for this one to work
| phase:    implementation phase from the architecture plan (for coming_soon modules)
|
| A disabled module disappears from the admin menu, dashboard, global search and the public site,
| its routes answer 404 (public) / "module disabled" (admin) and its scheduled tasks are skipped.
| Its data stays in the database.
*/

return [
    'cms' => [
        'name' => 'Advanced CMS', 'group' => 'content', 'core' => true, 'status' => 'ready',
        'description' => 'Stranice sa page builder-om, sekcije početne, meniji, media library, galerije, prilagođena polja, revizije i zakazivanje.',
    ],
    'radio' => [
        'name' => 'Radio i streaming', 'group' => 'radio', 'core' => true, 'status' => 'ready',
        'description' => 'Podešavanja streaminga, trenutna pesma iz metapodataka, istorija emitovanja, plejliste i automation API.',
    ],
    'security' => [
        'name' => 'Bezbednost i sistem', 'group' => 'system', 'core' => true, 'status' => 'ready',
        'description' => 'Uloge i dozvole, obavezna 2FA, audit i bezbednosni log, blokada IP adresa, backup i restore, ažuriranja.',
    ],
    'magazine' => [
        'name' => 'ExYu muzički magazin', 'group' => 'content', 'status' => 'ready',
        'description' => 'Članci, kategorije, tagovi i zanimljivosti na sajtu. Isključivanjem se sakriva javni deo; članci ostaju u bazi.',
    ],
    'music_archive' => [
        'name' => 'Muzička arhiva', 'group' => 'radio', 'status' => 'ready',
        'description' => 'Javna pretraga izvođača, albuma i pesama. Istorija emitovanja se i dalje beleži.',
    ],
    'chart' => [
        'name' => 'Top lista i glasanje', 'group' => 'listeners', 'status' => 'ready',
        'description' => 'Glasanje i top lista (nedeljna/mesečna) sa arhivom rezultata.',
    ],
    'requests' => [
        'name' => 'Muzičke želje', 'group' => 'listeners', 'status' => 'ready',
        'description' => 'Forma za muzičke želje, moderacija, red želja i lista ispunjenih želja.',
    ],
    'live_feed' => [
        'name' => 'Live feed poruka', 'group' => 'listeners', 'status' => 'ready',
        'description' => 'Forma za pozdrave/poruke i javni live feed odobrenih poruka.',
    ],
    'newsletter' => [
        'name' => 'Newsletter prijave', 'group' => 'listeners', 'status' => 'ready',
        'description' => 'Prijava na newsletter (double opt-in) i izvoz liste (CSV). Slanje kampanja dolazi u fazi 4.',
    ],
    'advertising' => [
        'name' => 'Advertising Manager', 'group' => 'business', 'status' => 'ready',
        'description' => 'Oglašivači, kampanje, pozicije, prikazi i klikovi, periodi i izveštaji. Isključeno = nijedna reklama se ne prikazuje.',
    ],
    'analytics' => [
        'name' => 'Interna analitika poseta', 'group' => 'system', 'status' => 'ready',
        'description' => 'Sopstvena statistika poseta sajtu bez kolačića (kontrolna tabla).',
    ],
    'pwa' => [
        'name' => 'PWA (instalacija aplikacije)', 'group' => 'system', 'status' => 'ready',
        'description' => 'Instalacija sajta kao aplikacije (Android/iPhone), offline stranica.',
    ],
    'ai' => [
        'name' => 'AI agenti', 'group' => 'ai', 'status' => 'ready',
        'description' => 'AI istoričar (nacrti sadržaja) i AI moderator/menadžer želja, sa limitima, budžetom i kill switch-em. Isključivanjem modula nijedan agent ne radi.',
    ],

    // Planned modules (see docs/ARCHITECTURE-2.0.md). They cannot be enabled until implemented.
    'encyclopedia' => [
        'name' => 'ExYu Music Encyclopedia', 'group' => 'content', 'status' => 'coming_soon', 'phase' => 2, 'requires' => ['music_archive'],
        'description' => 'Članovi bendova, diskografije, izdavačke kuće, festivali i istorijski događaji.',
        'available' => [['admin.artists.index', 'Izvođači i bendovi'], ['admin.albums.index', 'Albumi'], ['admin.genres.index', 'Žanrovi']],
    ],
    'retro_features' => [
        'name' => 'Retro Music Features', 'group' => 'content', 'status' => 'coming_soon', 'phase' => 2, 'requires' => ['music_archive'],
        'description' => 'Pesma dana, Na današnji dan, vremenska linija, kvizovi, arhiva omota i plakata, muzička mapa, stranice po decenijama.',
        'available' => [['admin.facts.index', 'Zanimljivosti'], ['admin.chart.index', 'Top lista']],
    ],
    'automation' => [
        'name' => 'Radio Automation', 'group' => 'radio', 'status' => 'coming_soon', 'phase' => 3,
        'description' => 'Pravila rotacije po decenijama i žanrovima, kontrola ponavljanja, satni raspored, generisanje i rezervne plejliste.',
        'available' => [['admin.playlists.index', 'Plejliste'], ['admin.stream.edit', 'Automation API (sledeća pesma, red želja)'], ['admin.ai.queue.index', 'Red muzičkih želja'], ['admin.history.index', 'Istorija emitovanja']],
    ],
    'listener_analytics' => [
        'name' => 'Analitika slušanosti', 'group' => 'radio', 'status' => 'coming_soon', 'phase' => 3,
        'description' => 'Istorija broja slušalaca iz streaming servera, najslušanije pesme i izvođači, države i gradovi (GeoIP).',
        'available' => [['admin.dashboard', 'Trenutni broj slušalaca (kontrolna tabla)'], ['admin.history.index', 'Istorija emitovanja sa brojem slušalaca']],
    ],
    'community' => [
        'name' => 'Listener Community', 'group' => 'listeners', 'status' => 'coming_soon', 'phase' => 4,
        'description' => 'Nalozi slušalaca, profili, omiljene pesme, posvete, komentari, Top 20/50 i slanje newsletter kampanja.',
        'available' => [['admin.subscribers.index', 'Newsletter prijave'], ['admin.chart.index', 'Glasanje i top lista'], ['admin.users.index', 'Administratorski nalozi']],
    ],
    'seo_advanced' => [
        'name' => 'Advanced SEO', 'group' => 'content', 'status' => 'coming_soon', 'phase' => 5,
        'description' => 'SEO analiza članaka, interno povezivanje, ALT predlozi i Google Search Console.',
        'available' => [['admin.seo.index', 'SEO pregled'], ['admin.redirects.index', 'Preusmerenja'], ['admin.not-found.index', '404 nadzor']],
    ],
    'ai_seo' => [
        'name' => 'AI SEO & Website Manager', 'group' => 'ai', 'status' => 'coming_soon', 'phase' => 5, 'requires' => ['ai'],
        'description' => 'Treći AI agent: duplirani članci, predlozi tema, SEO preporuke, neispravni linkovi i nedeljni izveštaji.',
        'available' => [['admin.seo.index', 'SEO pregled'], ['admin.ai.index', 'AI agenti']],
    ],
    'monitoring' => [
        'name' => 'Monitoring i infrastruktura', 'group' => 'system', 'status' => 'coming_soon', 'phase' => 6,
        'description' => 'Nadzor streama, cron-a, reda, diska i backup-a, CDN, keš strategija i testno okruženje.',
        'available' => [['admin.system.index', 'Provera sistema i ažuriranja'], ['admin.backups.index', 'Backup'], ['admin.logs', 'Greške aplikacije']],
    ],
];

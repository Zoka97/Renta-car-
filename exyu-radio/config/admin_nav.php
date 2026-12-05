<?php

/*
| Admin Control Center navigation – the single source for the sidebar, section tabs,
| quick search over pages and the "Coming Soon" markers.
|
| item keys:
|   label, route, params (optional), perm (string|array: any of), module (optional: hidden when module is off),
|   icon (SVG path), badge (optional counter key), coming (module key: shown as Coming Soon),
|   tabs (optional: [route, label, perm, params] – rendered as section tabs on all those pages)
*/

$i = [
    'home' => 'M3 12l9-9 9 9M5 10v10h14V10',
    'bell' => 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
    'activity' => 'M22 12h-4l-3 9L9 3l-3 9H2',
    'bolt' => 'M13 2 3 14h9l-1 8 10-12h-9z',
    'radio' => 'M4 9h16v11H4zM8 9l9-5M8 15h.01M16 14.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z',
    'signal' => 'M2 12h3l3-8 4 16 4-12 2 4h4',
    'library' => 'M4 4h4v16H4zM10 4h4v16h-4zM16 5l4 1-3 14-4-1z',
    'mic' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
    'disc' => 'M12 12m-9 0a9 9 0 1 0 18 0 9 9 0 1 0-18 0M12 12m-2 0a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
    'list' => 'M4 6h12M4 12h12M4 18h8M18 14v6l4-3z',
    'cog-play' => 'M12 3v3M12 18v3M3 12h3M18 12h3M6 6l2 2M16 16l2 2M6 18l2-2M16 8l2-2M10 9v6l5-3z',
    'clock' => 'M12 7v5l3 3M21 12a9 9 0 1 1-9-9',
    'doc' => 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5',
    'magazine' => 'M4 4h12v16H4zM16 8h4v10a2 2 0 0 1-2 2M8 8h4M8 12h4M8 16h4',
    'book' => 'M4 19V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2zM20 19v2H6',
    'tag' => 'M3 12V3h9l9 9-9 9z',
    'image' => 'M3 5h18v14H3zM3 15l5-5 4 4 3-3 6 6',
    'page' => 'M6 2h9l5 5v15H6zM14 2v6h6',
    'search' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4',
    'chat' => 'M4 4h16v12H7l-3 3z',
    'note' => 'M9 18V5l11-2v13M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM20 16a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
    'shield-check' => 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z',
    'users' => 'M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    'mail' => 'M4 4h16v16H4zM4 8l8 5 8-5',
    'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
    'robot' => 'M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3v-6a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4zM9 13h.01M15 13h.01',
    'pen' => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
    'seo' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4M8 11l2 2 4-4',
    'log' => 'M5 3h14v18H5zM9 7h6M9 11h6M9 15h4',
    'coin' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM15 9.5C15 8.1 13.7 7 12 7s-3 1.1-3 2.5S10.3 12 12 12s3 1.1 3 2.5S13.7 17 12 17s-3-1.1-3-2.5M12 5v2M12 17v2',
    'rules' => 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
    'building' => 'M3 21h18M5 21V7l7-4 7 4v14',
    'megaphone' => 'M3 11l15-6v14L3 13zM7 13v5',
    'layout' => 'M3 3h18v18H3zM3 9h18M9 21V9',
    'palette' => 'M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.6 0-.5-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.7-1.6 1.6-1.6H16a5 5 0 0 0 5-5c0-4.1-4-7.6-9-7.6zM7.5 12a1 1 0 1 1 0-2 1 1 0 0 1 0 2zM10 8a1 1 0 1 1 0-2 1 1 0 0 1 0 2zM14 8a1 1 0 1 1 0-2 1 1 0 0 1 0 2z',
    'brush' => 'M18 3l3 3-9 9-3-3zM9 12l-4 4a2 2 0 0 0 0 3 3 3 0 0 0 4 0l3-4',
    'blocks' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    'menu' => 'M4 6h16M4 12h16M4 18h16',
    'type' => 'M4 7V4h16v3M9 20h6M12 4v16',
    'key' => 'M15 7a4 4 0 1 1-3.9 5H3v3h3v3h3v-3h2.1A4 4 0 0 1 15 7z',
    'plug' => 'M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4',
    'lock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4',
    'database' => 'M4 4h16v6H4zM4 14h16v6H4zM8 7h.01M8 17h.01',
    'sliders' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
    'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18',
    'help' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01',
    'refresh' => 'M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5',
];

return [
    // 1
    'Kontrolna tabla' => [
        ['label' => 'Pregled', 'route' => 'admin.dashboard', 'perm' => 'dashboard.view', 'icon' => $i['home']],
        ['label' => 'Obaveštenja', 'route' => 'admin.notifications.index', 'perm' => null, 'icon' => $i['bell'], 'badge' => 'notifications',
            'tabs' => [['admin.notifications.index', 'Obaveštenja', null], ['admin.notifications.rules', 'Pravila i dostava', 'notifications.manage'], ['admin.workflows.edit', 'Radni tokovi', 'notifications.manage']]],
        ['label' => 'Nedavne aktivnosti', 'route' => 'admin.activity', 'perm' => null, 'icon' => $i['activity']],
        ['label' => 'Brze akcije', 'route' => 'admin.quick-actions', 'perm' => null, 'icon' => $i['bolt']],
    ],
    // 2
    'Radio kontrolni centar' => [
        ['label' => 'Radio kontrola', 'route' => 'admin.radio', 'perm' => ['stream.manage', 'playlists.manage', 'requests.moderate'], 'icon' => $i['radio']],
        ['label' => 'Istorija emitovanja', 'route' => 'admin.history.index', 'perm' => 'music.manage', 'icon' => $i['clock']],
    ],
    // 3
    'Streaming provajderi' => [
        ['label' => 'Provider Manager', 'route' => 'admin.stream.edit', 'perm' => 'stream.manage', 'icon' => $i['signal']],
    ],
    // 4
    'Muzička biblioteka' => [
        ['label' => 'Biblioteka', 'route' => 'admin.library', 'perm' => 'music.manage', 'icon' => $i['library'],
            'tabs' => [['admin.library', 'Pregled biblioteke', 'music.manage'], ['admin.tracks.index', 'Pesme', 'music.manage'], ['admin.tracks.duplicates', 'Duplikati', 'music.manage'], ['admin.genres.index', 'Žanrovi', 'music.manage']]],
    ],
    // 5
    'Plejliste i automatizacija' => [
        ['label' => 'Plejliste', 'route' => 'admin.playlists.index', 'perm' => 'playlists.manage', 'icon' => $i['list']],
        ['label' => 'Automatizacija 24/7', 'route' => 'admin.automation', 'perm' => 'automation.manage', 'module' => 'automation', 'icon' => $i['cog-play'],
            'tabs' => [
                ['admin.automation', 'Pregled', 'automation.manage'],
                ['admin.rotation-categories.index', 'Kategorije rotacije', 'automation.manage'],
                ['admin.rotation-clocks.index', 'Satni šabloni', 'automation.manage'],
                ['admin.jingles.index', 'Džinglovi i ID', 'automation.manage'],
                ['admin.automation.schedule', 'Nedeljni raspored', 'automation.manage'],
                ['admin.automation.playlists', 'Generisani rasporedi', 'automation.manage'],
                ['admin.automation.report', 'Izveštaj ponavljanja', 'automation.manage'],
            ]],
    ],
    // 6
    'Muzičke želje' => [
        ['label' => 'Muzičke želje', 'route' => 'admin.moderation.index', 'params' => ['type' => 'requests'], 'perm' => 'requests.moderate', 'module' => 'requests', 'icon' => $i['note'], 'badge' => 'requests'],
    ],
    // 7
    'Izvođači i albumi' => [
        ['label' => 'Izvođači i bendovi', 'route' => 'admin.artists.index', 'perm' => 'music.manage', 'icon' => $i['mic']],
        ['label' => 'Albumi', 'route' => 'admin.albums.index', 'perm' => 'music.manage', 'icon' => $i['disc']],
        ['label' => 'Muzička enciklopedija', 'route' => 'admin.encyclopedia', 'perm' => ['encyclopedia.manage', 'retro.manage'], 'icon' => $i['book'],
            // tab: [route, label, permission, params, module]
            'tabs' => [
                ['admin.encyclopedia', 'Pregled', ['encyclopedia.manage', 'retro.manage']],
                ['admin.encyclopedia-ai.index', 'AI urednik i kompletnost', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.encyclopedia-import.index', 'Uvoz (MusicBrainz)', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.encyclopedia-facts.index', 'Zanimljivosti o pesmama', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.labels.index', 'Izdavačke kuće', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.festivals.index', 'Festivali', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.festival-editions.index', 'Izdanja', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.festival-performances.index', 'Nastupi', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.artist-members.index', 'Članovi bendova', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.historical-events.index', 'Događaji', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.places.index', 'Mesta', 'encyclopedia.manage', [], 'encyclopedia'],
                ['admin.songs-of-day.index', 'Pesma dana', 'retro.manage', [], 'retro_features'],
                ['admin.quizzes.index', 'Kvizovi', 'retro.manage', [], 'retro_features'],
                ['admin.archive-items.index', 'Retro arhiva', 'retro.manage', [], 'retro_features'],
            ]],
    ],
    // 8
    'ExYu Magazine' => [
        ['label' => 'Članci', 'route' => 'admin.articles.index', 'perm' => ['articles.manage', 'articles.manage_own'], 'icon' => $i['doc']],
        ['label' => 'Urednički tok', 'route' => 'admin.magazine', 'perm' => ['articles.manage', 'articles.manage_own', 'articles.review', 'articles.approve'], 'module' => 'magazine', 'icon' => $i['magazine'],
            'tabs' => [['admin.magazine', 'Urednički tok', ['articles.manage', 'articles.manage_own', 'articles.review', 'articles.approve']], ['admin.facts.index', 'Zanimljivosti', 'facts.manage']]],
        ['label' => 'Kategorije i tagovi', 'route' => 'admin.categories.index', 'perm' => 'categories.manage', 'icon' => $i['tag'],
            'tabs' => [['admin.categories.index', 'Kategorije', 'categories.manage'], ['admin.tags.index', 'Tagovi', 'categories.manage']]],
        ['label' => 'Medijska biblioteka', 'route' => 'admin.media.index', 'perm' => 'media.view', 'icon' => $i['image'],
            'tabs' => [['admin.media.index', 'Mediji', 'media.view'], ['admin.galleries.index', 'Galerije', 'galleries.manage']]],
    ],
    // 9
    'AI agenti' => [
        ['label' => 'Pregled AI agenata', 'route' => 'admin.ai.index', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['robot']],
        ['label' => 'AI orkestracija i bezbednost', 'route' => 'admin.ai.orchestration', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['shield-check']],
        ['label' => 'AI novinar (ExYu Magazine)', 'route' => 'admin.ai.journalist.index', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['pen']],
        ['label' => 'Ex-Yu Muzičke Zanimljivosti', 'route' => 'admin.ai.trivia.index', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['pen']],
        ['label' => 'Kreator sadržaja', 'route' => 'admin.ai.drafts.index', 'perm' => 'ai.review', 'module' => 'ai', 'icon' => $i['pen'],
            'tabs' => [['admin.ai.drafts.index', 'Nacrti', 'ai.review'], ['admin.ai.topics.index', 'Registar tema', 'ai.review']]],
        ['label' => 'AI moderator slušalaca', 'route' => 'admin.ai.decisions.index', 'perm' => ['ai.moderation', 'ai.manage'], 'module' => 'ai', 'icon' => $i['shield-check'],
            'tabs' => [['admin.ai.decisions.index', 'Odluke', ['ai.moderation', 'ai.manage']], ['admin.ai.queue.index', 'Red muzičkih želja', 'ai.view']]],
        ['label' => 'SEO asistent', 'route' => 'admin.seo.assistant', 'perm' => ['seo.manage', 'ai.view'], 'module' => 'ai_seo', 'icon' => $i['seo'], 'badge' => 'seo_suggestions'],
        ['label' => 'Dnevnik AI aktivnosti', 'route' => 'admin.ai.runs.index', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['log']],
        ['label' => 'AI troškovi i potrošnja', 'route' => 'admin.ai.costs', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['coin']],
        ['label' => 'AI pravila i dozvole', 'route' => 'admin.ai.rules', 'perm' => 'ai.view', 'module' => 'ai', 'icon' => $i['rules']],
    ],
    // 10
    'Zajednica slušalaca' => [
        ['label' => 'Poruke slušalaca', 'route' => 'admin.moderation.index', 'params' => ['type' => 'messages'], 'perm' => 'messages.moderate', 'icon' => $i['chat'], 'badge' => 'messages',
            'tabs' => [['admin.moderation.index', 'Poruke slušalaca', 'messages.moderate', ['type' => 'messages']], ['admin.contact.index', 'Kontakt poruke', 'contact.view']]],
        ['label' => 'Red za moderaciju', 'route' => 'admin.moderation.queue', 'perm' => ['messages.moderate', 'requests.moderate'], 'icon' => $i['shield-check'],
            'tabs' => [['admin.moderation.queue', 'Na čekanju', ['messages.moderate', 'requests.moderate']], ['admin.moderation.log', 'Evidencija moderacije', ['messages.moderate', 'requests.moderate']]]],
        ['label' => 'Prijave sadržaja', 'route' => 'admin.reports.index', 'perm' => ['messages.moderate', 'comments.moderate'], 'icon' => $i['shield-check']],
        ['label' => 'Zajednica', 'route' => 'admin.community', 'perm' => ['community.manage', 'comments.moderate'], 'module' => 'community', 'icon' => $i['users'], 'badge' => 'comments',
            'tabs' => [
                ['admin.community', 'Pregled', ['community.manage', 'comments.moderate']],
                ['admin.listeners.index', 'Nalozi slušalaca', 'community.manage'],
                ['admin.comments.index', 'Komentari', 'comments.moderate'],
            ]],
        ['label' => 'Newsletter', 'route' => 'admin.subscribers.index', 'perm' => ['subscribers.manage', 'newsletter.send'], 'module' => 'newsletter', 'icon' => $i['mail'],
            'tabs' => [['admin.subscribers.index', 'Pretplatnici', 'subscribers.manage'], ['admin.newsletter.index', 'Kampanje', 'newsletter.send']]],
        ['label' => 'Ankete i top liste', 'route' => 'admin.chart.index', 'perm' => 'charts.manage', 'module' => 'chart', 'icon' => $i['chart']],
    ],
    // 11
    'Analitika' => [
        ['label' => 'Analitika slušanosti', 'route' => 'admin.analytics.listeners', 'perm' => 'analytics.listeners', 'module' => 'listener_analytics', 'icon' => $i['chart']],
        ['label' => 'Google Analytics 4', 'route' => 'admin.analytics.ga4', 'perm' => ['analytics.listeners', 'seo.manage', 'ads.reports'], 'icon' => $i['chart']],
    ],
    // 12
    'Oglašavanje' => [
        ['label' => 'Oglašivači', 'route' => 'admin.advertisers.index', 'perm' => 'ads.manage', 'module' => 'advertising', 'icon' => $i['building'],
            'tabs' => [['admin.advertisers.index', 'Oglašivači', 'ads.manage'], ['admin.sponsorships.index', 'Sponzorstva rubrika', 'ads.manage']]],
        ['label' => 'Kampanje', 'route' => 'admin.advertisements.index', 'perm' => 'ads.manage', 'module' => 'advertising', 'icon' => $i['megaphone']],
        ['label' => 'Pozicije oglasa', 'route' => 'admin.placements.index', 'perm' => 'ads.manage', 'module' => 'advertising', 'icon' => $i['layout']],
        ['label' => 'Statistika oglašavanja', 'route' => 'admin.ad-reports.index', 'perm' => 'ads.reports', 'module' => 'advertising', 'icon' => $i['chart']],
    ],
    // 13
    'SEO menadžer' => [
        ['label' => 'SEO menadžer', 'route' => 'admin.seo.index', 'perm' => ['seo.manage', 'redirects.manage'], 'icon' => $i['seo'],
            'tabs' => [['admin.seo.index', 'SEO pregled', 'seo.manage'], ['admin.seo.audits', 'Analiza', 'seo.manage', [], 'seo_advanced'], ['admin.seo.links', 'Linkovi', 'seo.manage', [], 'seo_advanced'],
                ['admin.seo.duplicates', 'Duplikati', 'seo.manage', [], 'seo_advanced'], ['admin.seo.alt', 'ALT tekstovi', 'seo.manage', [], 'seo_advanced'], ['admin.seo.gsc', 'Search Console', 'seo.manage', [], 'seo_advanced'],
                ['admin.seo.reports', 'Izveštaji', 'seo.manage', [], 'seo_advanced'], ['admin.redirects.index', 'Preusmerenja', 'redirects.manage'], ['admin.not-found.index', '404 nadzor', 'redirects.manage']]],
    ],
    // 14
    'Teme i uređivanje stranica' => [
        ['label' => 'Teme', 'route' => 'admin.themes.index', 'perm' => 'themes.manage', 'icon' => $i['palette']],
        ['label' => 'Izgled', 'route' => 'admin.appearance', 'perm' => 'themes.manage', 'icon' => $i['brush']],
        ['label' => 'Fontovi i boje', 'route' => 'admin.colors', 'perm' => 'themes.manage', 'icon' => $i['type']],
        ['label' => 'Stranice', 'route' => 'admin.pages.index', 'perm' => 'pages.manage', 'icon' => $i['page'],
            'tabs' => [['admin.pages.index', 'Stranice', 'pages.manage'], ['admin.custom-fields.index', 'Prilagođena polja', 'custom_fields.manage']]],
        ['label' => 'Graditelj stranica', 'route' => 'admin.page-builder', 'perm' => 'pages.manage', 'icon' => $i['blocks']],
        ['label' => 'Početna strana', 'route' => 'admin.homepage.index', 'perm' => 'homepage.manage', 'icon' => $i['layout']],
        ['label' => 'Meniji sajta', 'route' => 'admin.menus.index', 'perm' => 'menus.manage', 'icon' => $i['menu']],
    ],
    // 15
    'Korisnici i dozvole' => [
        ['label' => 'Korisnici i uloge', 'route' => 'admin.users.index', 'perm' => ['users.manage', 'roles.manage'], 'icon' => $i['users'],
            'tabs' => [['admin.users.index', 'Korisnici', 'users.manage'], ['admin.roles.index', 'Uloge', 'roles.manage']]],
        ['label' => 'Dozvole', 'route' => 'admin.permissions', 'perm' => 'roles.manage', 'icon' => $i['key']],
    ],
    // 16
    'Integracije i API' => [
        ['label' => 'Integracije i API', 'route' => 'admin.integrations', 'perm' => ['settings.manage', 'api.tokens', 'stream.manage'], 'icon' => $i['plug'],
            'tabs' => [['admin.integrations', 'Integracije', ['settings.manage', 'api.tokens', 'stream.manage']], ['admin.api-tokens.index', 'API tokeni', 'api.tokens']]],
    ],
    // 17
    'Bezbednost i rezervne kopije' => [
        ['label' => 'Bezbednost', 'route' => 'admin.security.index', 'perm' => 'security.view', 'icon' => $i['lock'],
            'tabs' => [['admin.security.index', 'Bezbednost i IP blokada', 'security.view'], ['admin.privacy.index', 'Privatnost (GDPR)', 'settings.manage']]],
        ['label' => 'Rezervne kopije', 'route' => 'admin.backups.index', 'perm' => 'backups.manage', 'icon' => $i['database']],
    ],
    // 18
    'Sistemski dnevnici i nadzor' => [
        ['label' => 'Nadzor sistema', 'route' => 'admin.monitoring', 'perm' => 'monitoring.view', 'module' => 'monitoring', 'icon' => $i['activity'], 'badge' => 'monitor',
            'tabs' => [['admin.monitoring', 'Provere sistema', 'monitoring.view'], ['admin.performance', 'Performanse, keš i CDN', 'monitoring.view']]],
        ['label' => 'Sistemski dnevnici', 'route' => 'admin.logs', 'perm' => ['audit.view', 'system.update'], 'icon' => $i['log'],
            'tabs' => [['admin.audit.index', 'Audit log', 'audit.view'], ['admin.logs', 'Greške aplikacije', 'system.update']]],
    ],
    // 19
    'Opšta podešavanja' => [
        ['label' => 'Opšta podešavanja', 'route' => 'admin.settings.edit', 'perm' => 'settings.manage', 'icon' => $i['sliders']],
        ['label' => 'Moduli', 'route' => 'admin.modules.index', 'perm' => 'modules.manage', 'icon' => $i['blocks']],
        ['label' => 'Jezici i prevodi', 'route' => 'admin.translations.index', 'perm' => 'translations.manage', 'icon' => $i['globe']],
        ['label' => 'Ažuriranja', 'route' => 'admin.system.index', 'perm' => 'system.update', 'icon' => $i['refresh']],
        ['label' => 'Pomoć i dokumentacija', 'route' => 'admin.help', 'perm' => null, 'icon' => $i['help']],
    ],
    // 20
    'Upravljanje licencama' => [
        ['label' => 'Licenca', 'route' => 'admin.license', 'perm' => ['license.manage', '@owner'], 'icon' => $i['key'], 'badge' => 'license',
            'tabs' => [['admin.license', 'Licenca ove instalacije', 'license.manage'], ['admin.licensing.index', 'Upravljanje licencama', '@owner'], ['admin.licensing.events', 'Istorija i pokušaji', '@owner']]],
    ],
];

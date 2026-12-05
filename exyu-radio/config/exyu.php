<?php

return [
    'version' => '2.8.2',

    // Docker/Railway: code comes from the image (Git), so the web updater is disabled – updates are new deployments.
    'managed_deploy' => (bool) env('EXYU_MANAGED_DEPLOY', false),

    // "staging" = test copy of the site: banner, noindex, no real emails, no AI, no pushes to the streaming
    // server and no off-site backups (docs/STAGING.md). Optional HTTP password for the whole test site.
    'environment' => env('EXYU_ENVIRONMENT', 'production'),
    'staging_password' => env('EXYU_STAGING_PASSWORD'),
    'staging_mail' => (bool) env('EXYU_STAGING_MAIL', false),

    'locales' => [
        'sr' => ['name' => 'Srpski', 'native' => 'Srpski', 'hreflang' => 'sr-Latn', 'og' => 'sr_RS'],
        'en' => ['name' => 'English', 'native' => 'English', 'hreflang' => 'en', 'og' => 'en_US'],
    ],
    'default_locale' => 'sr',

    // Languages of the Control Center (independent of the public site). Add a language: lang/admin/<code>.json + an entry here.
    'admin_locales' => ['sr' => 'Srpski', 'en' => 'English'],
    'i18n_log_missing' => (bool) env('EXYU_I18N_LOG_MISSING', false),

    // Translated URL segments per locale.
    'segments' => [
        'sr' => [
            'magazine' => 'magazin', 'category' => 'kategorija', 'tag' => 'tag', 'archive' => 'muzicka-arhiva',
            'artist' => 'izvodjac', 'album' => 'album', 'song' => 'pesma', 'chart' => 'top-lista', 'requests' => 'muzicke-zelje',
            'messages' => 'poruke', 'history' => 'istorija-emitovanja', 'live' => 'slusaj-uzivo', 'now_playing' => 'trenutno-se-emituje', 'contact' => 'kontakt', 'search' => 'pretraga',
            'gallery' => 'galerija', 'newsletter' => 'newsletter', 'facts' => 'zanimljivosti',
            'encyclopedia' => 'enciklopedija', 'label' => 'izdavac', 'festival' => 'festival', 'timeline' => 'vremenska-linija',
            'on_this_day' => 'na-danasnji-dan', 'decade' => 'decenija', 'song_of_day' => 'pesma-dana', 'quizzes' => 'kvizovi',
            'retro_archive' => 'retro-arhiva', 'map' => 'muzicka-mapa',
            'account' => 'nalog', 'login' => 'prijava', 'register' => 'registracija', 'forgot' => 'zaboravljena-lozinka', 'reset' => 'nova-lozinka',
            'verify' => 'potvrda', 'listener' => 'slusalac', 'dedications' => 'posvete',
        ],
        'en' => [
            'magazine' => 'magazine', 'category' => 'category', 'tag' => 'tag', 'archive' => 'music-archive',
            'artist' => 'artist', 'album' => 'album', 'song' => 'song', 'chart' => 'top-chart', 'requests' => 'song-requests',
            'messages' => 'messages', 'history' => 'played-history', 'live' => 'listen-live', 'now_playing' => 'now-playing', 'contact' => 'contact', 'search' => 'search',
            'gallery' => 'gallery', 'newsletter' => 'newsletter', 'facts' => 'facts',
            'encyclopedia' => 'encyclopedia', 'label' => 'label', 'festival' => 'festival', 'timeline' => 'timeline',
            'on_this_day' => 'on-this-day', 'decade' => 'decade', 'song_of_day' => 'song-of-the-day', 'quizzes' => 'quizzes',
            'retro_archive' => 'retro-archive', 'map' => 'music-map',
            'account' => 'account', 'login' => 'login', 'register' => 'register', 'forgot' => 'forgot-password', 'reset' => 'reset-password',
            'verify' => 'verify', 'listener' => 'listener', 'dedications' => 'dedications',
        ],
    ],

    'translation_statuses' => [
        'missing' => 'Nije prevedeno',
        'in_progress' => 'U izradi',
        'translated' => 'Prevedeno',
        'published' => 'Objavljeno',
    ],

    'content_statuses' => [
        'draft' => 'Nacrt',
        'scheduled' => 'Zakazano',
        'published' => 'Objavljeno',
        'archived' => 'Arhivirano',
    ],

    'home_section_types' => [
        'hero' => 'Hero: veliki logo, „Slušaj uživo“, trenutna i sledeća pesma',
        'player' => 'Radio player (kasetofon / gramofon)',
        'generations' => 'Muzika koja je obeležila generacije (70-e, 80-e, 90-e)',
        'popular' => 'Najpopularniji izvođači i pesme',
        'featured' => 'Izdvojeni članci i zanimljivosti',
        'request_cta' => 'Pošalji muzičku želju (istaknuto)',
        'now_playing' => 'Trenutno / sledeće / istorija emitovanja',
        'requests' => 'Muzičke želje (forma)',
        'live_feed' => 'Live feed poruka slušalaca',
        'facts' => 'ExYu muzičke zanimljivosti',
        'latest_articles' => 'Najnoviji članci',
        'chart' => 'Top lista',
        'ad' => 'Reklamni baner',
        'contact' => 'Kontakt i društvene mreže',
        'newsletter' => 'Newsletter prijava',
        'text' => 'Slobodan tekst',
        'gallery' => 'Galerija',
        'cta' => 'Poziv na akciju (CTA)',
        'song_of_day' => 'Pesma dana',
        'on_this_day' => 'Na današnji dan',
        'decades' => 'Decenije',
        'today' => 'Danas: pesma dana i na današnji dan',
        'community' => 'Muzičke želje i pozdravi (poruke + jedna forma)',
        'lists' => 'Liste: Top lista, najviše emitovano, izvođači',
    ],

    'page_block_types' => [
        'heading' => 'Naslov',
        'text' => 'Tekst (rich text)',
        'image' => 'Slika',
        'gallery' => 'Galerija',
        'quote' => 'Citat',
        'button' => 'Dugme / CTA',
        'embed' => 'Video / audio embed (YouTube, Vimeo, Spotify, SoundCloud, Mixcloud)',
        'columns' => 'Dve kolone teksta',
        'divider' => 'Razdelnik',
        'articles' => 'Lista članaka',
        'player' => 'Radio player',
        'request_form' => 'Forma za muzičke želje',
        'message_form' => 'Forma za poruke',
        'chart' => 'Top lista',
        'ad' => 'Reklamna pozicija',
        'contact_form' => 'Kontakt forma',
        'legal_document' => 'Pravni dokument (automatski tekst prema pravnim podacima)',
        'html' => 'Prilagođeni HTML (samo administratori)',
    ],

    'roles' => [
        'super_admin' => ['label' => 'Super Admin', 'description' => 'Potpuna kontrola nad sistemom.'],
        'administrator' => ['label' => 'Administrator', 'description' => 'Upravljanje sajtom i sadržajem.'],
        'editor' => ['label' => 'Editor', 'description' => 'Upravljanje člancima, stranicama i medijima.'],
        'moderator' => ['label' => 'Moderator', 'description' => 'Moderacija poruka i muzičkih želja.'],
        'advertising_manager' => ['label' => 'Advertising Manager', 'description' => 'Upravljanje reklamnim kampanjama.'],
        'seo_manager' => ['label' => 'SEO Manager', 'description' => 'SEO podešavanja, preusmerenja i 404 nadzor.'],
    ],

    'permissions' => [
        'dashboard' => ['dashboard.view' => 'Pregled kontrolne table'],
        'content' => [
            'pages.manage' => 'Upravljanje stranicama',
            'pages.publish' => 'Objavljivanje stranica',
            'articles.manage' => 'Upravljanje svim člancima',
            'articles.manage_own' => 'Upravljanje sopstvenim člancima',
            'articles.publish' => 'Objavljivanje članaka',
            'articles.review' => 'Radni tok – provera članaka',
            'articles.approve' => 'Radni tok – odobravanje članaka',
            'categories.manage' => 'Kategorije i tagovi',
            'custom_fields.manage' => 'Prilagođena polja',
            'facts.manage' => 'Muzičke zanimljivosti',
            'encyclopedia.manage' => 'Muzička enciklopedija (izdavači, festivali, članovi, događaji, mesta)',
            'retro.manage' => 'Retro funkcije (pesma dana, kvizovi, retro arhiva)',
        ],
        'media' => [
            'media.view' => 'Pregled medija',
            'media.upload' => 'Upload medija',
            'media.delete' => 'Brisanje medija',
            'galleries.manage' => 'Upravljanje galerijama',
        ],
        'structure' => [
            'menus.manage' => 'Navigacija i footer',
            'homepage.manage' => 'Početna stranica (sekcije)',
            'settings.manage' => 'Globalna podešavanja',
            'translations.manage' => 'Prevodi interfejsa',
            'modules.manage' => 'Moduli',
            'themes.manage' => 'Izgled i teme (aktiviranje, podešavanje)',
            'themes.install' => 'Instalacija / uklanjanje tema (ZIP paketi)',
        ],
        'ai' => [
            'ai.view' => 'AI agenti – pregled aktivnosti',
            'ai.manage' => 'AI agenti – podešavanja, limiti, API ključ, kill switch',
            'ai.review' => 'AI sadržaj – pregled, izmena, odobravanje nacrta',
            'ai.moderation' => 'AI moderacija – poništavanje odluka i red muzičkih želja',
        ],
        'listeners' => [
            'messages.moderate' => 'Moderacija poruka slušalaca',
            'requests.moderate' => 'Moderacija muzičkih želja',
            'contact.view' => 'Kontakt poruke',
            'subscribers.manage' => 'Newsletter pretplatnici',
            'community.manage' => 'Nalozi slušalaca i zajednica',
            'comments.moderate' => 'Moderacija komentara',
            'newsletter.send' => 'Newsletter kampanje (slanje)',
        ],
        'music' => [
            'music.manage' => 'Muzička arhiva (izvođači, albumi, pesme)',
            'playlists.manage' => 'Plejliste i automatizacija',
            'charts.manage' => 'Top lista',
            'stream.manage' => 'Streaming podešavanja',
            'automation.manage' => 'Radio automation (rotacija, šabloni, generisanje plejlista)',
            'analytics.listeners' => 'Analitika slušanosti',
        ],
        'ads' => [
            'ads.manage' => 'Reklamne kampanje',
            'ads.html' => 'HTML/skript reklame',
            'ads.reports' => 'Izveštaji za oglašivače',
        ],
        'seo' => [
            'seo.manage' => 'SEO metapodaci',
            'redirects.manage' => 'Preusmerenja i 404',
        ],
        'system' => [
            'users.manage' => 'Korisnici',
            'roles.manage' => 'Uloge i dozvole',
            'audit.view' => 'Audit log',
            'security.view' => 'Bezbednosni log',
            'security.manage' => 'Blokiranje IP adresa',
            'backups.manage' => 'Backup i restore',
            'system.update' => 'Ažuriranje sistema',
            'api.tokens' => 'API tokeni',
            'notifications.manage' => 'Pravila obaveštenja i radni tokovi',
            'license.manage' => 'Licenca ove instalacije (aktivacija)',
            'monitoring.view' => 'Monitoring i performanse (pregled, provera)',
        ],
    ],

    'role_permissions' => [
        'administrator' => ['*', '!roles.manage', '!system.update', '!license.manage', '!ads.html', '!themes.install'],
        'editor' => ['dashboard.view', 'pages.manage', 'pages.publish', 'articles.manage', 'articles.manage_own', 'articles.publish', 'articles.review', 'articles.approve', 'categories.manage', 'facts.manage', 'media.view', 'media.upload', 'galleries.manage', 'music.manage', 'encyclopedia.manage', 'retro.manage', 'ai.view', 'ai.review'],
        'moderator' => ['dashboard.view', 'messages.moderate', 'requests.moderate', 'comments.moderate', 'contact.view', 'ai.view', 'ai.moderation'],
        'advertising_manager' => ['dashboard.view', 'ads.manage', 'ads.reports', 'media.view', 'media.upload'],
        'seo_manager' => ['dashboard.view', 'seo.manage', 'redirects.manage', 'media.view'],
    ],

    'upload' => [
        'max_kb' => (int) env('EXYU_UPLOAD_MAX_KB', 8192),
        'image_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
        'document_mimes' => ['application/pdf'],
        'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'],
        'max_dimension' => 2560,
    ],

    'cloudflare' => [
        'enabled' => (bool) env('EXYU_CLOUDFLARE', false),
        'ipv4' => ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22'],
        'ipv6' => ['2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32'],
    ],
];

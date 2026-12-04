<?php

/*
| Global settings schema. Rendered automatically in Admin → Podešavanja.
| type: text|textarea|number|bool|select|media|color|email|url|password|translatable|translatable_textarea|list
*/
return [
    'general' => [
        'label' => 'Opšte',
        'fields' => [
            'site.name' => ['label' => 'Naziv radija', 'type' => 'text', 'default' => 'EXYU RADIO'],
            'site.tagline' => ['label' => 'Slogan', 'type' => 'translatable', 'default' => ['sr' => 'Zvuk koji nikada ne prolazi.', 'en' => 'The sound that never fades.']],
            'site.about_short' => ['label' => 'Kratak opis (footer)', 'type' => 'translatable_textarea', 'default' => [
                'sr' => 'ExYu Radio je internet radio posvećen pop, rock, zabavnoj i evergreen muzici sa prostora bivše Jugoslavije.',
                'en' => 'ExYu Radio is an internet radio station dedicated to pop, rock and evergreen music from the former Yugoslavia.',
            ]],
            'site.timezone' => ['label' => 'Vremenska zona', 'type' => 'text', 'default' => 'Europe/Belgrade'],
            'site.copyright' => ['label' => 'Copyright tekst', 'type' => 'translatable', 'default' => ['sr' => 'Sva prava zadržana.', 'en' => 'All rights reserved.']],
            'site.maintenance_message' => ['label' => 'Poruka na vrhu sajta (prazno = bez poruke)', 'type' => 'translatable', 'default' => null],
            'site.default_locale_redirect' => ['label' => 'Automatski izbor jezika prema pregledaču', 'type' => 'bool', 'default' => true],
            'admin.default_locale' => ['label' => 'Podrazumevani jezik administracije', 'type' => 'select', 'options' => ['sr' => 'Srpski', 'en' => 'English'], 'default' => 'sr', 'help' => 'Nezavisno od jezika sajta. Svaki korisnik može izabrati svoj jezik u meniju naloga.'],
        ],
    ],
    'brand' => [
        'label' => 'Logo i dizajn',
        'fields' => [
            'brand.logo_horizontal' => ['label' => 'Horizontalni logo (tamna pozadina)', 'type' => 'media', 'help' => 'Prazno = ugrađeni EXYU RADIO logo.'],
            'brand.logo_horizontal_light' => ['label' => 'Horizontalni logo (svetla pozadina)', 'type' => 'media'],
            'brand.logo_square' => ['label' => 'Kvadratni logo', 'type' => 'media'],
            'brand.favicon' => ['label' => 'Favicon (PNG 64×64 ili veći)', 'type' => 'media'],
            // Colours, fonts, player look and backgrounds are configured per theme in Admin → Izgled i teme.
            'theme.custom_css' => ['label' => 'Dodatni CSS', 'type' => 'textarea', 'default' => '', 'help' => 'Napredno: dodatna pravila stila bez menjanja koda.'],
        ],
    ],
    'contact' => [
        'label' => 'Kontakt i mreže',
        'fields' => [
            'contact.email' => ['label' => 'Kontakt email (javni)', 'type' => 'email', 'default' => ''],
            'contact.ads_email' => ['label' => 'Email za oglašavanje', 'type' => 'email', 'default' => ''],
            'contact.phone' => ['label' => 'Telefon', 'type' => 'text', 'default' => ''],
            'contact.address' => ['label' => 'Adresa / lokacija', 'type' => 'translatable', 'default' => null],
            'contact.notify_emails' => ['label' => 'Email adrese za obaveštenja administratora (zarezom)', 'type' => 'text', 'default' => ''],
            'social.facebook' => ['label' => 'Facebook URL', 'type' => 'url', 'default' => ''],
            'social.instagram' => ['label' => 'Instagram URL', 'type' => 'url', 'default' => ''],
            'social.youtube' => ['label' => 'YouTube URL', 'type' => 'url', 'default' => ''],
            'social.tiktok' => ['label' => 'TikTok URL', 'type' => 'url', 'default' => ''],
            'social.x' => ['label' => 'X (Twitter) URL', 'type' => 'url', 'default' => ''],
            'social.viber' => ['label' => 'Viber zajednica URL', 'type' => 'url', 'default' => ''],
        ],
    ],
    'player' => [
        'label' => 'Player i emitovanje',
        'fields' => [
            'stream.show_listeners' => ['label' => 'Prikaži broj slušalaca javno', 'type' => 'bool', 'default' => false],
            'stream.poll_seconds' => ['label' => 'Osvežavanje "Trenutno svira" (sekundi)', 'type' => 'number', 'default' => 15],
            'stream.cache_seconds' => ['label' => 'Keširanje metapodataka na serveru (sekundi)', 'type' => 'number', 'default' => 10],
            'stream.offline_text' => ['label' => 'Tekst kada stream nije povezan', 'type' => 'translatable', 'default' => [
                'sr' => 'Emitovanje uskoro počinje. Stream još nije povezan.',
                'en' => 'Broadcasting starts soon. The stream is not connected yet.',
            ]],
            'stream.history_size' => ['label' => 'Broj pesama u istoriji emitovanja (početna)', 'type' => 'number', 'default' => 8],
        ],
    ],
    'moderation' => [
        'label' => 'Poruke i moderacija',
        'fields' => [
            'moderation.auto_approve' => ['label' => 'Automatski odobri poruke bez zabranjenih reči (nije preporučeno)', 'type' => 'bool', 'default' => false],
            'moderation.profanity_action' => ['label' => 'Kada poruka sadrži neprikladnu reč', 'type' => 'select', 'options' => ['flag' => 'Označi za pregled (ostaje na čekanju)', 'reject' => 'Automatski odbij', 'block' => 'Ne prihvataj (poruka korisniku)'], 'default' => 'flag'],
            'moderation.bad_words' => ['label' => 'Lista neprikladnih reči (jedna po redu)', 'type' => 'textarea', 'default' => "idiot\nkreten\ndebil\nbudala\nmajmun\nsmeće\nfuck\nshit"],
            'moderation.max_links' => ['label' => 'Maksimalan broj linkova u poruci', 'type' => 'number', 'default' => 0],
            'moderation.max_length' => ['label' => 'Maksimalna dužina poruke (karaktera)', 'type' => 'number', 'default' => 500],
            'moderation.notify_email' => ['label' => 'Email obaveštenje o novim porukama i željama', 'type' => 'bool', 'default' => true],
            'moderation.feed_size' => ['label' => 'Broj poruka u live feedu', 'type' => 'number', 'default' => 12],
            'requests.show_fulfilled' => ['label' => 'Javno prikaži realizovane želje', 'type' => 'bool', 'default' => true],
        ],
    ],
    'chart' => [
        'label' => 'Top lista',
        'fields' => [
            'chart.votes_per_week' => ['label' => 'Maksimalan broj glasova po slušaocu nedeljno', 'type' => 'number', 'default' => 5],
            'chart.size' => ['label' => 'Broj mesta na listi', 'type' => 'number', 'default' => 20],
            'chart.show_votes' => ['label' => 'Prikaži broj glasova javno', 'type' => 'bool', 'default' => true],
        ],
    ],
    'seo' => [
        'label' => 'SEO',
        'fields' => [
            'seo.default_title' => ['label' => 'Podrazumevani naslov', 'type' => 'translatable', 'default' => ['sr' => 'ExYu Radio – Zvuk koji nikada ne prolazi.', 'en' => 'ExYu Radio – The sound that never fades.']],
            'seo.default_description' => ['label' => 'Podrazumevani meta opis', 'type' => 'translatable_textarea', 'default' => [
                'sr' => 'Slušajte najbolje hitove pop i rock muzike sa prostora bivše Jugoslavije. Legendarne pesme, nezaboravni izvođači i bezvremenski hitovi osamdesetih, devedesetih i svih generacija. ExYu Radio – vaša omiljena muzika, uživo 24 sata dnevno.',
                'en' => 'Listen to the greatest pop and rock hits from the former Yugoslavia. Legendary songs, unforgettable artists and timeless hits of the eighties, nineties and every generation. ExYu Radio – your favourite music, live 24 hours a day.',
            ]],
            'seo.default_og_image' => ['label' => 'Podrazumevana Open Graph slika (1200×630)', 'type' => 'media'],
            'seo.allow_indexing' => ['label' => 'Dozvoli indeksiranje pretraživačima', 'type' => 'bool', 'default' => true],
            'seo.robots_extra' => ['label' => 'Dodatna robots.txt pravila', 'type' => 'textarea', 'default' => ''],
            'seo.google_verification' => ['label' => 'Google Search Console verifikacioni kod (content vrednost)', 'type' => 'text', 'default' => ''],
            'seo.bing_verification' => ['label' => 'Bing verifikacioni kod', 'type' => 'text', 'default' => ''],
            'seo.weekly_report' => ['label' => 'Nedeljni SEO izveštaj (ponedeljkom ujutru, obaveštenje uredništvu)', 'type' => 'bool', 'default' => true],
            'analytics.ga4_id' => ['label' => 'Google Analytics 4 Measurement ID (G-XXXX)', 'type' => 'text', 'default' => ''],
            'analytics.respect_dnt' => ['label' => 'Interna analitika poštuje "Do Not Track"', 'type' => 'bool', 'default' => true],
        ],
    ],
    'ads' => [
        'label' => 'Oglašavanje',
        'fields' => [
            'ads.adsense_client' => ['label' => 'Google AdSense publisher ID (ca-pub-…)', 'type' => 'text', 'default' => '', 'help' => 'Koristite tek kada je nalog odobren i uz poštovanje AdSense pravila i pristanka na kolačiće.'],
            'ads.label' => ['label' => 'Oznaka iznad reklame', 'type' => 'translatable', 'default' => ['sr' => 'Reklama', 'en' => 'Advertisement']],
            'ads.currency' => ['label' => 'Valuta za cene i budžete reklama', 'type' => 'text', 'default' => 'RSD'],
        ],
    ],
    'security' => [
        'label' => 'Bezbednost',
        'fields' => [
            'security.enforce_2fa' => ['label' => 'Obavezna 2FA za uloge koje je zahtevaju', 'type' => 'bool', 'default' => true],
            'security.captcha_provider' => ['label' => 'CAPTCHA', 'type' => 'select', 'options' => ['math' => 'Ugrađena (matematički zadatak)', 'turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha'], 'default' => 'math'],
            'security.captcha_site_key' => ['label' => 'CAPTCHA site key', 'type' => 'text', 'default' => ''],
            'security.captcha_secret' => ['label' => 'CAPTCHA secret key', 'type' => 'password', 'default' => ''],
            'security.min_form_seconds' => ['label' => 'Minimalno vreme popunjavanja forme (sekundi, anti-bot)', 'type' => 'number', 'default' => 3],
            'security.form_rate_per_minute' => ['label' => 'Maks. slanja formi po minuti (po IP)', 'type' => 'number', 'default' => 3],
            'security.form_rate_per_hour' => ['label' => 'Maks. slanja formi po satu (po IP)', 'type' => 'number', 'default' => 20],
            'security.nowplaying_rate_per_minute' => ['label' => 'Maks. zahteva „Trenutno svira“ u minuti (po IP; slušaoci iza iste IP adrese dele limit)', 'type' => 'number', 'default' => 300],
            'security.autoblock_failures' => ['label' => 'Auto-blokada IP posle N neuspešnih prijava u satu', 'type' => 'number', 'default' => 20],
            'security.autoblock_minutes' => ['label' => 'Trajanje auto-blokade (minuta)', 'type' => 'number', 'default' => 60],
            'security.hsts' => ['label' => 'HSTS zaglavlje (samo uz HTTPS)', 'type' => 'bool', 'default' => true],
            'security.csp' => ['label' => 'Content-Security-Policy zaglavlje', 'type' => 'bool', 'default' => true],
            'privacy.retention_days' => ['label' => 'Čuvanje anonimizovanih IP heševa (dana)', 'type' => 'number', 'default' => 180],
            'privacy.cookie_banner' => ['label' => 'Prikaži obaveštenje o kolačićima', 'type' => 'bool', 'default' => true],
        ],
    ],
    'mail' => [
        'label' => 'Email (SMTP)',
        'fields' => [
            'mail.enabled' => ['label' => 'Koristi SMTP podešavanja iz CMS-a', 'type' => 'bool', 'default' => false],
            'mail.host' => ['label' => 'SMTP server', 'type' => 'text', 'default' => ''],
            'mail.port' => ['label' => 'Port', 'type' => 'number', 'default' => 587],
            'mail.encryption' => ['label' => 'Enkripcija', 'type' => 'select', 'options' => ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL'], 'default' => 'tls'],
            'mail.username' => ['label' => 'Korisničko ime', 'type' => 'text', 'default' => ''],
            'mail.password' => ['label' => 'Lozinka', 'type' => 'password', 'default' => ''],
            'mail.from_address' => ['label' => 'Pošiljalac (email)', 'type' => 'email', 'default' => ''],
            'mail.from_name' => ['label' => 'Pošiljalac (ime)', 'type' => 'text', 'default' => 'EXYU RADIO'],
        ],
    ],
    'backup' => [
        'label' => 'Backup',
        'fields' => [
            'backup.schedule' => ['label' => 'Automatski backup', 'type' => 'select', 'options' => ['off' => 'Isključen', 'daily' => 'Svaki dan', 'weekly' => 'Jednom nedeljno'], 'default' => 'daily'],
            'backup.type' => ['label' => 'Tip automatskog backupa', 'type' => 'select', 'options' => ['full' => 'Baza + mediji', 'database' => 'Samo baza'], 'default' => 'full'],
            'backup.keep' => ['label' => 'Broj čuvanih backup fajlova', 'type' => 'number', 'default' => 10],
            'backup.offsite_driver' => ['label' => 'Backup van hostinga', 'type' => 'select', 'options' => ['none' => 'Isključeno', 'ftp' => 'FTP / FTPS', 'sftp' => 'SFTP'], 'default' => 'none'],
            'backup.offsite_host' => ['label' => 'Server', 'type' => 'text', 'default' => ''],
            'backup.offsite_port' => ['label' => 'Port', 'type' => 'number', 'default' => null],
            'backup.offsite_username' => ['label' => 'Korisnik', 'type' => 'text', 'default' => ''],
            'backup.offsite_password' => ['label' => 'Lozinka', 'type' => 'password', 'default' => ''],
            'backup.offsite_root' => ['label' => 'Direktorijum na serveru', 'type' => 'text', 'default' => '/exyu-backups'],
            'backup.offsite_ssl' => ['label' => 'FTPS (SSL) za FTP', 'type' => 'bool', 'default' => true],
        ],
    ],
    'cms' => [
        'label' => 'CMS',
        'fields' => [
            'cms.autosave_seconds' => ['label' => 'Autosave interval u editoru (sekundi)', 'type' => 'number', 'default' => 30],
            'cms.revisions_keep' => ['label' => 'Broj čuvanih verzija po sadržaju', 'type' => 'number', 'default' => 50],
            'cms.articles_per_page' => ['label' => 'Članaka po strani (magazin)', 'type' => 'number', 'default' => 12],
        ],
    ],
    'retro' => [
        'label' => 'Enciklopedija i retro',
        'fields' => [
            'retro.song_of_day_auto' => ['label' => 'Automatski izaberi pesmu dana iz biblioteke kada urednik nije izabrao', 'type' => 'bool', 'default' => false,
                'help' => 'Bira se nasumična pesma sa potvrđenim pravom emitovanja koja nije bila pesma dana u poslednjih 365 dana. Na sajtu je označena kao automatski izbor.'],
            'map.tile_url' => ['label' => 'Server za podloge muzičke mape (URL šablon)', 'type' => 'text', 'default' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                'help' => 'Podloge se učitavaju tek kada posetilac klikne „Prikaži mapu“ (spoljni server dobija IP adresu posetioca). Prazno = mapa bez podloge, samo spisak mesta.'],
            'map.attribution' => ['label' => 'Oznaka autora podloge mape', 'type' => 'text', 'default' => '© OpenStreetMap contributors'],
        ],
    ],
    'automation' => [
        'label' => 'Radio automation i analitika',
        'fields' => [
            'automation.sep_track_minutes' => ['label' => 'Ista pesma se ne ponavlja pre (minuta)', 'type' => 'number', 'default' => 180],
            'automation.sep_artist_minutes' => ['label' => 'Isti izvođač se ne ponavlja pre (minuta)', 'type' => 'number', 'default' => 45],
            'automation.sep_album_minutes' => ['label' => 'Isti album se ne ponavlja pre (minuta)', 'type' => 'number', 'default' => 60],
            'automation.default_duration_seconds' => ['label' => 'Trajanje pesme kada nije uneto (sekundi, procena)', 'type' => 'number', 'default' => 210,
                'help' => 'Koristi se samo za raspored; takve stavke su označene kao procena. Unesite trajanje pesama za tačan raspored.'],
            'automation.auto_generate' => ['label' => 'Svako veče (22:40) generiši raspored za sledeći dan', 'type' => 'bool', 'default' => false],
            'analytics.snapshot_days' => ['label' => 'Koliko dana čuvati minutne uzorke slušanosti', 'type' => 'number', 'default' => 90,
                'help' => 'Satni zbirovi i statistika po državama se čuvaju 3 godine.'],
            'analytics.geoip_path' => ['label' => 'Putanja do GeoIP City baze (.mmdb)', 'type' => 'text', 'default' => '',
                'help' => 'Prazno = storage/app/geoip/GeoLite2-City.mmdb. MaxMind GeoLite2 City preuzimate besplatno uz nalog na maxmind.com.'],
        ],
    ],
    'community' => [
        'label' => 'Zajednica slušalaca',
        'fields' => [
            'community.registration_open' => ['label' => 'Dozvoli registraciju novih slušalaca', 'type' => 'bool', 'default' => true],
            'community.google_login' => ['label' => 'Prijava i registracija preko Google naloga', 'type' => 'bool', 'default' => false,
                'help' => 'Potrebni su Client ID i Client secret iz Google Cloud Console (APIs & Services → Credentials → OAuth client ID, tip „Web application“). U „Authorized redirect URIs“ upišite adresu sajta + /auth/google/callback (npr. https://vas-sajt.rs/auth/google/callback).'],
            'community.google_client_id' => ['label' => 'Google Client ID', 'type' => 'text', 'default' => ''],
            'community.google_client_secret' => ['label' => 'Google Client secret', 'type' => 'password', 'default' => ''],
            'community.comments_enabled' => ['label' => 'Komentari na članke', 'type' => 'bool', 'default' => true],
            'community.comments_premoderate' => ['label' => 'Komentari se objavljuju tek posle odobrenja moderatora', 'type' => 'bool', 'default' => true],
            'community.trusted_after' => ['label' => 'Automatski objavi komentare slušaoca koji ima bar ovoliko odobrenih (0 = isključeno)', 'type' => 'number', 'default' => 0,
                'help' => 'Komentari sa neprikladnim rečima uvek čekaju moderatora.'],
            'community.comment_max_length' => ['label' => 'Maksimalna dužina komentara (znakova)', 'type' => 'number', 'default' => 1500],
            'community.comments_per_hour' => ['label' => 'Najviše komentara po slušaocu na sat', 'type' => 'number', 'default' => 10],
            'community.votes_require_account' => ['label' => 'Glasanje za top listu samo za prijavljene slušaoce sa potvrđenim emailom', 'type' => 'bool', 'default' => false],
            'newsletter.from_name' => ['label' => 'Newsletter: ime pošiljaoca', 'type' => 'text', 'default' => ''],
            'newsletter.batch_size' => ['label' => 'Newsletter: broj emailova po minutu', 'type' => 'number', 'default' => 50,
                'help' => 'Hosting obično ograničava broj poslatih emailova na sat – podesite ispod tog limita.'],
        ],
    ],
];

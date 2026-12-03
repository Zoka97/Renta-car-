# EXYU RADIO CMS 2.0 – plan arhitekture

Ovaj dokument je plan koji prethodi implementaciji verzije 2.0. Za svaki modul navodi šta već postoji (1.x), šta se dodaje, tabele u bazi, API integracije i kriterijume prihvatanja. Pravilo za ceo sistem ostaje isto: **nema lažnih statistika, simuliranih slušalaca ni nepostojećih integracija**. Funkcija koja zavisi od spoljnog sistema koji nije povezan prikazuje se kao **Not Connected**, a funkcija koja još nije urađena kao **Coming Soon**, i to sa razlogom.

## 1. Principi

1. **Jedan CMS, jedno jezgro.** Svi moduli koriste isti Laravel kod, istu bazu, isti RBAC, isti audit log, isti sistem obaveštenja i isti Design System administracije.
2. **Modul = registrovana jedinica.** Svaki modul ima manifest (ključ, naziv, verzija, zavisnosti, dozvole, stavke menija, kartice kontrolne table, izvore za globalnu pretragu, zakazane zadatke, javne rute). Jezgro čita manifeste iz `config/modules.php` (ugrađeni) i iz `ModuleRegistry`.
3. **Isključen modul ne lomi ostatak.** Isključen modul: nestaje iz menija, kontrolne table, pretrage i javnog sajta; njegove rute vraćaju 404 (javne) ili poruku „Modul je isključen“ (admin); zakazani zadaci se ne izvršavaju; **podaci ostaju u bazi**. Modul se ne može isključiti ako od njega zavisi uključen modul (sistem to prikaže i ponudi redosled).
4. **Ažuriranje i održavanje po modulu.** Svaki modul ima verziju šeme (`module_versions`), sopstvene migracije sa prefiksom imena i proveru stanja (`health()`): tabela postoji, zavisnosti uključene, integracija povezana. Paket za ažuriranje sistema i dalje ide kroz `Updater` (backup → migracije → objava tema → keš).
5. **Spoljne integracije preko drajvera.** Streaming (Icecast, SHOUTcast v1/v2, AzuraCast, generički JSON, automation push), AI (Anthropic), Search Console, GeoIP i CDN su interfejsi sa drajverima; dodavanje novog provajdera = nova klasa drajvera, bez izmena modula.
6. **Proširivost.** Novi AI agent = red u `ai_agents` + klasa agenta; novi jezik = unos u `config/exyu.php` `locales` + prevodi; nova tema = ZIP paket (već postoji).
7. **Standardni hosting.** PHP 8.2+, MySQL/MariaDB, cron svakog minuta, bez obaveznog Node-a, Redis-a ili Docker-a na serveru. Redovi (queue) rade preko baze i `schedule:run`.

## 2. Stanje 1.x i šta je novo

| # | Modul | Već postoji (1.x) | Novo u 2.0 |
|---|---|---|---|
| 1 | Advanced CMS | Page builder sa blokovima, revizije, meniji, sekcije početne, media, teme, palete, prevodi | Drag & drop za blokove i sekcije, Navigation Builder sa prevlačenjem, centralno Fonts & Colors |
| 2 | Music Encyclopedia | Izvođači, albumi, pesme, žanrovi | Članovi bendova i periodi, diskografija, izdavačke kuće, festivali i nastupi, istorijski događaji, veze izvođač↔izvođač |
| 3 | Radio Automation | Plejliste, automation API (sledeća pesma), red želja, istorija | Pravila rotacije (decenija/žanr/težina), kontrola ponavljanja (pesma/izvođač u N minuta), raspored po satima (clock), automatsko generisanje plejlista, rezervne plejliste |
| 4 | Analytics | Posete sajtu (bez kolačića), uređaji, izvori, reklame CTR | Istorija broja slušalaca iz streaming servera, najslušanije pesme/izvođači, vreme slušanja, države i gradovi (GeoIP, kada je dostupan) |
| 5 | Listener Community | Poruke, želje, glasanje, top lista, newsletter prijava | Nalozi slušalaca, profili, omiljene pesme, posvete, komentari na članke sa moderacijom, Top 20/50 |
| 6 | Advertising | Oglašivači, kampanje, pozicije, prikazi/klikovi, periodi, CTR izveštaji | Sponzori emisija/rubrika, budžet i limit prikaza, CSV/PDF izveštaj po oglašivaču |
| 7 | Advanced SEO | Meta po jeziku, sitemap, robots, Schema.org, hreflang, redirekcije, 404 | SEO ocena članka, predlog internih veza, ALT predlozi (AI, uz odobrenje), Search Console (OAuth) |
| 8 | SEO & Website Manager (AI) | AI istoričar i AI moderator, kill switch, budžet | Treći agent: duplikati, predlozi tema, SEO preporuke, neispravni linkovi, nedeljni izveštaj |
| 9 | Retro Music Features | Zanimljivosti, top lista | Pesma dana, Na današnji dan, vremenska linija, kvizovi, arhiva omota i plakata, muzička mapa, stranice po decenijama |
| 10 | Security & Infrastructure | Backup/restore, 2FA, audit, security log, IP blokada, rate limit, updater | Monitoring (uptime streama, cron, queue, disk, backup starost), CDN URL za statiku, keš strategija, testno okruženje (staging) |
| — | Premium Admin Control Center | Admin panel sa grupisanim menijem i kontrolnom tablom | Potpuni redizajn: novi Design System, svetli/tamni režim, gustina i veličina teksta, nova navigacija, prilagodljiva kontrolna tabla, globalna pretraga, Quick Actions, Notification Center, radni tokovi, sačuvani filteri, nedavne stranice |

## 3. Modularno jezgro

```
app/Modules/
  ModuleRegistry.php        učitava manifeste, stanje (uključen/isključen), zavisnosti
  ModuleManifest.php        vrednosni objekat manifesta
  Contracts/
    ProvidesDashboardWidgets.php
    ProvidesSearch.php
    ProvidesQuickActions.php
    ProvidesHealth.php
config/modules.php          manifesti ugrađenih modula
```

Middleware `module:<ključ>` štiti rute. Pomoćna funkcija `module_enabled('encyclopedia')` . Admin stranica **Moduli** prikazuje: stanje, verziju, zavisnosti, proveru zdravlja i dugme za uključivanje/isključivanje (sa potvrdom i audit zapisom).

## 4. Baza podataka (nove tabele)

Sve tabele koriste `id` bigint, `timestamps`, strane ključeve sa `cascadeOnDelete`/`nullOnDelete` gde ima smisla, i indekse na kolone za filtriranje.

**Jezgro i kontrolni centar**
- Stanje modula: **bez nove tabele** – čuva se u postojećoj `site_settings` kao `modules.<ključ>` (manifest u `config/modules.php`, registar `App\Modules\ModuleRegistry`); promene idu u audit log.
- Podešavanja administratora: **kolona `users.admin_prefs`** (json: theme `dark|light|system`, density `comfortable|compact`, scale, dashboard.order, dashboard.hidden) umesto posebne tabele.
- `saved_filters` (user_id, page, name, query json)
- `admin_recent_pages` (user_id, url, title, visited_at) – poslednjih 20
- `notification_rules` (event, enabled, priority `low|normal|high|critical`, channels json `database|mail`, role_ids json, user_ids json)
- Tok odobravanja: **bez tabele `workflows`** – koraci (kreira, pregleda, odobrava, objavljuje) su dozvole `articles.manage_own`, `articles.review`, `articles.approve`, `articles.publish` dodeljene ulogama; uključuje se podešavanjem `workflow.articles`; stanje članka je kolona `articles.review_status`.
- `workflow_transitions` (subject_type, subject_id, from_step, to_step, user_id, note)

**Enciklopedija** (implementirano u 1.4.0)
- `places` (name, country, lat, lng) za muzičku mapu; `artists.origin_place_id`, `artists.kind` (`band|solo`)
- `labels` (izdavačke kuće: name, slug, city, country, founded_year, defunct_year, website, logo_media_id, description sr/en)
- `albums.label_id`, `albums.catalog_no`, `albums.format` (postojeća tekstualna kolona `albums.label` ostaje za kuće koje nisu u enciklopediji)
- `artist_members` (band_id → artists, member_id → artists, role, from_year, to_year, sort_order)
- `festivals` (name, slug, city, country, place_id, first_year, last_year, website, logo_media_id, description)
- `festival_editions` (festival_id, year, starts_on, venue, poster_media_id, notes) i `festival_performances` (festival_edition_id, artist_id, track_id ili song_title, placement, award)
- `historical_events` (event_year, event_month, event_day – preciznost se vidi po tome šta je popunjeno; title/body sr/en, artist_id, album_id, festival_id, place_id, media_id, **source obavezan**, source_url, is_published)
- Veze između izvođača (`artist_relations`) nisu implementirane – članstva u bendovima pokrivaju glavnu potrebu.

**Radio automation** (implementirano u 1.5.0)
- `rotation_categories` (name, color, year_from, year_to, genre_id, playlist_id, only_votable, is_enabled) – filter nad bibliotekom; ulaze samo pesme sa potvrđenim pravom emitovanja koje nije isteklo
- `rotation_clocks` (name, slots json: redosled id-jeva kategorija, ponavlja se dok se sat ne popuni) i `rotation_schedule` (weekday 1–7, hour 0–23, rotation_clock_id; jedinstveno po danu i satu)
- Razmaci ponavljanja su podešavanja (`automation.sep_track_minutes`, `sep_artist_minutes`, `sep_album_minutes`), ne posebna tabela
- `playlists.is_fallback`, `generated_by`, `starts_at`, `ends_at`, `report` (json izveštaj generatora); `playlist_tracks.scheduled_at`, `rotation_category_id`, `duration_estimated`
- Generator (`App\Services\Automation\PlaylistGenerator`) ne ublažava pravila: prazna pozicija se prijavljuje u izveštaju; preklapanje sa postojećim rasporedom se odbija osim uz izričitu zamenu

**Analitika** (implementirano u 1.5.0)
- `listener_snapshots` (sampled_at, listeners, source) – upis svakog minuta, samo kada streaming server vrati broj slušalaca
- `listener_hourly` (hour, samples, avg_listeners, peak_listeners, listener_minutes) – satni zbirovi; ostaju 3 godine, minutni uzorci podrazumevano 90 dana
- `listener_geo` (day, country_code, city, samples, listener_samples, connected_seconds, sessions) – samo uz Icecast admin API i lokalnu GeoLite2-City bazu; IP adrese se ne čuvaju
- `track_plays` je postojeći `track_history` (sa listeners u trenutku emitovanja)
- `stream_settings.icecast_admin_url`, `icecast_admin_user`, `icecast_admin_password` (šifrovano), `icecast_mount`

**Zajednica** (implementirano u 1.6.0)
- `listeners` (nalozi slušalaca, poseban guard `listener`, odvojeno od administratora: name, email, password, email_verified_at, city, bio, locale, is_public, is_banned, ban_reason, last_login_at) i `listener_password_resets`
- `listener_favorites` (listener_id, track_id, jedinstveno)
- Posvete su postojeće `listener_messages` tipa `dedication`; `listener_messages`, `music_requests` i `votes` dobili su `listener_id` (nullable) – brisanjem naloga poruke i želje ostaju, samo se odvezuju
- `comments` (commentable morph, listener_id, parent_id – jedan nivo odgovora, body, status pending/approved/rejected, is_flagged, flag_reason, moderated_by, moderated_at, ip_hash); `articles.comments_open`
- `newsletter_campaigns` (subject, preheader, body, locale, status draft/scheduled/sending/sent/failed, scheduled_at, started_at, sent_at, recipients, sent_count, failed_count, last_subscriber_id, last_error) – slanje u serijama iz cron-a (`exyu:newsletter`, nastavlja se posle prekida), samo potvrđenim (double opt-in) pretplatnicima, odbija se dok mailer nije pravi (log/array)
- Oglašavanje: `advertisements.price_model` (cpm/cpc/flat), `price`, `budget` (reklama se gasi kad stvarni prikazi/klikovi potroše budžet); `sponsorships` (advertiser_id, target `section:*`/`category:id`/`page:id`, label sr/en, logo, target_url, starts_on, ends_on, is_active, impressions_count, clicks_count)

**SEO** (implementirano u 1.7.0)
- `seo_audits` (auditable morph, locale, score 0–100, issues json `{code, level, message}`, word_count, internal_links, checked_at; jedinstveno po stavci i jeziku) – pravila u `App\Services\Seo\SeoAnalyzer`, bez AI-ja
- `link_checks` (url_hash, url, is_internal, sources json – gde se link nalazi, status_code, result pending/ok/retry/broken/unverified, error, fail_count, is_ignored, checked_at) – „neispravan“ tek posle dve uzastopne greške; privatne/lokalne adrese se ne proveravaju
- `search_console_stats` (date, row_hash, page, query, clicks, impressions, ctr, position) – red sa praznim page/query je dnevni zbir (uključuje anonimizovane upite); čuva se 16 meseci; samo posle OAuth povezivanja
- `seo_suggestions` (kind meta/alt/duplicate, subject morph, locale, payload json, status pending/applied/dismissed, ai_run_id, decided_by, decided_at) – izlaz AI SEO agenta, ništa se ne menja bez odluke čoveka
- `seo_reports` (period_start, period_end, data json, ai_summary, ai_run_id, created_by) – nedeljni izveštaj
- Search Console OAuth podaci su podešavanja (`seo.gsc_client_id`, šifrovani `seo.gsc_client_secret` i `seo.gsc_refresh_token`, `seo.gsc_property`)

**Retro funkcije** (implementirano u 1.4.0)
- `songs_of_day` (day unique, track_id, note sr/en, is_auto, chosen_by) – automatski izbor (`exyu:song-of-day`, 00:05) samo ako je uključen u podešavanjima, samo pesme sa potvrđenim pravom emitovanja
- `quizzes` (title, slug, description, decade, is_published), `quiz_questions` (question, options – jedan odgovor po redu, correct, explanation), `quiz_attempts` (score, total, ip_hash)
- `archive_items` (type `cover|poster|photo|ticket`, title, media_id, artist_id, album_id, festival_id, year, source, copyright, is_published)
- „Na današnji dan“, vremenska linija i stranice decenija nemaju sopstvene tabele: sastavljaju se iz događaja, albuma, festivala, pesama dana i istorije emitovanja.

**Infrastruktura**
- `monitor_checks` (check, status `ok|warning|fail|unknown`, message, value, checked_at) – implementirano u 2.0.0; čuva se 30 dana
- CDN i staging nemaju tabele: CDN podešavanja su u `site_settings` (`cdn.*`), staging se uključuje kroz `.env` (`EXYU_ENVIRONMENT`)

## 5. API integracije

| Integracija | Kako | Stanje kada nije podešeno |
|---|---|---|
| Icecast / SHOUTcast | Javni status JSON / XML (već postoji), broj slušalaca iz istog odgovora | Not Connected |
| AzuraCast | REST API (`/api/nowplaying`, `/api/station/{id}/listeners` sa API ključem) – trenutno, sledeće, slušaoci, države | Not Connected |
| Automation softver (RadioDJ, mAirList, …) | Postojeći automation push/pull API sa tokenom | Not Connected |
| Anthropic (AI agenti) | Postojeći `AiGateway`, šifrovani ključ | AI isključen |
| Google Search Console | OAuth 2.0 (client ID/secret koje unosi administrator), Search Analytics API | Not Connected |
| GeoIP | MaxMind GeoLite2 City `.mmdb` fajl koji administrator otpremi (licenca MaxMind-a) | Države/gradovi: Not Connected |
| CDN | Pull CDN domen za statiku (`build/`) na javnom sajtu; provera manifesta, CORS-a i svežine pre uključivanja i svakih 5 min, automatski povratak na lokalne fajlove | Not Connected |
| Mail | Laravel mail (SMTP iz `.env`) | Newsletter slanje onemogućeno uz poruku |

Javni REST API `api/v1` se proširuje read-only krajnjim tačkama za enciklopediju, pesmu dana, na današnji dan i top liste.

## 6. Premium Admin Control Center

- **Design System**: CSS tokeni (`--a-bg`, `--a-surface`, `--a-line`, `--a-text`, `--a-muted`, `--a-accent` vintage orange, `--a-gold`, `--a-burgundy`, `--a-teal`), tamni i svetli set, gustina (`comfortable`/`compact`) i veličina teksta (90–120%) kao klase na `<html>`, čuvaju se po korisniku. Komponente: `x-admin.card`, `x-admin.stat`, `x-admin.empty`, `x-admin.status`, `x-admin.page-header`, `x-admin.confirm`, tabela, filteri, bulk bar.
- **Navigacija**: jedna definicija (`config/admin_nav.php`) sa grupama DASHBOARD, RADIO MANAGEMENT, CONTENT, LISTENERS, AI, BUSINESS, DESIGN, SYSTEM. Stavka je vidljiva samo uz dozvolu i uključen modul; stavke koje vode na isto mesto se ne dupliraju (npr. „Moderation Queue“ i „Listener Messages“ vode na različite filtere iste stranice). Stavke čiji modul nije urađen prikazuju oznaku *Coming Soon* i stranicu koja to objašnjava – ne vode u prazno.
- **Kontrolna tabla**: kartice (widgets) iz registra modula; korisnik bira koje vidi i redosled (drag & drop), čuva se u `users.admin_prefs`. Svaka kartica prikazuje stvarne podatke ili stanje „Not Connected / nema podataka“.
- **Globalna pretraga** (Ctrl+K): svaki modul registruje izvor (pesme, izvođači, albumi, članci, stranice, korisnici, poruke, reklame, podešavanja); rezultati se filtriraju po dozvolama.
- **Quick Actions**: novi članak, nova pesma, uvoz CSV-a, moderacija, backup sada, provera streama…
- **Notification Center**: lista sa filterima i prioritetima, pravila po događaju (prioritet, kanal, uloge/korisnici).
- **Radni tokovi**: koraci (kreira → proverava → odobrava → objavljuje) po tipu sadržaja, sa dozvolom po koraku i istorijom prelaza.
- **Sačuvani filteri, nedavne stranice, masovne akcije** sa potvrdom za brisanje.

## 7. Faze implementacije

| Faza | Sadržaj | Kriterijum prihvatanja |
|---|---|---|
| **1** ✅ 1.3.0 | Modularno jezgro + Premium Admin Control Center (design system, nova navigacija, prilagodljiva kontrolna tabla, globalna pretraga, Quick Actions, Notification Center sa pravilima, radni tokovi za članke, sačuvani filteri, nedavne stranice, svetli/tamni režim, gustina, veličina teksta, mobilni admin) | Testovi zelenih, svi postojeći ekrani rade u novom okviru, nijedna stavka menija ne vodi u prazno |
| **2** ✅ 1.4.0 | Music Encyclopedia + Retro funkcije (pesma dana, na današnji dan, vremenska linija, decenije, arhiva omota/plakata, mapa, kvizovi) | CRUD + javne stranice + API, testovi |
| **3** ✅ 1.5.0 | Radio Automation (rotacija, separacija, clock, generisanje, rezervne plejliste) + Analytics (snimci slušalaca, najslušanije, GeoIP) | Generator poštuje pravila (testovi), statistika samo iz stvarnih snimaka |
| **4** ✅ 1.6.0 | Listener Community (nalozi, omiljene, posvete, komentari, Top 20/50, newsletter kampanje) + Advertising dopune | Registracija sa potvrdom email-a, moderacija, testovi |
| **5** ✅ 1.7.0 | Advanced SEO + AI SEO & Website Manager (treći agent) + Search Console | Analiza, duplikati, linkovi, nedeljni izveštaj, kill switch |
| **6** ✅ 2.0.0 | Monitoring, CDN, keš, staging, dokumentacija instalacije 2.0, release 2.0.0 | Provera na čistoj instalaciji, ZIP paketi |

Svaka faza se završava commit-om, testovima i ažuriranom dokumentacijom. Verzije: 1.3 (faza 1) … 2.0.0 (faza 6).

## 8. Šta sistem ne može da obezbedi sam

- Broj slušalaca, države i gradovi postoje samo ako ih streaming server vraća (ili ako se otpremi GeoIP baza). Bez toga se prikazuje „Not Connected“, nikad procena.
- Search Console podaci zahtevaju Google OAuth nalog vlasnika sajta.
- CDN je spoljna usluga; sistem samo koristi CDN domen koji administrator unese i proveri.
- Audio se ne emituje iz CMS-a: CMS upravlja plejlistama i redom, a emitovanje radi streaming/automation softver.

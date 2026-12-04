# EXYU Radio – Greške i predlozi popravki

Verzija 2.5.0 · audit 2026-12-04

## Status popravki
| Faza | Greške | Status |
|---|---|---|
| Faza 1 – P1 | BUG-01, BUG-02, BUG-03 | ✅ Ispravljeno u **2.5.1**: regresioni testovi, ceo skup testova i provera na staging serveru (Apache sa oba docroot-a, pravi Icecast) |
| Faza 2 – P2 | BUG-04 – BUG-09 | ✅ Ispravljeno u **2.5.2**: regresioni testovi (`tests/Feature/AuditFixesPhase2Test.php`), ceo skup testova i provera na staging serveru |
| Faza 3 – P3 | BUG-10 – BUG-23 | ✅ Ispravljeno u **2.5.3**: `tests/Feature/AuditFixesPhase3Test.php`, `tests/Unit/StreamUrlGuardTest.php`, ceo skup testova i provera na staging serveru. BUG-22 nije reprodukovan (vidi dole). |
| Faza 4 – infrastruktura | BUG-24, BUG-25 (zavisnosti, CI, GitHub, hosting, integracije) | ✅ **2.5.4**: zavisnosti nadograđene, CI radi i zelen je, VPS i cPanel uputstva provereni, komanda za proveru integracija (vidi dole) |

Prioriteti:
- **P0** – kritično (bezbednost ili gubitak podataka u produkciji, odmah).
- **P1** – blokira produkciju ili glavnu funkciju.
- **P2** – važno, rešiti pre ili odmah posle puštanja.
- **P3** – poboljšanje.

**P0 grešaka nije pronađeno.**

| ID | Prioritet | Kratko | Fajl |
|---|---|---|---|
| BUG-01 ✅ 2.5.1 | P1 | Kategorije magazina – greška 500 | `resources/views/site/magazine.blade.php:6` |
| BUG-02 ✅ 2.5.1 | P1 | Root `.htaccess` blokira `/build` (bez CSS/JS) | `.htaccess` (koren aplikacije) |
| BUG-03 ✅ 2.5.1 | P1 | Icecast metapodaci sa dijakritikom (mojibake / HTML entiteti) | `app/Services/StreamService.php` |
| BUG-04 ✅ 2.5.2 | P2 | Monitor i sistemski log čitaju samo `laravel.log` | `app/Services/Monitoring/Monitor.php`, `SystemController::index` |
| BUG-05 ✅ 2.5.2 | P2 | Promena emaila bez trenutne lozinke | `app/Http/Controllers/Admin/ProfileController.php` |
| BUG-06 ✅ 2.5.2 | P2 | Now playing limit 30/min po IP adresi | `app/Providers/AppServiceProvider.php:75` |
| BUG-07 ✅ 2.5.2 | P2 | Odobrena želja ne ulazi u red bez AI | `ModerationController.php`, `RequestQueueController.php` |
| BUG-08 ✅ 2.5.2 | P2 | Zapis `backup_restored` se gubi posle restore-a | `app/Http/Controllers/Admin/BackupController.php:127` |
| BUG-09 ✅ 2.5.2 | P2 | Mobilno zaglavlje – preliv, meni odsečen | `resources/views/components/layouts/site.blade.php` |
| BUG-10 ✅ 2.5.3 | P3 | Nedostaju indeksi | migracije |
| BUG-11 ✅ 2.5.3 | P3 | StreamController::test bez zaštite od privatnih IP adresa (SSRF, samo admin) | `app/Http/Controllers/Admin/StreamController.php` |
| BUG-12 ✅ 2.5.3 | P3 | `/api/v1/*` bez `Accept: application/json` → 302 na admin login | API middleware / exception handler |
| BUG-13 ✅ 2.5.3 | P3 | Sirovi nazivi polja u porukama validacije | `lang/sr/validation.php` (attributes) |
| BUG-14 ✅ 2.5.3 | P3 | Help: link INSTALL → 404 i 9 linkova između dokumenata → 404 | `app/Admin/Dashboard.php:200`, Help renderer |
| BUG-15 ✅ 2.5.3 | P3 | Admin tabele bez horizontalnog skrola na mobilnom | 11 admin view-ova |
| BUG-16 ✅ 2.5.3 | P3 | Brisanje pesme je trajno i kaskadno | `CrudController` / Track `beforeDelete` |
| BUG-17 ✅ 2.5.3 | P3 | Instaler ne postavlja `SESSION_SECURE_COOKIE` za HTTPS | `InstallController` |
| BUG-18 ✅ 2.5.3 | P3 | Liquidsoap API – zavaravajuća poruka 401 | `LiquidsoapController` |
| BUG-19 ✅ 2.5.3 | P3 | RSS link vodi na sitemap.xml | `components/layouts/site.blade.php:68` |
| BUG-20 ✅ 2.5.3 | P3 | `/admin/login` za prijavljenog admina vodi na `/sr` | guest redirect podešavanje |
| BUG-21 ✅ 2.5.3 | P3 | Nebrendirana stranica greške 405 | `resources/views/errors/` |
| BUG-22 ⚪ nije reprodukovan | P3 | Link nepoznatog porekla `/admin/users/89/edit/admin` → 404 | korisnici – edit view |
| BUG-23 ✅ 2.5.3 | P3 | LCP 3,1–3,8 s na mobilnom (web font u h1) | layout / font-display |
| BUG-24 ✅ 2.5.4 | P3 | Zavisnosti: Quill 2.0.3 (1 low), zastarele major verzije | `package.json`, `composer.json` |
| BUG-25 ✅ 2.5.4 | P3 | Nema CI, `main` grana je prazna | GitHub repozitorijum |

---

## P1

### BUG-01 – Kategorije magazina vraćaju grešku 500 · ✅ ispravljeno u 2.5.1
- **Primenjeno:** `@if(isset($category)) … @elseif(isset($tag)) … @endif`. Tag stranica sada prikazuje „#tag“ kao naslov. Test: `tests/Feature/MagazineCategoryPagesTest.php`. Staging: 20/20 stranica kategorija vraća 200.
- **Modul / funkcija:** Magazin, javna stranica kategorije.
- **Koraci:** otvoriti `/sr/magazin/kategorija/<bilo-koja>` ili engleski ekvivalent.
- **Očekivano:** lista članaka iz kategorije.
- **Stvarno:** HTTP 500, „Undefined variable $tag“. Dešava se na svih 20 stranica kategorija (10 sr + 10 en).
- **Ozbiljnost:** visoka; glavna navigacija magazina je neupotrebljiva, a Google beleži 500 greške.
- **Uzrok:** Blade nema direktivu `@elseisset`. Kompajlira se kao običan tekst, pa se `$tag` koristi i kada nije definisan. Greška postoji od prvog commita i nije bila pokrivena testom.
- **Popravka:** zameniti sa `@elseif(isset($tag))` i dodati feature test koji otvara svaku kategoriju i tag.
- **Fajl:** `resources/views/site/magazine.blade.php`, linija 6.

### BUG-02 – Root `.htaccess` blokira `/build`, pa sajt radi bez CSS/JS · ✅ ispravljeno u 2.5.1
- **Primenjeno:** `build` je uklonjen iz liste blokiranih putanja; zahtev se prepisuje u `public/build`. Staging sa docroot = koren aplikacije: CSS, JS i Livewire vraćaju 200; `.env`, `app/`, `storage/`, `vendor/`, `docs/`, `design/`, `composer.json` i `artisan` vraćaju 403.
- **Modul / funkcija:** Deployment, fallback kada docroot nije `public/` (čest slučaj na cPanel hostingu).
- **Koraci:** podesiti docroot na koren aplikacije i otvoriti sajt.
- **Očekivano:** sajt i admin izgledaju isto kao sa docroot = `public`.
- **Stvarno:** `app.css`, `app.js` i Livewire skripta vraćaju 403. Sajt je bez stila, a admin bez JavaScript-a.
- **Ozbiljnost:** visoka za korisnike koji ne mogu da promene docroot.
- **Uzrok:** pravilo `RewriteRule ^(app|bootstrap|…|build|design|docs)(/|$) - [F,L]` blokira i `build`. Asseti se u ovom režimu prepisuju na `public/build/…`, ali zahtev se odbije pre toga.
- **Popravka:**
  1. Ukloniti `build` iz liste blokiranih putanja, ili prvo prepisati `^build/(.*)$ → public/build/$1`.
  2. Proveriti i `design`.
  3. Dodati test na drugom vhostu.
- **Fajl:** `.htaccess` u korenu aplikacije.

### BUG-03 – Naslovi sa dijakritikom iz Icecast-a su pokvareni · ✅ ispravljeno u 2.5.1
- **Primenjeno:** `StreamService::cleanText()` / `cleanMetadata()` za sve izvore metapodataka i za automation API. Nova komanda `exyu:repair-stream-titles` ispravlja staru istoriju. Testovi: `tests/Unit/StreamMetadataCleanTest.php`, `tests/Feature/RepairStreamTitlesTest.php`. Staging sa pravim Icecast-om: oba oblika (`charset=UTF-8` i bez njega) daju „Đurđevdan“, a pesma je povezana sa arhivom.
- **Modul / funkcija:** Radio, now playing, istorija i prepoznavanje pesme.
- **Koraci:** emitovati naslov „Bajaga - Đurđevdan“.
  - Kada se metapodaci šalju bez `charset`, Icecast ih dvostruko kodira.
  - Kada se šalju sa `charset=UTF-8`, `status-json.xsl` vraća HTML entitete.
- **Očekivano:** „Đurđevdan“ se prikazuje ispravno i povezuje sa pesmom u arhivi (omot, link, godina).
- **Stvarno:** prikazuje se „Ä\x90urÄ\x91evdan“ ili „&#272;ur&#273;evdan“. `track_id` je null, a u `track_history` se upisuje pokvaren tekst.
- **Ozbiljnost:** visoka; većina ex-YU naslova ima dijakritike.
- **Uzrok:** parser metapodataka ne dekodira HTML entitete i ne popravlja dvostruko UTF-8 kodiranje.
- **Popravka:**
  1. Uvesti normalizaciju: `html_entity_decode(..., ENT_QUOTES|ENT_HTML5, 'UTF-8')`.
  2. Ako tekst izgleda kao dvostruko kodiran UTF-8, primeniti `mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8')` i prihvatiti rezultat samo ako je ispravan UTF-8.
  3. Tek posle toga raditi `match_key`.
  4. Dodati unit testove za oba oblika.
- **Fajl:** `app/Services/StreamService.php` (Icecast `status-json.xsl` parser).

## P2

### BUG-04 – Monitor uvek prikazuje „Nema grešaka“ · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):** nova klasa `App\Support\LogFiles` čita `laravel.log` i `laravel-YYYY-MM-DD.log`; Monitor i *Sistem* je koriste, a *Sistem* prikazuje ime fajla. Staging: prikazuje `laravel-2026-12-04.log`.
- **Koraci:** proizvesti grešku sa `LOG_CHANNEL=daily`, pa otvoriti Monitoring i Sistem.
- **Očekivano:** greška se vidi u oba prikaza.
- **Stvarno:** „Nema grešaka“, i prazan prikaz loga.
- **Uzrok:** kod čita samo `storage/logs/laravel.log`, a dnevni kanal piše u `laravel-YYYY-MM-DD.log`.
- **Popravka:** čitati najnoviji fajl po šablonu `laravel*.log`.
- **Fajlovi:** `app/Services/Monitoring/Monitor.php::checkErrors()`, `SystemController::index`.

### BUG-05 – Email admin naloga se menja bez trenutne lozinke · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):** `current_password` je obavezan kada se email menja; zapis `email_changed` u bezbednosnom logu i `EmailChangedNotice` na staru adresu. Audit test `test_profile_email_change_requires_password` sada prolazi. Staging UI: bez lozinke → „Polje trenutna lozinka je obavezno.“, a email u bazi ostaje isti.
- **Koraci:** prijavljen admin → Profil → promeniti email → Sačuvaj.
- **Očekivano:** traži se trenutna lozinka, promena se beleži u bezbednosnom logu, a stara adresa dobija obaveštenje.
- **Stvarno:** email se menja odmah, bez lozinke, bez zapisa i bez obaveštenja. Ko preuzme otvorenu sesiju, može da preuzme i nalog preko „Zaboravljena lozinka“.
- **Ozbiljnost:** srednja (potrebna je već otvorena sesija i 2FA).
- **Popravka:**
  1. Pravilo `current_password` kada se email menja.
  2. `SecurityLogger::log('email_changed')`.
  3. Mejl na staru adresu.
- **Fajl:** `app/Http/Controllers/Admin/ProfileController.php::update`.
- **Test:** `tests/Audit/SecurityProbeAuditTest::test_profile_email_change_requires_password` (trenutno FAIL, namerno dokumentuje grešku).

### BUG-06 – Now playing limit 30/min po IP adresi · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):** limit od 300/min po IP adresi, podesiv (`security.nowplaying_rate_per_minute`, najmanje 60); odgovor je već keširan na serveru (`stream.cache_seconds`). Staging crawl na 360 px: 0 grešaka 429 (ranije 25).
- **Stvarno:** plejer šalje zahtev na svakih 15 s i pri svakom učitavanju stranice. Iza deljene IP adrese (CGNAT mobilnih operatera, firme, škole) već ~7 slušalaca dobija 429. Tokom testa 429 je i primećen.
- **Uzrok:** `RateLimiter::for('nowplaying', … Limit::perMinute(30)->by(ip))`.
- **Popravka:**
  1. Keširati odgovor na 5–10 s na serveru.
  2. Podići limit na ~300/min po IP adresi, ili ga vezati za sesiju.
- **Fajl:** `app/Providers/AppServiceProvider.php:75`.

### BUG-07 – Odobrena muzička želja ne ulazi u red bez AI moderatora · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):** `MusicRequest::moderate()` posle ručnog odobravanja poziva `queueForBroadcast()`. Ta metoda nalazi pesmu (`track_id` ili `match_key`), proverava prava i duplikate i stavlja želju u red, povezanu sa slušaocem. Dodato je dugme „U red“ i polje „ID želje“ u *Red za emitovanje*. AI odluke i AI poništavanja rade kao i ranije.
- **Koraci:** slušalac pošalje želju → admin u moderaciji klikne „Odobri“.
- **Očekivano:** želja ulazi u red za emitovanje, a posle emitovanja slušalac vidi status „Emitovano“.
- **Stvarno:** menja se samo `music_requests.status=approved`; `request_queue` se ne kreira. „Dodaj u red“ dodaje pesmu bez veze sa željom. Bez AI-ja status ostaje „Odobren“ zauvek.
- **Uzrok:** samo `ListenerModeratorAgent::override('queue')` povezuje želju sa redom.
- **Popravka:**
  1. Izdvojiti zajedničku metodu „enqueue request“.
  2. Pozivati je iz `ModerationController` (kada se odobri i pesma postoji u arhivi) i iz `RequestQueueController` (opcioni `music_request_id`).
- **Fajlovi:** `app/Http/Controllers/Admin/ModerationController.php:47`, `RequestQueueController.php`.

### BUG-08 – Zapis `backup_restored` se gubi · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):** zapis se vezuje za nalog sa istim emailom u vraćenoj bazi (ili `null`). `meta` čuva ko je vratio backup, fajl i sigurnosni snapshot, a sve se piše i u log fajl. `SecurityLogger` ponavlja upis bez `user_id` ako strani ključ ne prođe.
- **Stvarno:** posle restore-a `SecurityLogger::log('backup_restored', …, $userId)` pada na stranom ključu, jer korisnik iz trenutne sesije možda ne postoji u vraćenoj bazi. SecurityLogger tiho „proguta“ izuzetak, pa se gubi najvažniji zapis.
- **Popravka:**
  1. Proveriti da korisnik postoji; ako ne postoji, upisati `user_id=null` sa imenom i emailom u `meta`.
  2. Pisati i u fajl log.
- **Fajl:** `app/Http/Controllers/Admin/BackupController.php::doRestore`, linija 127.

### BUG-09 – Mobilno zaglavlje izlazi van ekrana · ✅ ispravljeno u 2.5.2
- **Primenjeno (2.5.2):**
  - Zaglavlje: manji razmaci, logo i dugmad na uskim ekranima; pretraga se ispod 360 px premešta u mobilni meni.
  - Kartice „Najpopularniji“ i „Trenutno se emituje“ dobile su `min-w-0`.
  - Staging: 0 od 7 stranica sa prelivom na 320, 360, 390 i 1440 px; ceo crawl na 360 px: 0 od 54 (ranije 51).
- **Koraci:** otvoriti bilo koju javnu stranicu na širini 360 ili 390 px.
- **Stvarno:** dugme menija je odsečeno za ~11 px, a stranica ima horizontalni skrol (51 od 54 stranice).
- **Popravka:**
  1. Smanjiti razmake i sakriti sekundarne elemente zaglavlja ispod `sm`.
  2. Dodati `min-w-0` i `flex-shrink`.
  3. Proveriti na 320 px.
- **Fajl:** `resources/views/components/layouts/site.blade.php`.

## P3 (ukratko)

- **BUG-10 – indeksi.** Dodati indekse na:
  - `tracks.external_id`, `jingles.external_id`, `request_queue.external_id`;
  - `licenses.installation_id`, `license_activations.installation_id`, `license_events.installation_id`;
  - `newsletter_campaigns.last_subscriber_id`.
- **BUG-11 – SSRF.** U `StreamController::test` iskoristiti istu proveru privatnih i rezervisanih IP adresa koja već postoji u LinkChecker-u. Rizik je mali jer funkciju koristi samo admin.
- **BUG-12 – API greške.** API rute bez `Accept: application/json` treba da vraćaju JSON 401, a ne 302 na admin login.
- **BUG-13 – nazivi polja.** Dodati prevode u `attributes`:
  - `artist_name`, `festival_id`, `media_id`, `title.sr`, `title.en`, `body.sr`, `edition_id` i druge;
  - za jezička polja koristiti `title.*`.
- **BUG-14 – Help linkovi.**
  - `route('admin.help', 'INSTALL')` promeniti u `INSTALL-cPanel`.
  - U Help renderer-u prepisivati `XYZ.md` linkove u `route('admin.help', 'XYZ')`.
- **BUG-15 – admin tabele.** Obmotati tabele u `overflow-x-auto` na 11 stranica: users, backups, seo, api-tokens, audit, history, license, not-found, roles, security, stream.
- **BUG-16 – brisanje pesme.** Uvesti soft delete ili potvrdu sa prikazom šta će sve biti obrisano (glasovi, plejliste, red, omiljene).
- **BUG-17 – secure cookie.** Instaler treba da postavi `SESSION_SECURE_COOKIE=true` kada se instalira preko HTTPS-a. Trenutno je to samo dokumentovan ručni korak.
- **BUG-18 – Liquidsoap 401.** Kada provajder nije shoutcast, vratiti 409 i poruku „Provider nije SHOUTcast/Liquidsoap“.
- **BUG-19 – RSS.** Napraviti pravi RSS feed za magazin, ili ukloniti `<link rel="alternate" type="application/rss+xml">`.
- **BUG-20 – `/admin/login`.** Za prijavljenog admina na admin putanjama preusmeriti na `/admin`.
- **BUG-21 – stranica 405.** Dodati `resources/views/errors/405.blade.php` u stilu sajta.
- **BUG-22 – neispravan link.** Pronaći izvor relativnog linka `edit/admin` na stranici za izmenu korisnika.
- **BUG-23 – LCP.**
  - Za font: `font-display: swap`, preload fonta za naslov ili sistemski font za h1.
  - Cilj je LCP < 2,5 s.
- **BUG-24 – zavisnosti.** Planirati nadogradnje:
  - Quill;
  - Livewire 4, google2fa 9, Vite 8, laravel-vite-plugin 3;
  - Anthropic SDK.

  Ništa nije automatski ažurirano.
- **BUG-25 – GitHub.**
  - Dodati GitHub Actions: `composer audit`, `php artisan test`, `npm run build`.
  - Odlučiti koja grana je produkciona i spojiti feature granu.

## Rezultat faze 3 (2.5.3)

- **BUG-10:** migracija `2027_09_01_000100_audit_indexes`. Svih 7 indeksa je potvrđeno na stagingu (MariaDB).
- **BUG-11:** `StreamService::assertFetchableUrl()` (test veze i metapodaci):
  - dozvoljeno: http/https, localhost i LAN;
  - odbijeno: 169.254.x.x, 0.x, multicast i IPv6 link-local;
  - preusmerenja se ne prate.

  Privatne adrese nisu blokirane namerno, jer stream server često radi na istom serveru.
- **BUG-12:** `shouldRenderJsonWhen(api/*)`. Staging: `/api/v1/me` bez zaglavlja → 401 `application/json`.
- **BUG-13:**
  - CRUD forme šalju nazive polja kao nazive atributa;
  - u `lang/sr|en/validation.php` dodati su nazivi za ugnježdena i modulska polja;
  - primer: „Polje Festival je obavezno.“, „Polje naslov (SR) je obavezno.“
- **BUG-14:** linkovi `XYZ.md` u Pomoći prepisuju se u `admin/help/XYZ`; link o cron-u vodi na `INSTALL-cPanel`.
- **BUG-15:** promene u `admin.css`:
  - tabele skroluju u svojoj kartici (ispod 1024 px);
  - `.a-card { min-width: 0 }`;
  - grid bez kolona dobija `minmax(0,1fr)`.

  Staging na 390 px: preliv ima samo `/admin/ad-reports/print`, stranica za štampu (ranije 14 stranica). Na 1440 px: 0 od 150.
- **BUG-16:** `Track::deletionImpact()` i potvrda „Brisanje pesme“. Staging: brisanje bez potvrde → povratak na pesmu sa objašnjenjem, a pesma ostaje.
- **BUG-17:** instaler preko HTTPS-a upisuje `SESSION_SECURE_COOKIE=true` na poslednjem koraku.
- **BUG-18:** 409 „Provider mismatch…“ uz ispravan token; pogrešan token i dalje vraća 401. Proveren na stagingu.
- **BUG-19:** `/feed/{sr|en}.xml` (RSS 2.0, 30 članaka, keš 15 min). Staging: ispravan XML sa 30 stavki; `<link rel="alternate">` vodi na feed.
- **BUG-20:** `redirectUsersTo` vodi na Kontrolni centar za `admin/*`.
- **BUG-21:** `errors/4xx.blade.php` za 405, 419 i 429 (brendirano, na srpskom).
- **BUG-22 – nije reprodukovan:** svih 189 admin stranica za detalje i izmenu pregledano je na relativne linkove. Jedini su bili linkovi u Pomoći (ispravljeni u BUG-14) i `?days=` (ispravni). Izvor `/admin/users/89/edit/admin` nije pronađen.
- **BUG-23 – pravi uzrok:** kompresija nije obuhvatala `text/javascript`, pa se JS slao nekomprimovan (Livewire: 210 KB umesto 73 KB). Ispravljeno u `public/.htaccess`; dodat je i preload naslovnog fonta.
  - Lighthouse mobilni, staging: LCP 2,9–3,1 s (ranije 3,7–4,0 s); Performance 82–91 (ranije 72–82).
  - **Cilj < 2,5 s još nije dostignut.** Sledeći korak: učitavati Livewire samo na stranicama koje ga koriste i smanjiti broj fontova iznad prevoja.

## Rezultat faze 4 (2.5.4)

- **BUG-24 – zavisnosti:**
  - nadograđeno: Livewire 3.8 → 4.4, google2fa 8 → 9.1, tinker 2 → 3, Anthropic SDK 1.17, Vite 7 → 8, laravel-vite-plugin 2 → 3, Tailwind 4 (najnovija), concurrently 10;
  - `composer audit`: 0 nalaza;
  - `npm audit`: 1 nalaz niske ozbiljnosti (Quill 2.0.3, `getSemanticHTML`). Funkcija se ne koristi, HTML se čisti na serveru, a ispravka Quill-a još ne postoji. CI pada tek na nalazima ozbiljnosti moderate ili više.
- **Livewire 4 – provera u pregledaču (Apache i Nginx):**
  - SPA navigacija, forma za želje (blur i validacija), top lista, poruke;
  - moderacija: tabovi, pretraga, osvežavanje na 10 s;
  - 0 grešaka u konzoli; svih 150 admin stranica bez grešaka i prelivanja.
  - Nove putanje `/livewire-<heš>/…` uvažene su u 404 obradi i izboru teme.
- **Lighthouse:** posle nadogradnje LCP 3,0–3,1 s, Performance 87–89 (isto kao 2.5.3). Livewire skripta je veća: 96 KB umesto 73 KB gzip.
- **BUG-25 – CI:**
  - radni tok je bio u `exyu-radio/.github/` i GitHub ga nikad nije pokrenuo; sada je u korenu (`.github/workflows/exyu-radio.yml`) i pokreće PHP testove, `composer audit`, `npm audit` i Vite build;
  - prvo pokretanje je otkrilo 2 testa zavisna od lokalnog `.env`-a (`APP_URL`; guard u `actingAsAdmin`). Oba su ispravljena, nijedan test nije preskočen;
  - CI je zelen za push i pull request.
- **Ažuriranje 2.5.3 → 2.5.4 – provereno na kopiji:**
  - preko admin updatera: sve stranice 200, Livewire 4 radi;
  - preko SSH postupka iz uputstva: `vendor/` je identičan paketu (20.716 fajlova).
  - Proba je otkrila da ručno prepisivanje ostavlja zastarele fajlove u `vendor/`. Updater ih od 2.5.4 uklanja i briše keš paketa, a uputstva su dopunjena.
- **Hosting:**
  - `docs/INSTALL-VPS.md` i šabloni `deploy/vps/` (Nginx, PHP-FPM pool, cron, systemd) provereni su sa Nginx-om i PHP 8.3-FPM: `.env` i `.git` vraćaju 403, PHP u `uploads/` vraća 404, JS je gzip sa trajnim kešom;
  - cPanel uputstvo dopunjeno (Livewire putanja za Cloudflare, upload ≥ 64M).
- **Integracije:** komanda `php artisan exyu:integrations` uživo proverava stream, AzuraCast, AI, SMTP, captcha, GA4 i Search Console, bez ispisa tajni.
  - Na stagingu: stream OK (Icecast); ostale integracije su „nije podešeno“, jer pravi pristupi nisu dostupni u testnom okruženju.
  - **Proveru sa pravim ključevima vlasnik pokreće na produkcionom serveru**, posle unosa pristupa u admin panel.

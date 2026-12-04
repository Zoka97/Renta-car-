# EXYU Radio – Izveštaj funkcionalnog testiranja

Verzija koja je testirana: **2.5.0** (instalacioni paket `exyu-radio-2.5.0-install.zip`)
Datum audita: 2026-12-04
Okruženje: izolovana staging instalacija (Apache + PHP 8.3 + MariaDB 10.11), `APP_ENV=production`, `APP_DEBUG=false`, sa pravim Icecast2 serverom za test strima. Na produkciji ništa nije menjano niti testirano destruktivno.

Statusi: **PASS** · **FAIL** · **PARTIAL** · **NOT TESTED** · **NOT IMPLEMENTED** · **BLOCKED** (nedostaje pristup ili nalog).
Detalji za svaki FAIL/PARTIAL nalaze se u `BUGS-AND-FIXES.md` (oznaka BUG-xx).

## Kako je testirano

- Čista instalacija iz paketa preko web instalera, zatim 2FA i pokretanje Licensing Managera kroz UI.
- Automatski crawl **svih 150 admin stranica** na praznoj bazi i **148 stranica sa podacima**, uz **189 stranica za detalje i izmenu**. Za svaku stranicu proveravani su HTTP status, greške u konzoli i preliv (overflow) na mobilnom ekranu (390 px).
- Generičke CRUD probe (kreiranje, izmena, provera da je sačuvano, brisanje) kroz pravi browser (Playwright).
- Matrica uloga za 6 uloga × sve admin rute (`tests/Audit/RoleMatrixAuditTest.php`).
- Test zaštite vlasnika (`tests/Audit/OwnerProtectionAuditTest.php`).
- Pravi Icecast2 strim (sinusni ton preko ffmpeg-a), sa promenama metapodataka, prekidom i oporavkom.
- Test sa velikim brojem podataka: 1.000 izvođača, 20.000 pesama, 2.000 članaka i 100.000 zapisa istorije (svi označeni sa `AUDIT-LOAD`).
- Postojeći automatski testovi: 216 testova u `php artisan test` (AI agenti preko `FakeAiGateway`).

## Rezultati po oblastima

### A. Instalacija, prijava, osnovni sistem

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-01 | Instalacija iz ZIP paketa (web instaler) | PASS | Baza, admin nalog i ključ su kreirani. |
| F-02 | Zaključavanje instalera nakon instalacije | PASS | `/install` vraća 404. |
| F-03 | 2FA podešavanje i obavezna 2FA za admina | PASS | Admin je blokiran dok ne završi 2FA. |
| F-04 | Prijava: CSRF, throttle, ista poruka greške | PASS | 419 bez tokena; 429 posle 5 pogrešnih lozinki; nema otkrivanja da li nalog postoji. |
| F-05 | Rotacija sesije posle prijave | PASS | |
| F-06 | 2FA throttle | PASS | 429 posle 6 pokušaja. |
| F-07 | Odjava | PASS | |
| F-08 | `/admin/login` dok je admin već prijavljen | PARTIAL | Preusmerava na javni sajt `/sr` umesto na dashboard (BUG-20). |

### B. CMS moduli (admin)

| ID | Modul | Status | Napomena |
|---|---|---|---|
| F-09 | Dashboard | PARTIAL | Radi, ali link „Uputstvo za instalaciju“ vodi na 404 (BUG-14). |
| F-10 | Članci (CRUD, nacrt, objava, soft delete) | PASS | |
| F-11 | Članci – masovne akcije | PASS | Ruta `articles-bulk`. |
| F-12 | Kategorije i tagovi magazina (admin) | PASS | |
| F-13 | Mediji (upload, re-encode slika) | PASS | Opasni fajlovi su odbijeni (vidi SECURITY-AUDIT). |
| F-14 | Galerije | PASS | |
| F-15 | Stranice (pages) | PASS | |
| F-16 | Izvođači | PASS | Brisanje je blokirano ako izvođač ima pesme. |
| F-17 | Pesme / muzička arhiva | PARTIAL | CRUD radi; brisanje pesme je trajno i kaskadno briše glasove, playliste, red želja i omiljene (BUG-16). |
| F-18 | Žanrovi, tagovi, izdavači (labels) | PASS | |
| F-19 | Plejliste | PASS | |
| F-20 | Rotacione kategorije | PASS | |
| F-21 | Festivali (izdanja, nastupi) | PASS | |
| F-22 | Mesta (places) | PASS | |
| F-23 | Kvizovi | PASS | |
| F-24 | Oglašivači i reklame | PASS | |
| F-25 | Newsletter (pretplatnici, kampanje) | PASS | CRUD radi; stvarno slanje nije testirano (vidi F-71). |
| F-26 | Korisnici i uloge | PASS | Matrica uloga bez odstupanja. |
| F-27 | API tokeni | PASS | |
| F-28 | Podešavanja / SEO alati | PASS | `/admin/seo-tools/duplicates` sa 20 hiljada pesama: 466 ms. |
| F-29 | Backup i restore | PARTIAL | Restore radi (98 tabela, sigurnosni snapshot, odbijanje pogrešnog ključa), ali se zapis `backup_restored` u bezbednosnom logu gubi (BUG-08). |
| F-30 | Monitoring | PARTIAL | Uvek prikazuje „Nema grešaka“ kada je `LOG_CHANNEL=daily` (BUG-04). |
| F-31 | Sistem (pregled loga) | PARTIAL | Isti uzrok kao F-30 (BUG-04). |
| F-32 | Pomoć (Help / dokumentacija) | PARTIAL | 9 linkova između dokumenata vodi na 404 (BUG-14). |
| F-33 | Audit log / bezbednosni log | PASS | |
| F-34 | Pretraga u adminu / komandna paleta | PASS | |
| F-35 | Poruke validacije | PARTIAL | Prikazuju se sirovi nazivi polja: „artist name“, „festival id“, „title.sr“, „media id“ (BUG-13). |
| F-36 | Prikaz admin tabela na mobilnom | PARTIAL | 11 stranica bez horizontalnog skrola za tabelu (BUG-15). |
| F-37 | Sve admin stranice bez greške (150 prazno / 148 sa podacima / 189 detalja) | PASS | Nema 500 grešaka ni grešaka u konzoli, osim navedenih 404 linkova. |

### C. Radio

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-38 | Podešavanje strima + dugme „Testiraj“ | PASS | Testirano sa pravim Icecast2 serverom. |
| F-39 | LIVE / OFF AIR – stvarno stanje | PASS | Nema lažnog LIVE statusa. |
| F-40 | Javni plejer – reprodukcija | PASS | Icecast je registrovao slušaoca (0→1). |
| F-41 | Prekid strima → OFF AIR + „Ponovno povezivanje…“ | PASS | |
| F-42 | Automatski oporavak strima | PASS | Vraća se na LIVE i nastavlja da svira. |
| F-43 | Now playing – naslovi bez dijakritika | PASS | Pesma je prepoznata u arhivi (godina, link). |
| F-44 | Now playing – naslovi sa dijakritikom (Đ, ž, ć…) | FAIL | Mojibake ili HTML entiteti; pesma nije prepoznata; neispravni zapisi u istoriji (BUG-03). |
| F-45 | Istorija emitovanja (track history) | PARTIAL | Radi za ASCII naslove, pogrešna je za naslove sa dijakritikom (BUG-03). |
| F-46 | Now playing API pod opterećenjem slušalaca | PARTIAL | Limit 30 zahteva/min po IP adresi daje 429 već kod ~7 slušalaca iza iste IP adrese (BUG-06). |
| F-47 | Automation API (now-playing POST, token) | PASS | |
| F-48 | Liquidsoap pull API (`next`, requests, schedule) | PASS | 204/200 kada je provajder shoutcast. |
| F-49 | Liquidsoap API kada provajder nije shoutcast | PARTIAL | Vraća „Unauthorized“ i sa ispravnim tokenom; poruka zavarava (BUG-18). |
| F-50 | Provider Manager (prebacivanje provajdera) | PASS | |
| F-51 | AutoDJ pravila razmaka (pesma, izvođač, album) | PASS | Pravila su u `PlaylistGenerator` i pokrivena testovima. |
| F-52 | Muzičke želje – odobravanje bez AI | FAIL | „Odobri“ ne dodaje želju u red za emitovanje, a slušalac ostaje na statusu „Odobren“ zauvek (BUG-07). |
| F-53 | Muzičke želje – AI moderator „queue“ | PASS | Testirano sa FakeAiGateway. |
| F-54 | Ručno „Dodaj u red“ | PARTIAL | Dodaje pesmu u red, ali bez veze sa željom slušaoca (BUG-07). |
| F-55 | AzuraCast integracija sa pravim serverom | BLOCKED | Nema AzuraCast servera; postoje samo simulirani testovi. |
| F-56 | SHOUTcast DNAS sa pravim serverom | BLOCKED | Umesto njega testiran je Icecast2. |
| F-57 | 7-dnevni kontinuirani test emitovanja | NOT TESTED | Plan postoji (TEST-7-DANA); zahteva produkcioni server. |

### D. Magazin i javni sajt

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-58 | Naslovna, slušaj uživo, arhiva, pretraga | PASS | |
| F-59 | Lista članaka i članak | PASS | |
| F-60 | Kategorije magazina (10 sr + 10 en) | FAIL | Greška 500 na svim stranicama kategorija (BUG-01). |
| F-61 | Tag stranice magazina | PASS | |
| F-62 | Javne forme (kontakt, poruke, posvete, želje) | PASS | Unos se čisti od XSS-a. |
| F-63 | SEO (title, description, canonical, hreflang, OG, JSON-LD) | PASS | |
| F-64 | sitemap.xml / robots.txt | PASS | 4092 URL-a. |
| F-65 | RSS | NOT IMPLEMENTED | Link „RSS“ u zaglavlju vodi na sitemap.xml (BUG-19). |
| F-66 | Mobilno zaglavlje (360/390 px) | FAIL | Dugme menija je odsečeno za ~11 px; preliv na 51 od 54 javne stranice (BUG-09). |
| F-67 | Stranica 405 greške | PARTIAL | Generička Symfony stranica bez brenda (BUG-21). |

### E. AI agenti

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-68 | AI novinar i ostali agenti (logika, red, odobravanje) | PASS | Pokriveno automatskim testovima preko FakeAiGateway. |
| F-69 | AI agenti sa pravim API ključem | BLOCKED | Nema API ključa u staging okruženju. |

### F. Integracije

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-70 | GA4 / Google Search Console | BLOCKED | Nema naloga. |
| F-71 | SMTP – stvarno slanje mejlova | BLOCKED | Nema SMTP pristupa. |
| F-72 | Turnstile / hCaptcha | BLOCKED | Nema ključeva. |

### G. Licenciranje i zaštita vlasnika

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-73 | Licensing Manager (pokretanje, prikaz) | PASS | Postojeće licence i aktivacije nisu menjane tokom audita. |
| F-74 | `/admin/licensing` samo za vlasnika | PASS | |
| F-75 | Zaštita Super Admin vlasnika (brisanje, blokada, degradacija, reset 2FA, prenos) | PASS | 15 provera, sve uspešne. |
| F-76 | Administrator ne može da kreira ili dodeli super_admin | PASS | |

### H. Deployment

| ID | Funkcija | Status | Napomena |
|---|---|---|---|
| F-77 | Hosting sa docroot = `public/` | PASS | |
| F-78 | Hosting sa docroot = koren aplikacije (fallback `.htaccess`) | FAIL | `/build` je blokiran (403), pa sajt i admin rade bez CSS/JS (BUG-02). |
| F-79 | HTTPS / HSTS / secure cookie na pravom domenu | NOT TESTED | Nema domena. |
| F-80 | Vercel | BLOCKED | Arhitektonski nekompatibilno (vidi DEPLOYMENT-AUDIT). |
| F-81 | CI na GitHub-u | NOT IMPLEMENTED | `.github/workflows` ne postoji. |
| F-82 | Fizički mobilni uređaji | NOT TESTED | Testirano samo emulacijom. |

## Zbir

| Status | Broj |
|---|---|
| PASS | 51 |
| PARTIAL | 14 |
| FAIL | 5 |
| BLOCKED | 7 |
| NOT TESTED | 3 |
| NOT IMPLEMENTED | 2 |
| **Ukupno** | **82** |

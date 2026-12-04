# EXYU Radio – Kompletan CMS audit

Verzija 2.5.0 · audit 2026-12-04 · izvođač: Claude Code (automatizovani i ručni testovi na izolovanoj staging instalaciji).

Ovaj dokument povezuje sve delove audita.
- Detalji testova: `FUNCTIONAL-TEST-REPORT.md`
- Greške i popravke: `BUGS-AND-FIXES.md`
- Bezbednost: `SECURITY-AUDIT.md`
- Performanse: `PERFORMANCE-AUDIT.md`
- Baza: `DATABASE-AUDIT.md`
- Deployment: `DEPLOYMENT-AUDIT.md`
- Plan: `RECOMMENDED-ROADMAP.md`
- Spremnost za produkciju: `PRODUCTION-READINESS.md`

## 1. Pravila koja su poštovana
- Produkcioni kod **nije menjan**. Dodati su samo izveštaji (`AUDIT/`) i posebni testovi za audit (`tests/Audit/`), koji nisu deo redovnog skupa testova.
- Destruktivni testovi rađeni su samo na staging instalaciji, uz sigurnosni snapshot.
- Stvarni podaci, korisnici, muzika, podešavanja i licence nisu brisani niti menjani; licenciranje i aktivacija nisu menjani.
- Tajne nisu prikazane u izveštajima.
- Sve što nije moglo da se testira označeno je sa NOT TESTED ili BLOCKED.

## 2. Inventar sistema

**Tehnologija:**
- Laravel 12, PHP 8.3, Livewire 3 + Alpine, Tailwind 4 / Vite, MariaDB/MySQL;
- 216 automatskih testova.

**Obim:**
- 106 tabela;
- ~150 admin stranica (GET ruta bez parametara);
- 6 uloga: super_admin, administrator, editor, moderator, advertising_manager, seo_manager.

**Admin – 20 sekcija:**
1. Dashboard
2. Magazin (članci, kategorije, tagovi, masovne akcije)
3. Mediji i galerije
4. Stranice
5. Muzička arhiva (izvođači, pesme, albumi, žanrovi, tagovi, izdavači, duplikati, EXYU-TRACK ID)
6. Plejliste i rotacija
7. Automatizacija / AutoDJ (kategorije, džinglovi, pravila razmaka, Liquidsoap)
8. Radio kontrolni centar (strim, now playing, istorija, Provider Manager, AzuraCast, SHOUTcast)
9. Slušaoci (želje sa 7 statusa, poruke, posvete, glasanje, omiljene, analitika)
10. Moderacija
11. AI (novinar, moderator i drugi agenti, orkestracija i bezbednost, budžet)
12. Festivali, mesta, kvizovi
13. Oglašavanje
14. Newsletter
15. SEO alati, GA4, Search Console
16. Korisnici, uloge, API tokeni
17. Bezbednost i audit log
18. Backup / restore
19. Monitoring / Sistem
20. Licenciranje (samo vlasnik), Pomoć

**Javni sajt:**
- sr i en verzija: naslovna, slušaj uživo, trenutno se emituje, arhiva, magazin, festivali, kvizovi, forme za slušaoce, pretraga;
- SEO, sitemap, robots.

**API:** `/api/v1` (javni i sa bearer tokenom), automation API, Liquidsoap pull API.

## 3. Rezime rezultata

| Oblast | Ocena | Glavni nalaz |
|---|---|---|
| Instalacija i prijava | ✅ Dobro | Instaler, 2FA, throttle, CSRF |
| CMS moduli | ✅ Dobro | CRUD radi u svim modulima; manji UX problemi |
| Uloge i zaštita vlasnika | ✅ Odlično | 0 odstupanja; vlasnik je potpuno zaštićen |
| Radio (Icecast) | ⚠️ Delimično | LIVE/OFF AIR je istinit, oporavak radi; **dijakritike u naslovima ne rade** |
| Muzičke želje | ⚠️ Delimično | Bez AI-ja odobrena želja ne ulazi u red |
| Magazin javno | ❌ Greška | **Kategorije vraćaju 500** |
| AI agenti | ⚠️ Logika testirana | Pravi API nije testiran (nema ključa) |
| Bezbednost | ✅ Dobro | Nema P0; 2 P2 slabosti |
| Performanse | ✅ Dobro | ≤ 0,5 s sa 20k pesama; LCP na mobilnom 3–4 s |
| Baza | ✅ Dobro | utf8mb4, FK; nedostaje 7 indeksa |
| Mobilni prikaz | ⚠️ Delimično | Javno zaglavlje izlazi van ekrana na 360/390 px |
| Deployment | ⚠️ | Vercel nije pogodan; nema CI; `main` grana je prazna |

Funkcionalni testovi (82 provere):

| Status | Broj |
|---|---|
| PASS | 51 |
| PARTIAL | 14 |
| FAIL | 5 |
| BLOCKED | 7 |
| NOT TESTED | 3 |
| NOT IMPLEMENTED | 2 |

Greške po prioritetu:

| Prioritet | Broj |
|---|---|
| P0 | 0 |
| P1 | 3 |
| P2 | 6 |
| P3 | 16 |

## 4. Funkcije koje su samo vizuelne ili nepovezane
- **RSS:** link postoji u zaglavlju, ali feed ne postoji (vodi na sitemap) – BUG-19.
- **Monitor „Nema grešaka“:** izgleda kao da radi, a sa dnevnim logom nikada ne vidi greške – BUG-04.
- **„Odobri“ u moderaciji želja (bez AI-ja):** menja status, ali ne pokreće emitovanje – BUG-07.
- Integracije bez ključeva (GA4, Search Console, SMTP, captcha, AI, AzuraCast) jasno su označene kao „Nije povezan“; ne prikazuju lažne podatke. ✅
- Nema lažnog LIVE statusa ni izmišljenih brojeva slušalaca. ✅

## 5. Testna infrastruktura (samo staging, nije deo projekta)
- Apache vhost-ovi na portovima 8080 i 8081;
- baza `exyu_audit`;
- Icecast2 na portu 8010 i ffmpeg izvor zvuka;
- podaci za test označeni sa `AUDIT-LOAD`, `AUDIT-TEST` i `AUDXSS`.

Sve postoji samo u privremenom kontejneru sesije.

# EXYU RADIO

**„Zvuk koji nikada ne prolazi.“**

Kompletan, samostalan sistem za internet radio stanicu EXYU RADIO: retro-premium sajt sa kasetofon playerom, namenski CMS (`/admin`), live feed poruka i muzičkih želja sa moderacijom, ExYu muzički magazin, muzička arhiva i enciklopedija, retro funkcije, radio automation (rotacija i generisanje rasporeda), analitika slušanosti, zajednica slušalaca (nalozi, omiljene pesme, posvete, komentari), newsletter kampanje, top lista sa glasanjem, Advertising Manager, SEO sistem sa SEO analizom, proverom linkova i Google Search Console-om, tri AI agenta (istoričar, moderator, SEO menadžer), monitoring sistema sa obaveštenjima, CDN za statiku, staging režim, dvojezičnost (`/sr/`, `/en/`), PWA, bezbednosni sistem, backup/restore, sistem ažuriranja i instalacioni čarobnjak.

Sistem ne zavisi od razvojne platforme: radi na standardnom cPanel hostingu (PHP + MySQL/MariaDB), a sav sadržaj se menja kroz CMS.

## Tehnologije

| Sloj | Tehnologija |
|---|---|
| Backend | Laravel 12, PHP 8.2+ (preporuka 8.3) |
| Baza | MySQL 8+ ili MariaDB 10.4+ |
| Frontend | Blade, Livewire 3, Alpine.js, Tailwind CSS 4 (Vite) |
| Server | Apache ili LiteSpeed (cPanel) |
| Streaming | Spoljni Icecast / SHOUTcast server (odvojen od web hostinga) |

## Brza instalacija (hosting)

1. Preuzmite `exyu-radio-X.Y.Z-install.zip` (pravi se skriptom `build/release.sh`, sadrži sve produkcione zavisnosti).
2. Raspakujte ga na hosting, a document root domena usmerite na folder `public/`.
3. Kreirajte MySQL bazu i korisnika (cPanel → MySQL Databases).
4. Otvorite `https://vas-domen/install` i pratite čarobnjak.
5. Dodajte cron zadatak: `* * * * * cd /putanja/do/aplikacije && php artisan schedule:run >> /dev/null 2>&1`.
6. Admin → Sistem → Monitoring → „Proveri sada“, i spoljni uptime monitor na `https://vas-domen/up`.

Detaljno: [docs/INSTALL-cPanel.md](docs/INSTALL-cPanel.md) (deljeni hosting) ili [docs/INSTALL-VPS.md](docs/INSTALL-VPS.md) (sopstveni server, Nginx), ili [docs/RAILWAY.md](docs/RAILWAY.md) (Railway, Docker).

## Dokumentacija

| Dokument | Sadržaj |
|---|---|
| [RAILWAY.md](docs/RAILWAY.md) | Postavljanje na Railway (Docker, MySQL, volumen `/data`, domen, ažuriranje iz Git-a) |
| [INSTALL-VPS.md](docs/INSTALL-VPS.md) | Instalacija na VPS (Ubuntu, Nginx, PHP-FPM, MariaDB), šabloni u `deploy/vps/`, HTTPS, cron, ažuriranje preko SSH-a |
| [INSTALL-cPanel.md](docs/INSTALL-cPanel.md) | Instalacija na cPanel hosting, zahtevi, SSL, cron, SMTP, moduli, kontrolna lista pre puštanja u rad |
| [DATABASE.md](docs/DATABASE.md) | Konfiguracija baze, tabele, migracije, privatnost |
| [ADMIN-ACCOUNTS.md](docs/ADMIN-ACCOUNTS.md) | Kreiranje administratora, uloge, 2FA, oporavak naloga |
| [USER-GUIDE.md](docs/USER-GUIDE.md) | Rad u CMS-u: Admin Control Center, kontrolna tabla, pretraga, obaveštenja, tok odobravanja, stranice, članci, moderacija, reklame, SEO |
| [ARCHITECTURE-2.0.md](docs/ARCHITECTURE-2.0.md) | Plan CMS 2.0: moduli, baza, integracije i faze razvoja |
| [STREAMING.md](docs/STREAMING.md) | Povezivanje Icecast/SHOUTcast strima, metapodaci, sledeća pesma, automation API |
| [BACKUP-RESTORE.md](docs/BACKUP-RESTORE.md) | Automatski i ručni backup, backup van hostinga, vraćanje, prelazak na drugi server, izveštaj testa |
| [UPDATE.md](docs/UPDATE.md) | Ažuriranje CMS-a (i sa 1.x na 2.0) i pravljenje paketa |
| [MONITORING.md](docs/MONITORING.md) | Monitoring, spoljni uptime monitor, keš, optimizacija i CDN |
| [STAGING.md](docs/STAGING.md) | Testna kopija sajta na cPanel-u, anonimizacija podataka |
| [SECURITY.md](docs/SECURITY.md) | Bezbednosne mere i preporuke |
| [API.md](docs/API.md) | Javni i autentifikovani API |
| [DEVELOPMENT.md](docs/DEVELOPMENT.md) | Razvojno okruženje, testovi, struktura koda |
| [THEMES.md](docs/THEMES.md) | Teme: Retro Pop & Rock, podešavanja, pregled, format ZIP paketa teme |
| [LICENSING.md](docs/LICENSING.md) | Licenciranje: aktivacija, Upravljanje licencama, paketi za kupce, oporavak |
| [AI-AGENTS.md](docs/AI-AGENTS.md) | AI istoričar, AI moderator i red muzičkih želja, AI SEO menadžer, AI novinar (ExYu Magazine), bezbednost, limiti |
| [PLAN-ZAVRSETKA.md](docs/PLAN-ZAVRSETKA.md) | Pregled stanja prema konačnim zahtevima i plan završetka |
| [SECURITY-REVIEW.md](docs/SECURITY-REVIEW.md) | Rezultati bezbednosnog pregleda (2.5.0) i ispravke |
| [SERVICES.md](docs/SERVICES.md) | Spisak spoljnih servisa i zavisnosti (obavezni i opcioni) |
| [VPS-STREAMING.md](docs/VPS-STREAMING.md) | Postavljanje streaming servera: AzuraCast ili Icecast + Liquidsoap |
| [MAINTENANCE.md](docs/MAINTENANCE.md) | Redovno održavanje: dnevno, nedeljno, mesečno; komande; rešavanje problema |
| [TEST-7-DANA.md](docs/TEST-7-DANA.md) | Lista za sedmodnevni test emitovanja pre puštanja u rad |
| [LIMITATIONS.md](docs/LIMITATIONS.md) | **Šta nije implementirano ili je ograničeno** |

Brending (logo u SVG i PNG verzijama, ikonice, favicon, splash ekrani) nalazi se u `public/brand/`, a izvorni generator u `design/logo/`.

## Razvoj

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate   # podesite DB_* ili koristite /install
php artisan migrate --seed
npm run build
php artisan exyu:create-admin admin@example.com
php artisan serve
php artisan test                                    # PHPUnit feature testovi
```

## Licenca

Izvorni kod je vlasništvo EXYU RADIO. Korišćene biblioteke otvorenog koda zadržavaju svoje licence (MIT/BSD); fontovi Russo One, Michroma i Inter su pod SIL Open Font License.

# EXYU Radio – Audit deployment-a (GitHub, Vercel, hosting)

Verzija 2.5.0 · 2026-12-04

## GitHub repozitorijum

| Provera | Stanje | Status |
|---|---|---|
| Repozitorijum | `Zoka97/Renta-car-` (privatni) | — |
| Grana `main` | Sadrži samo `LICENSE` i `dunav-drive-next.zip`; **CMS nije na main grani** | PARTIAL |
| CMS kod | Grana `claude/exyu-radio-complete-system-7iau4u`, folder `exyu-radio/` | PASS |
| `.env`, `vendor/`, `node_modules/`, `dist/` | Nisu u repozitorijumu | PASS |
| CI (GitHub Actions) | Ne postoji | NOT IMPLEMENTED |
| Ime repozitorijuma | „Renta-car-“ ne odgovara projektu; preporuka je poseban repo, npr. `exyu-radio` | P3 |

Preporuka:
1. Napraviti poseban privatni repozitorijum ili spojiti granu u `main` (odluka vlasnika).
2. Dodati GitHub Actions: `composer install`, `composer audit`, `php artisan test`, `npm ci && npm run build`.

## Vercel

**Status: BLOCKED (arhitektonski nekompatibilno).** Instalacija na Vercel nije pokretana.

| Zahtev EXYU Radio CMS-a | Vercel |
|---|---|
| MySQL/MariaDB baza | Ne postoji; potrebna je spoljna baza (PlanetScale, Aiven…), uz kašnjenje i dodatni trošak |
| Trajni disk (uploads, backup, logovi, keš, sesije, licence) | Disk je privremen i samo za čitanje; sve upload-ovano se gubi |
| Scheduler svakog minuta (`schedule:run`) i `queue:work` za AI i redove | Cron ima ograničenja; dugotrajni radnici ne postoje |
| Dugački zahtevi (backup, restore, AI generisanje, sinhronizacija biblioteke) | Vremenski limit funkcije (sekunde do nekoliko minuta) |
| Apache `.htaccess`, web instaler koji piše `.env` | Ne postoji; `.env` se ne može pisati |
| PHP | Samo kroz runtime zajednice (`vercel-php`), bez zvanične podrške |

Zaključak: Vercel je namenjen frontend i serverless aplikacijama (Next.js). Laravel CMS sa bazom, upload-om, cron-om i radnicima radio bi samo delimično, a podaci bi se gubili.

### Preporučene alternative

| Opcija | Za koga | Napomena |
|---|---|---|
| **cPanel hosting sa PHP 8.3 i MySQL** | Najjednostavnije | Postoji uputstvo `docs/INSTALL-cPanel.md`; docroot postaviti na `public/` (vidi BUG-02); cron `* * * * *`. |
| **VPS (Hetzner, DigitalOcean, Contabo)** + Nginx/Apache + MariaDB + Supervisor | Najbolje za radio | Na istom serveru mogu da rade Icecast/AzuraCast i CMS; puna kontrola. |
| **Laravel Forge / Ploi + VPS** | Automatizovan deploy sa GitHub-a | Deploy na push, SSL, cron, queue. |
| **Railway / Render** (Docker) | PaaS | Potrebni su Dockerfile, trajni volumen i spoljna baza; srednje složeno. |

## Instalacioni paket

| Provera | Status |
|---|---|
| ZIP paket (install/update) sa SHA256 | PASS |
| Web instaler, zaključavanje posle instalacije | PASS |
| docroot = `public/` | PASS |
| docroot = koren aplikacije (fallback `.htaccess`) | FAIL (BUG-02) |
| `SESSION_SECURE_COOKIE` za HTTPS | PARTIAL (ručni korak, BUG-17) |
| HTTPS/HSTS na pravom domenu | NOT TESTED |

## Pre produkcije (checklista)
1. Domen + SSL (Let's Encrypt), `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, HSTS.
2. `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=daily` (posle BUG-04).
3. Cron `* * * * * php artisan schedule:run` i trajni `queue:work` (Supervisor).
4. Backup van servera i probni restore.
5. Strim server (Icecast/SHOUTcast/AzuraCast) i 7-dnevni test emitovanja.
6. SMTP, GA4, Search Console, captcha i AI ključ: povezati i testirati.

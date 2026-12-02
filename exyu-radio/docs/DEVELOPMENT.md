# Razvoj i struktura koda

## Okruženje

```bash
composer install
npm ci
cp .env.example .env && php artisan key:generate
# .env: APP_ENV=local, APP_DEBUG=true, DB_* (MySQL/MariaDB), SESSION_SECURE_COOKIE izostaviti
php artisan migrate --seed
php artisan exyu:create-admin admin@example.test
echo '{}' > storage/app/installed.json      # ili prođite kroz /install
npm run dev        # Vite sa hot reload-om (ili npm run build)
php artisan serve
```

Izgrađeni CSS/JS (`public/build/`) je u repozitorijumu, da hosting ne bi zahtevao Node.js. Posle izmena u `resources/css`, `resources/js` ili Blade šablonima (Tailwind klase) pokrenite `npm run build`.

## Testovi

```bash
php artisan test
```

PHPUnit feature testovi (SQLite u memoriji): instalacija i zaključavanje, javne stranice, SEO (sitemap, robots, hreflang, Schema), redirect i 404, bezbednosna zaglavlja, blokada IP, prijava sa 2FA, uloge i dozvole, page builder i čišćenje HTML-a, revizije i autosave, zakazane objave, sekcije početne strane, podešavanja, moderacija (CAPTCHA, honeypot, rate limit, filter reči, grupne akcije, API), stream metapodaci (Icecast, offline, automation API), reklame (rotacija, istek, klikovi, CTR, CSV), glasanje i top lista, backup/restore, paket za ažuriranje, SEO Manager, šifrovana podešavanja, audit log, brisanje ličnih podataka.

GitHub Actions (`.github/workflows/tests.yml`) pokreće testove pri svakom push-u.

## Struktura

| Putanja | Sadržaj |
|---|---|
| `app/Http/Controllers/Site` | Javni sajt |
| `app/Http/Controllers/Admin` | Admin panel (`CrudController` – generički CRUD sa poljima i kolonama; `Concerns/ManagesContent` – status, zakazivanje, SEO, revizije, autosave) |
| `app/Http/Controllers/Api` | API v1 |
| `app/Http/Controllers/InstallController.php` | Čarobnjak za instalaciju |
| `app/Livewire` | Forme za poruke, želje, kontakt, newsletter, glasanje, live feed; `Admin/ModerationQueue` |
| `app/Models` | Eloquent modeli; `Concerns/HasTranslations` (JSON prevodi), `HasRevisions`, `Moderatable`, `Auditable` |
| `app/Services` | Stream (metapodaci), Media (upload/WebP), Seo, Ads, Chart, Backup, Updater, Captcha, ContentFilter, HtmlSanitizer, TwoFactor, Analytics, SystemCheck |
| `app/Support` | Podešavanja, audit/bezbednosni log, Installer, BlockSanitizer, helperi (`setting()`, `t()`, `lroute()`…) |
| `config/exyu.php` | Jezici, URL segmenti, moduli, tipovi sekcija i blokova, uloge i dozvole, upload |
| `config/exyu_settings.php` | Definicija globalnih podešavanja (forma se generiše automatski) |
| `routes/web.php`, `admin.php`, `api.php`, `console.php` | Rute i artisan komande / raspored |
| `resources/views/site`, `admin`, `install`, `livewire`, `components` | Blade šabloni |
| `resources/js/radio.js` | Player (Alpine store): reprodukcija, ponovno povezivanje, metapodaci, Media Session, analyser |
| `public/sw.js` | Service worker (PWA, offline stranica) |
| `lang/en.json` | Engleski prevod interfejsa (srpski je izvorni jezik u kodu) |
| `design/logo` | Generator logotipa |
| `build/release.sh` | Pravljenje instalacionog i update paketa |

## Dodavanje

- **Novo globalno podešavanje**: dodajte ga u `config/exyu_settings.php` – forma i čuvanje rade automatski; čitanje `setting('kljuc')`.
- **Nova dozvola**: `config/exyu.php` → `permissions` (+ `role_permissions`), zatim `php artisan exyu:sync-permissions`.
- **Novi tip sekcije početne**: `home_section_types` + `resources/views/site/sections/<tip>.blade.php` (+ opcije u `HomeSectionController::OPTIONS`).
- **Novi blok page buildera**: `page_block_types` + `resources/views/site/blocks/<tip>.blade.php` + čišćenje u `BlockSanitizer` + editor u `admin/content/page-builder.blade.php`.
- **Novi jezik**: `config/exyu.php` → `locales` i `slugs`, `lang/<kod>.json`.

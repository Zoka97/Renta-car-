# Baza podataka

## Konfiguracija

Podaci za vezu nalaze se u `.env` (popunjava ih čarobnjak):

```
DB_CONNECTION=mysql        # ili mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=korisnik_exyu
DB_USERNAME=korisnik_exyu
DB_PASSWORD=...
DB_PREFIX=                 # opciono, npr. exyu_
```

Kodna strana: `utf8mb4` / `utf8mb4_unicode_ci` (ispravno čuva č, ć, ž, š, đ i emoji).

Ručna instalacija bez čarobnjaka (SSH):

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan exyu:create-admin admin@example.com --name="Ime Prezime"
echo '{}' > storage/app/installed.json
```

## Migracije

Sve tabele su definisane Laravel migracijama u `database/migrations/` (primarni i strani ključevi, indeksi, vremenske oznake). Nove migracije iz paketa za ažuriranje izvršavaju se automatski (Admin → Sistem → „Izvrši migracije“ ili `php artisan migrate --force`).

Za ručni uvid u šemu, backup sadrži i `database.sql` (MySQL dump).

## Glavne tabele

| Oblast | Tabele |
|---|---|
| Korisnici i dozvole | `users`, `roles`, `permissions`, `role_user`, `permission_role`, `personal_access_tokens`, `password_reset_tokens` |
| Sadržaj | `pages`, `page_revisions` (revizije stranica i članaka), `articles`, `categories`, `article_category`, `tags`, `article_tag`, `galleries`, `gallery_media`, `music_facts`, `custom_fields` |
| Navigacija i početna | `menus`, `menu_items`, `home_sections` |
| Mediji | `media` |
| Podešavanja i prevodi | `site_settings`, `translations` |
| Slušaoci | `listener_messages`, `music_requests`, `moderation_logs`, `contact_messages`, `subscribers` |
| Muzika | `artists`, `albums`, `tracks`, `genres`, `track_history`, `playlists`, `playlist_tracks`, `votes`, `chart_snapshots`, `chart_snapshot_entries` |
| Streaming | `stream_settings` |
| Reklame | `advertisers`, `advertisements`, `ad_placements`, `ad_events` |
| SEO | `seo_metadata`, `redirects`, `not_found_logs` |
| Bezbednost i sistem | `audit_logs`, `security_logs`, `blocked_ips`, `backups`, `notifications`, `page_views`, `sessions`, `cache`, `jobs` |

Prevodivi sadržaj (naslovi, tekstovi, slug-ovi) čuva se kao JSON po jeziku (`{"sr": "...", "en": "..."}`) u istom redu – jedan sajt, jedna baza.

## Privatnost

- IP adrese posetilaca (poruke, želje, glasovi, statistika) čuvaju se samo kao HMAC heš sa tajnim ključem aplikacije – originalna IP adresa se ne može rekonstruisati.
- `exyu:privacy-purge` (svaki dan u 04:15) briše stare heševe i zastarele zapise prema podešavanjima.
- **Admin → Privatnost (GDPR)**: pronalaženje i trajno brisanje svih poruka, želja, kontakt poruka i newsletter prijava jedne osobe (po emailu ili imenu), uključujući audit snimke tih zapisa.
- Lozinke se čuvaju kao Argon2id heš; 2FA tajne i osetljiva podešavanja (SMTP, FTP, CAPTCHA tajni ključ) šifrovani su ključem aplikacije (`APP_KEY`).

> **Važno:** `APP_KEY` iz `.env` čuvajte na sigurnom. Bez njega šifrovani podaci (2FA, lozinke servisa) se ne mogu pročitati ni posle vraćanja backupa.

# Instalacija na cPanel hosting

## 1. Zahtevi hostinga

| Zahtev | Minimum |
|---|---|
| PHP | 8.2 ili noviji (preporuka 8.3) |
| PHP ekstenzije | pdo, pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo, gd, zip, curl, dom, filter, session; preporučeno: intl, bcmath ili gmp |
| Baza | MySQL 8.0+ ili MariaDB 10.4+ (utf8mb4) |
| Web server | Apache ili LiteSpeed sa `mod_rewrite` |
| SSL | Obavezan za produkciju (cPanel → SSL/TLS Status → AutoSSL / Let's Encrypt) |
| Cron | Mogućnost dodavanja cron zadatka (svakog minuta) |
| Prostor | ~120 MB za aplikaciju + mediji + backup fajlovi |

Čarobnjak (`/install`) proverava PHP verziju, ekstenzije, dozvole foldera, `.env` i SSL pre nastavka. Isti spisak je kasnije dostupan u **Admin → Sistem i ažuriranja → Provera servera**.

PHP verziju i ekstenzije birate u cPanel → **Select PHP Version** (ili *MultiPHP Manager*).

## 2. Postavljanje fajlova

**Preporučeno (document root = `public/`):**

1. cPanel → File Manager: kreirajte folder van `public_html`, npr. `/home/KORISNIK/exyu`.
2. Otpremite `exyu-radio-X.Y.Z-install.zip` u taj folder i raspakujte ga (*Extract*).
3. cPanel → **Domains** → izaberite domen → *Document Root* postavite na `/home/KORISNIK/exyu/public`.

**Ako document root ne može da se promeni:** raspakujte ZIP direktno u `public_html`. Priložena `.htaccess` datoteka u korenu prosleđuje zahteve u `public/` i blokira direktan pristup folderima `app`, `config`, `storage`, `vendor` i fajlu `.env`. Ovo je rezervna varijanta; prva je bezbednija.

## 3. Dozvole

- Folderi `storage/`, `bootstrap/cache/` i `public/uploads/` moraju biti upisivi za PHP (obično 755; na nekim hostinzima 775).
- Fajl `.env` se kreira automatski pri prvom otvaranju sajta (iz `.env.example`, sa novim `APP_KEY`). Ako hosting to ne dozvoli, kopirajte `.env.example` u `.env` ručno i postavite dozvolu 640.

## 4. Baza podataka

cPanel → **MySQL Databases**:
1. Kreirajte bazu (npr. `korisnik_exyu`).
2. Kreirajte korisnika sa jakom lozinkom.
3. Dodelite korisniku **ALL PRIVILEGES** nad bazom.

Detalji: [DATABASE.md](DATABASE.md).

## 5. Čarobnjak

Otvorite `https://vas-domen/install`:

1. **Dobrodošli**
2. **Provera servera** – crvene stavke su obavezne, narandžaste su preporuke.
3. **Baza podataka** – server (obično `localhost`), port 3306, naziv baze, korisnik, lozinka, opcioni prefiks tabela, adresa sajta. Čarobnjak proverava vezu, upisuje podatke u `.env`, kreira tabele i osnovne podatke (uloge, dozvole, podešavanja, meniji, sekcije početne, kategorije magazina, pravne stranice, reklamne pozicije). **Demo sadržaj se ne kreira.**
4. **Administrator** – naziv radija, ime, email i lozinka glavnog administratora (najmanje 12 znakova, velika i mala slova, broj).
5. **Gotovo** – instalacija se zaključava (`storage/app/installed.json`); `/install` od tada vraća 404, a svaki pokušaj se beleži u bezbednosni log. `.env` se prebacuje na `APP_ENV=production`, `APP_DEBUG=false`.

Za ponovnu instalaciju na istom serveru (samo ako ste sigurni) obrišite `storage/app/installed.json` i bazu.

## 6. Cron (obavezno)

cPanel → **Cron Jobs** → *Once Per Minute*:

```
* * * * * cd /home/KORISNIK/exyu && php artisan schedule:run >> /dev/null 2>&1
```

Ako `php` nije prava verzija, koristite punu putanju, npr. `/usr/local/bin/ea-php83` ili `/opt/cpanel/ea-php83/root/usr/bin/php`.

Cron pokreće: automatski backup, snimke nedeljne/mesečne top liste, brisanje starih ličnih podataka, osvežavanje zakazanih objava i čišćenje tokena. **Admin → Sistem** prikazuje da li cron radi.

## 7. Posle instalacije

1. Prijava: `https://vas-domen/admin` → obavezno podešavanje 2FA (Google Authenticator, Authy, 1Password…). Sačuvajte rezervne kodove.
2. **Globalna podešavanja → Email (SMTP)**: SMTP podaci (za obaveštenja moderatorima, reset lozinke, potvrdu naloga slušalaca i newsletter kampanje – bez SMTP-a te funkcije ne rade). Dugme „Pošalji test email“.
3. **Globalna podešavanja → Bezbednost**: CAPTCHA (ugrađena matematička, ili Cloudflare Turnstile / hCaptcha).
4. **Globalna podešavanja → SEO**: GA4 ID, Google Search Console verifikacija.
5. **Streaming**: kada imate streaming server – [STREAMING.md](STREAMING.md).
6. **Backup**: podesite backup van hostinga – [BACKUP-RESTORE.md](BACKUP-RESTORE.md).
7. Unesite sadržaj: stranice, članke, izvođače/pesme, menije, sekcije početne.

## 8. Cloudflare

Sistem prepoznaje stvarnu IP adresu posetioca iz `CF-Connecting-IP` samo kada zahtev zaista dolazi sa Cloudflare mreže. Preporuka: SSL režim **Full (strict)**, keširanje HTML-a isključeno za `/admin*`, `/api/*` i `/livewire/*`.

## 9. Česti problemi

| Problem | Rešenje |
|---|---|
| Greška 500 odmah | Proverite PHP verziju (8.2+) i da su `storage/` i `bootstrap/cache/` upisivi; pogledajte `storage/logs/`. |
| Stranice osim početne daju 404 | `mod_rewrite` nije aktivan ili `.htaccess` nije otpremljen (skriveni fajlovi u File Manager-u: *Settings → Show Hidden Files*). |
| „Fajl .env nije upisiv“ | Postavite dozvolu 640/660 za `.env`, ili ga popunite ručno. |
| Slike se ne prikazuju | Proverite da postoji `public/uploads/` i da je upisiv. |
| Email ne stiže | Podesite SMTP u admin panelu i pošaljite test email. |

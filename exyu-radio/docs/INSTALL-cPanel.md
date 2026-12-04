# Instalacija na cPanel hosting (EXYU RADIO CMS 2.0)

Za sopstveni server (VPS sa Nginx-om) pogledajte [INSTALL-VPS.md](INSTALL-VPS.md).

Kratak redosled: zahtevi → fajlovi → baza → čarobnjak → cron → SMTP → moduli → monitoring → kontrolna lista.

## 1. Zahtevi hostinga

| Zahtev | Minimum |
|---|---|
| PHP | 8.2 ili noviji (preporuka 8.3) |
| PHP ekstenzije | pdo, pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo, gd, zip, curl, dom, filter, session; preporučeno: intl, bcmath ili gmp |
| Baza | MySQL 8.0+ ili MariaDB 10.4+ (utf8mb4) |
| Web server | Apache ili LiteSpeed sa `mod_rewrite` |
| SSL | Obavezan za produkciju (cPanel → SSL/TLS Status → AutoSSL / Let's Encrypt) |
| Cron | Mogućnost dodavanja cron zadatka (svakog minuta) |
| Prostor | ~150 MB za aplikaciju + mediji + backup fajlovi (preporuka 2 GB slobodno) |
| Memorija | `memory_limit` 256M (uvoz CSV-a, backup, slike) |
| Otpremanje | `upload_max_filesize` i `post_max_size` najmanje 64M (paket za ažuriranje ima ~40 MB) |
| Odlazni HTTPS | Potreban za AI agente, Search Console, CDN proveru, proveru linkova i backup van servera (opciono) |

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

Cron pokreće: automatski backup, monitoring (svakih 5 min), uzorkovanje slušalaca, red muzičkih želja, objavu zakazanog sadržaja, newsletter kampanje, generisanje rasporeda emitovanja, pesmu dana, snimke top liste, SEO analizu, proveru linkova, uvoz Search Console-a, nedeljni SEO izveštaj, brisanje starih ličnih podataka i čišćenje tokena. **Admin → Monitoring** prikazuje da li cron radi (provera „Cron“ se meri uživo).

Ako u `.env` promenite `QUEUE_CONNECTION` sa `sync` na `database`, dodajte i drugi cron (svakog minuta):

```
* * * * * cd /home/KORISNIK/exyu && php artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

## 7. Posle instalacije

1. Prijava: `https://vas-domen/admin` → obavezno podešavanje 2FA (Google Authenticator, Authy, 1Password…). Sačuvajte rezervne kodove. Administrator iz čarobnjaka je **vlasnik sistema**.
1. **Licenca**: unesite licencni ključ (*Licenca*). Na vlasničkoj verziji pokrenite *Upravljanje licencama* i preuzmite ključ izdavača – [LICENSING.md](LICENSING.md).
2. **Globalna podešavanja → Email (SMTP)**: SMTP podaci (za obaveštenja moderatorima, reset lozinke, potvrdu naloga slušalaca i newsletter kampanje – bez SMTP-a te funkcije ne rade). Dugme „Pošalji test email“.
3. **Globalna podešavanja → Bezbednost**: CAPTCHA (ugrađena matematička, ili Cloudflare Turnstile / hCaptcha).
4. **Globalna podešavanja → SEO**: GA4 ID, Google Search Console verifikacija.
5. **Streaming**: kada imate streaming server – [STREAMING.md](STREAMING.md).
6. **Backup**: podesite backup van hostinga – [BACKUP-RESTORE.md](BACKUP-RESTORE.md).
7. **Moduli** (*Control Center → Moduli*): uključite samo ono što koristite (magazin, enciklopedija, automation, zajednica slušalaca, oglašavanje, AI, napredni SEO, monitoring…). Isključen modul nestaje iz menija i sa sajta; podaci ostaju.
8. **AI agenti** (opciono): unesite Anthropic API ključ i budžet – [AI-AGENTS.md](AI-AGENTS.md).
9. **Monitoring**: *Sistem → Monitoring → Proveri sada*; dodajte spoljni uptime monitor za `https://vas-domen/up` – [MONITORING.md](MONITORING.md).
10. **Performanse**: *Sistem → Monitoring → Performanse → Optimizuj*. CDN (opciono) – [MONITORING.md](MONITORING.md#cdn-za-statičke-fajlove).
11. Unesite sadržaj: stranice, članke, izvođače/pesme, menije, sekcije početne.

### Kontrolna lista pre puštanja u rad

- [ ] `https://` radi i *Monitoring → SSL sertifikat* je „U redu“
- [ ] *Performanse* ne prikazuje upozorenje za `APP_DEBUG`
- [ ] *Monitoring → Cron* je „U redu“ (posle nekoliko minuta)
- [ ] Test email stiže (*Globalna podešavanja → Email*), *Monitoring → Slanje emaila* je „U redu“
- [ ] Prvi backup je napravljen i preuzet; backup van servera podešen
- [ ] `php artisan exyu:integrations` (cPanel → Terminal, ako postoji) nema nijednu `GREŠKA` – [MONITORING.md](MONITORING.md#provera-spoljnih-integracija-komandna-linija)
- [ ] 2FA uključena za sve administratore
- [ ] *Monitoring* nema grešaka; spoljni uptime monitor prati `/up`
- [ ] Za probe ažuriranja napravljena staging kopija – [STAGING.md](STAGING.md)

## 8. Cloudflare

Sistem prepoznaje stvarnu IP adresu posetioca iz `CF-Connecting-IP` samo kada zahtev zaista dolazi sa Cloudflare mreže. Preporuka: SSL režim **Full (strict)**, keširanje HTML-a isključeno za `/admin*`, `/api/*` i `/livewire*` (od 2.5.4 Livewire koristi putanju `/livewire-<heš>/…`, npr. `/livewire-a938f4b5/update`; pravilo neka pokriva sve što počinje sa `/livewire`).

## 9. Česti problemi

| Problem | Rešenje |
|---|---|
| Greška 500 odmah | Proverite PHP verziju (8.2+) i da su `storage/` i `bootstrap/cache/` upisivi; pogledajte `storage/logs/`. |
| Stranice osim početne daju 404 | `mod_rewrite` nije aktivan ili `.htaccess` nije otpremljen (skriveni fajlovi u File Manager-u: *Settings → Show Hidden Files*). |
| „Fajl .env nije upisiv“ | Postavite dozvolu 640/660 za `.env`, ili ga popunite ručno. |
| Slike se ne prikazuju | Proverite da postoji `public/uploads/` i da je upisiv. |
| Email ne stiže | Podesite SMTP u admin panelu i pošaljite test email. |
| Izmena `.env` nema efekta | Konfiguracija je keširana: *Performanse → Optimizuj* (ili *Obriši keš*). |
| „Cron nikad nije pokrenut“ | Proverite putanju do `php` i foldera u cron komandi; izlaz preusmerite u fajl da vidite grešku. |

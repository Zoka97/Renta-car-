# Postavljanje na Railway

EXYU RADIO na Railway-u radi kao Docker kontejner: PHP 8.3 + Apache, sa Railway MySQL bazom i trajnim volumenom za podatke. U repozitorijumu je sve spremno:

| Fajl | Namena |
|---|---|
| `railway.json` (koren repozitorijuma) | Railway gradi sliku iz `exyu-radio/Dockerfile`; provera zdravlja je `/up` |
| `.dockerignore` (koren) | U sliku ulazi samo `exyu-radio/`, bez lokalnih fajlova |
| `exyu-radio/Dockerfile` | PHP 8.3 + Apache, ekstenzije (pdo_mysql, gd, intl, zip, bcmath, exif, opcache), Composer paketi |
| `exyu-radio/deploy/railway/entrypoint.sh` | Priprema volumen, pri svakom pokretanju izvršava migracije i pokreće raspoređivač (cron) |

> **Provereno (2.5.5):** slika je izgrađena i pokrenuta lokalno, uz MariaDB kontejner, volumen `/data` i HTTPS proxy ispred aplikacije, kao na Railway-u. Rezultati:
> - čarobnjak za instalaciju radi do kraja, a prijava traži 2FA;
> - kolačići su `secure`, a svi linkovi su `https://`;
> - Livewire radi (SPA navigacija, forme);
> - posle novog postavljanja sajt ostaje instaliran, a otpremljeni fajlovi ostaju sačuvani;
> - raspoređivač radi svakog minuta.
>
> Nije probano na samom Railway nalogu. Nazivi menija u Railway panelu mogu se razlikovati od navedenih, jer se panel menja.

## 1. Projekat

1. Na [railway.com](https://railway.com): **New Project → Deploy from GitHub repo**, pa izaberite `Zoka97/Renta-car-`.
2. U podešavanjima servisa (**Settings → Source**) izaberite granu. Sistem je na grani `main`, kada se spoji pull request, ili do tada na grani `claude/exyu-radio-complete-system-7iau4u`.
3. **Root Directory ostavite prazno.** `railway.json` u korenu repozitorijuma sam pokazuje na `exyu-radio/Dockerfile`.

## 2. Baza

U istom projektu: **+ New → Database → MySQL**. Podaci za vezu su u kartici **Variables** MySQL servisa:

| Polje u čarobnjaku | Railway promenljiva | Uobičajena vrednost |
|---|---|---|
| Server | `MYSQLHOST` | `mysql.railway.internal` (privatna mreža projekta) |
| Port | `MYSQLPORT` | `3306` |
| Naziv baze | `MYSQLDATABASE` | `railway` |
| Korisnik | `MYSQLUSER` | `root` |
| Lozinka | `MYSQLPASSWORD` | (kopirajte iz Variables) |

## 3. Volumen (obavezno)

U servisu aplikacije dodajte volumen sa putanjom montiranja **`/data`** (**Settings → Volumes**, ili desni klik na servis → *Attach volume*). Na volumenu se čuvaju:
- `.env` sa ključem aplikacije i podacima baze;
- `storage/`: backup fajlovi, logovi, keš, oznaka instalacije;
- `public/uploads/`: slike i mediji;
- teme koje sami instalirate.

**Bez volumena se sve to briše pri svakom novom postavljanju.** Log kontejnera tada prikazuje upozorenje.

## 4. Domen

U servisu aplikacije: **Settings → Networking → Generate Domain**. Ako Railway pita za port, unesite **8080**. Kasnije možete dodati i svoj domen (*Custom Domain*, CNAME zapis kod registra domena).

Pri prvom pokretanju kontejner pravi `/data/.env` sa adresom `https://<railway-domen>`. Ako domen dodate ili promenite kasnije, promenite i `APP_URL` u `/data/.env` (preko *Shell*-a servisa), ili u **Variables** servisa dodajte promenljivu `APP_URL=https://vas-domen`. Zatim restartujte servis.

## 5. Instalacija

Otvorite `https://<vaš-domen>/install` i pratite čarobnjak:
1. U koraku „Baza“ unesite podatke iz koraka 2.
2. U koraku „Administrator“ unesite vaše ime, email i jaku lozinku. Taj nalog je **vlasnik sistema**.
3. Prijavite se na `/admin` i podesite 2FA.

Dalje važi kontrolna lista iz [INSTALL-cPanel.md](INSTALL-cPanel.md#7-posle-instalacije): SMTP, licenca, captcha, moduli, backup van servera. Za proveru integracija koristite Railway konzolu servisa (*Shell*, ako je dostupan):

```bash
su -s /bin/sh www-data -c "cd /var/www/html && php artisan exyu:integrations"
```

## 6. Ažuriranje

Na Railway-u se **ne koristi** *Sistem i ažuriranja → Ažuriranje CMS-a*; u Docker slici je isključeno. Nova verzija se postavlja ovako:
1. Izmene se šalju (push) na granu koju Railway prati.
2. Railway gradi novu sliku i zamenjuje kontejner.
3. Pri pokretanju se automatski izvršavaju migracije baze, a teme se osvežavaju.

Podaci na volumenu i u bazi ostaju. Pre većih promena napravite backup (*Backup i restore*) i preuzmite ga.

## 7. Cron i radnici

Raspoređivač (`schedule:run` svakog minuta) radi u istom kontejneru, pa poseban cron servis nije potreban. *Admin → Monitoring → Cron* posle nekoliko minuta mora biti „U redu“. Red zadataka radi sinhrono (`QUEUE_CONNECTION=sync`).

## 8. Emitovanje zvuka

Railway servis za sajt **ne emituje zvuk**. Stream server (AzuraCast, Icecast ili SHOUTcast) treba da bude na posebnom VPS-u ili kod stream provajdera ([VPS-STREAMING.md](VPS-STREAMING.md)), a sajt se sa njim povezuje kroz *Admin → Streaming*. Beskonačni audio strim kroz Railway troši mnogo saobraćaja, koji se plaća.

## Česti problemi

| Problem | Rešenje |
|---|---|
| Postavljanje pada na „healthcheck“ | Pogledajte *Deploy Logs*. `/up` mora da vrati 200; najčešći uzrok je greška pri izgradnji ili nedostajući volumen. |
| Sajt preusmerava na `http://` ili prijava ne radi | `/data/.env` mora imati `TRUSTED_PROXIES=*` (upisuje se automatski pri prvom pokretanju) i `APP_URL=https://…`. |
| Greška baze u čarobnjaku | Server mora biti privatni host (`mysql.railway.internal`), a MySQL servis mora biti u istom projektu. |
| Posle postavljanja nema slika ili podešavanja | Volumen nije montiran na `/data`. |
| Promena u `.env` nema efekta | Restartujte servis (*Restart*): pri pokretanju se keš konfiguracije pravi iznova. |

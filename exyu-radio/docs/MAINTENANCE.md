# Održavanje

Šta raditi redovno da bi sajt i emitovanje radili pouzdano. Većinu posla obavlja cron; ovde je ono što proverava čovek.

## Svakog dana (2 minuta)

- *Admin → Kontrolna tabla*: obaveštenja (zvono) i status modula.
- *Sistem → Monitoring*: sve provere zelene (stream, cron, disk, backup, baza, greške, SSL, email).
- *AI agenti*: nacrti koji čekaju odobrenje (AI novinar, AI istoričar) i red muzičkih želja.
- *Zajednica*: komentari i prijave koje čekaju moderaciju.

## Svake nedelje

- *Backup i restore*: poslednji backup je uspeo i poslat van hostinga (status „poslato“).
- *Bezbednost*: sumnjive IP adrese, neuspele prijave, blokade.
- *Sistem → Logovi*: nove greške.
- *SEO*: nedeljni izveštaj, neispravni linkovi.
- *AI orkestracija i bezbednost*: potrošnja prema budžetu, greške agenata.
- *Oglašavanje*: kampanje koje ističu ili su potrošile budžet.

## Svakog meseca

- **Probno vraćanje backupa** na test instalaciji ([STAGING.md](STAGING.md), [BACKUP-RESTORE.md](BACKUP-RESTORE.md)).
- Obrišite stare kopije backupa na udaljenom FTP/SFTP serveru (sistem ih tamo ne briše).
- GeoLite2 baza: preuzmite novu verziju u `storage/app/geoip/` (ako koristite države/gradove slušalaca).
- Korisnici i uloge: uklonite naloge koji više ne treba da imaju pristup; svi administratori imaju 2FA.
- Prostor na disku hostinga i VPS-a (mediji, logovi, backupi).
- Ažuriranja operativnog sistema na streaming VPS-u (`apt update && apt upgrade`), AzuraCast `./docker.sh update`.

## Svaka 3–6 meseci

- Ažuriranje CMS-a na novu verziju ([UPDATE.md](UPDATE.md)) – sistem pre ažuriranja sam pravi backup baze.
- PHP verzija na hostingu (podržana verzija, najmanje 8.3).
- Promena lozinki za FTP/SFTP, SMTP i API ključeve ako ih je neko napustio tim.
- Provera da `.env`, `APP_KEY` i (vlasnik) ključ izdavača licenci postoje na sigurnom mestu van servera.

## Za programera / pri svakom ažuriranju koda

```bash
composer audit          # poznate ranjivosti PHP biblioteka
npm audit               # poznate ranjivosti JS biblioteka
php artisan test        # automatski testovi
```

## Korisne komande (SSH ili cPanel Terminal)

| Komanda | Namena |
|---|---|
| `php artisan exyu:monitor` | Sve provere sistema odmah |
| `php artisan exyu:backup --type=full --offsite` | Backup baze i medija sa slanjem van hostinga |
| `php artisan optimize:clear` | Brisanje svih kešova (posle izmene `.env`) |
| `php artisan migrate --force` | Migracije (posle ručnog ažuriranja fajlova) |
| `php artisan exyu:themes-publish` | Ponovno objavljivanje fajlova tema |
| `php artisan exyu:sync-permissions` | Uloge i dozvole iz konfiguracije |
| `php artisan exyu:reset-password email` | Nova lozinka za nalog |
| `php artisan exyu:reset-2fa email` | Isključivanje 2FA (izgubljen telefon) |
| `php artisan exyu:ai-kill` | Hitno zaustavljanje svih AI agenata |
| `php artisan exyu:license-check` | Provera licence |
| `php artisan down` / `php artisan up` | Režim održavanja (posetioci vide poruku o održavanju) |

## Kada nešto ne radi

| Simptom | Šta proveriti |
|---|---|
| Player pokazuje OFF AIR | Streaming server radi? *Admin → Streaming → Testiraj sada*; HTTPS stream |
| „Cron ne radi“ u Monitoringu | cPanel Cron Jobs, putanja do PHP-a ([INSTALL-cPanel.md](INSTALL-cPanel.md#6-cron-obavezno)) |
| Emailovi ne stižu | SMTP podešavanja → Test email; SPF/DKIM za domen |
| Greška 500 | *Sistem → Logovi* ili `storage/logs/laravel-YYYY-MM-DD.log` (uz `LOG_CHANNEL=daily`; inače `laravel.log`) |
| Greška 500 posle selidbe | Različit `APP_KEY` ([BACKUP-RESTORE.md](BACKUP-RESTORE.md)) |
| AI agent ne radi | *AI orkestracija*: razlog (ključ, budžet, limit, pauza, kill switch) |
| Licenca traži aktivaciju | [LICENSING.md](LICENSING.md) |

Više: [MONITORING.md](MONITORING.md), [SECURITY.md](SECURITY.md), [SERVICES.md](SERVICES.md).

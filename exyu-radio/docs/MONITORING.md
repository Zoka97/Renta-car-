# Monitoring, performanse, keš i CDN

## Monitoring (Admin → Sistem → Monitoring)

Cron svakih 5 minuta pokreće `php artisan exyu:monitor` i čuva rezultate 30 dana. Svaka provera meri stvarno stanje; provera koja ne može da se izmeri jer integracija nije podešena prikazuje se kao **Not Connected**, nikad kao „U redu“.

| Provera | Šta meri | Greška kada |
|---|---|---|
| Streaming server | Poslednje očitavanje streama (uz uzorkovanje slušalaca) | server javlja da stream nije aktivan ili greška čitanja |
| Cron | Poslednje pokretanje planera | nije radio duže od 15 min (upozorenje posle 3 min) |
| Red poslova | Zaglavljeni i neuspeli poslovi (24 h) | posao čeka duže od 15 min |
| Prostor na disku | Slobodan prostor | manje od 5 % ili 500 MB |
| Backup | Starost poslednjeg uspešnog backup-a prema rasporedu | stariji od dvostrukog roka |
| Baza podataka | Vreme odgovora | baza ne odgovara |
| Greške aplikacije | Broj grešaka za 24 h u `storage/logs/laravel.log` (kanal `single`) i u dnevnim fajlovima `laravel-YYYY-MM-DD.log` (kanal `daily`, preporučen za produkciju) | 50 ili više |
| SSL sertifikat | Datum isteka sertifikata domena iz `APP_URL` | ističe za manje od 3 dana |
| Slanje emaila | Podešen mailer | (upozorenje ako je `log`) |
| Migracije baze | Neizvršene migracije | postoje |
| CDN | Isti fajlovi na CDN-u kao na sajtu | CDN ne vraća aktuelne fajlove |

- **Obaveštenje „Monitoring“** (kritično, u panelu i emailom) šalje se kada provera pređe u „Greška“ i kada se oporavi – ne ponavlja se dok stanje traje. Primaoci i kanali se podešavaju u *Obaveštenja → Pravila*.
- Broj provera u grešci prikazuje se kao brojač uz stavku menija.
- Ručno: dugme **Proveri sada** ili `php artisan exyu:monitor` (ispisuje tabelu, izlazni kod 1 ako postoji greška – za spoljni nadzor). Raspoređivač pokreće `exyu:monitor --scheduled`, koji uvek završava sa kodom 0: neuspela provera je obaveštenje u adminu, a ne greška cron zadatka.
- Cron se na stranici uvek meri uživo, jer sačuvani rezultati zavise od samog crona.

### Spoljni uptime monitor

Ako hosting ili ceo server padne, sistem ne može sam da pošalje obaveštenje. Za to koristite spoljni servis (UptimeRobot, Better Stack, Uptime Kuma…) koji proverava adresu:

```
https://vas-domen/up
```

`/up` vraća HTTP 200 kada aplikacija radi (ne zahteva prijavu; radi i na staging-u sa lozinkom).

## Provera spoljnih integracija (komandna linija)

Od verzije 2.5.4 jedna komanda uživo proverava sve spoljne servise:
- stream;
- AzuraCast;
- AI;
- SMTP;
- captcha;
- GA4;
- Search Console.

Ključeve, lozinke i tokene nikad ne ispisuje. Pokreće se na serveru, jer su tamo uneti pravi pristupi:

```bash
php artisan exyu:integrations                      # sve provere
php artisan exyu:integrations --only=smtp,captcha  # samo izabrane
php artisan exyu:integrations --mail-to=vi@domen   # SMTP + probna poruka
php artisan exyu:integrations --with-ai            # AI uživo (nekoliko tokena)
```

| Provera | Šta se proverava uživo |
|---|---|
| `stream` | Čitanje metapodataka sa streaming servera: da li je stream aktivan i broj slušalaca |
| `azuracast` | API poziv stanice sa unetim ključem (samo preko HTTPS-a) |
| `ai` | Bez `--with-ai` samo da li je ključ unet; sa njim kratak poziv modela |
| `smtp` | Povezivanje, TLS i prijava na SMTP server bez slanja; sa `--mail-to` šalje i probnu poruku |
| `captcha` | Turnstile ili hCaptcha: tajni ključ se šalje uz namerno neispravan token. Servis tada javlja da li je ključ ispravan |
| `ga4` | Lista GA4 svojstava dostupnih povezanom Google nalogu i izabrano svojstvo |
| `gsc` | Lista Search Console sajtova i izabrani sajt |

Statusi su `OK`, `UPOZOR.`, `GREŠKA` i `NIJE POD.` (nije podešeno). Komanda vraća izlazni kod 1 ako neka provera ima status `GREŠKA`, pa može da se koristi i u skriptama. Svako pokretanje se beleži u bezbednosni log, samo sa statusima.

## Performanse, keš i CDN (Admin → Sistem → Monitoring → Performanse)

### Keš aplikacije

- **Optimizuj** pokreće `config:cache`, `route:cache`, `view:cache` i `event:cache`. Ako neki korak ne uspe, njegov keš se briše i greška se prikazuje – sajt nastavlja da radi.
- **Obriši keš** briše sve kešove (sajt radi, samo sporije).
- Posle ručne izmene `.env` fajla ponovo kliknite *Optimizuj*. Ažuriranje sistema keš briše samo.
- Stranica prikazuje i OPcache, drajvere keša/sesija/reda i upozorenje ako je `APP_DEBUG` uključen.
- Dugmad za optimizaciju i CDN imaju samo korisnici sa dozvolom „Ažuriranje sistema“; pregled ima svako sa dozvolom `monitoring.view` (Super Admin, Administrator).

### Zašto se HTML stranice ne keširaju u celosti

Stranice sadrže forme sa CSRF tokenom (poruke, želje, komentari, prijava), Livewire komponente i podatke uživo (sada svira, program). Keširanje celih stranica bi ih pokvarilo. Umesto toga:

- CSS/JS iz `/build/assets/` imaju heš u imenu i keširaju se u pregledaču 1 godinu (`immutable`);
- slike i fontovi 30 dana, uz gzip (`public/.htaccess`);
- `build/manifest.json` se ne kešira, pa nova verzija odmah važi;
- podaci (podešavanja, meniji, statistike) keširaju se u aplikaciji i brišu pri izmeni.

Ako koristite Cloudflare: ne keširajte HTML za `/admin*`, `/api/*`, `/livewire/*`, `/install*`.

### CDN za statičke fajlove

1. Kod CDN provajdera (Bunny CDN, KeyCDN, Cloudflare…) napravite **pull zonu** čiji je izvor (origin) adresa sajta, npr. `https://exyuradio.com`.
2. Uključite prosleđivanje zaglavlja `Access-Control-Allow-Origin` (sajt ga šalje za CSS/JS/fontove preko `.htaccess`) i da CDN poštuje upitni string.
3. U *Performanse → CDN* unesite adresu zone (`https://…`) i kliknite **Proveri i uključi**.

Pre uključivanja sistem proverava da CDN:
- vraća **isti** `build/manifest.json` kao sajt (inače: zastarela verzija – uradite *purge*),
- vraća JavaScript sa CORS zaglavljem (inače bi ga pregledač blokirao),
- vraća sveže generisan kontrolni fajl `uploads/cdn-check.txt`.

CDN se koristi **samo na javnom sajtu**; admin panel i instalacija uvek rade lokalno. CDN domen se automatski dodaje u Content-Security-Policy. Monitoring proverava CDN svakih 5 minuta: ako provera ne uspe, sajt se **automatski vraća na lokalne fajlove** i stiže obaveštenje; kada CDN proradi, ponovo se koristi. Posle ažuriranja CMS-a CDN je zastareo dok ne uradite *purge* – do tada se koriste lokalni fajlovi.

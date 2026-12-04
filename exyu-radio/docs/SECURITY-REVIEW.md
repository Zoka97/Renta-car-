# Bezbednosni pregled (2.5.0)

Pregled je urađen u fazi 5 plana završetka, na verziji 2.4.1, u razvojnom okruženju. Ovo je interni pregled koda i konfiguracije, **ne** nezavisni penetracioni test. Pre puštanja u rad preporučuje se i spoljni test na produkcionom serveru.

Mere koje sistem ima opisane su u [SECURITY.md](SECURITY.md). Ovde su rezultati provere i ispravke.

## Šta je provereno

| Oblast | Kako | Rezultat |
|---|---|---|
| PHP zavisnosti | `composer audit` | Nema poznatih ranjivosti |
| JS zavisnosti | `npm audit` | 1 niska ranjivost: Quill 2.0.3 (XSS pri izvozu HTML-a iz editora). **Ublaženo**: server svaki HTML iz editora čisti HtmlSanitizer-om pre čuvanja i prikaza, pa ubačen kod ne stiže do posetilaca. Zakrpa ne postoji. Ažurirati Quill kad izađe ispravljena verzija. |
| Pristup admin rutama | Novi automatski test `SecurityRouteAccessTest`: korisnik sa ulogom bez ijedne dozvole poziva **svaku** admin rutu (GET i POST/PUT/DELETE) | Nijedna ruta ne vraća sadržaj, ne izvršava radnju i ne pada sa greškom 500. Zaštita je u middleware-u ili u samom kontroleru. |
| Neobrađen HTML (`{!! !!}`) | Pregled svih Blade šablona | Svuda je sadržaj prethodno očišćen (sanitizer, Markdown sa `html_input=escape`, JSON-LD sa `JSON_HEX_TAG`) ili ga može uneti samo posebna dozvola (HTML blok: `settings.manage`, HTML reklame: `ads.html`) |
| SQL | Pretraga `DB::raw`, `whereRaw`, `selectRaw`, `orderByRaw` | Samo konstante i `(int)` vrednosti; korisnički unos ide kroz prepared statements |
| Upload | Media library, teme, backup, ažuriranja, uvoz | Provera ekstenzije i stvarnog MIME tipa, ponovno kodiranje slika, nasumična imena, zaštita od „zip-slip“ putanja u temama i backupu. Instaliranje tema samo Super Admin. Ažuriranja samo u potpisanom formatu. |
| Ograničenja zahteva | Prijava, 2FA, reset lozinke, komentari, želje, glasanje, nalog | Rate limit na svim javnim i osetljivim formama |
| Zaglavlja | `SecurityHeaders` middleware | CSP (ograničenje domena), HSTS (uz HTTPS), X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy |
| Tajne u repozitorijumu | Pretraga git istorije i fajlova | `.env`, ključevi i lozinke se ne čuvaju u kodu. Instalacioni paket nema `.env`. |
| Šifrovani podaci | Backup na drugom serveru (vidi ispod) | Pronađen problem, ispravljen |

## Pronađeno i ispravljeno

1. **Potvrda pre vraćanja backupa se mogla preskočiti.** Forma „Vrati iz fajla“ ima polje sa imenom `confirm`. Ono je u pregledaču zaklonilo funkciju `confirm()`, pa se dijalog „Da li ste sigurni?“ nije prikazivao (server je i dalje tražio lozinku). Ispravljeno u svih 33 šablona sa potvrdom: koristi se `window.confirm(...)`, na koji imena polja ne utiču.
2. **Vraćanje backupa sa drugim `APP_KEY` rušilo je admin panel** (greška 500 „MAC is invalid“ zbog 2FA tajni šifrovanih starim ključem). Sada:
   - backup pamti otisak ključa (`key_fingerprint`, izveden HMAC-om; sam ključ se ne upisuje);
   - pre vraćanja sistem poredi otisak i, ako se razlikuje, **zaustavlja vraćanje** i objašnjava kako da se prenese `APP_KEY`;
   - uz izričitu potvrdu „Vrati i ako je backup sa drugim APP_KEY“ vraćanje se nastavlja, a 2FA svih naloga se resetuje (korisnici je ponovo podešavaju), pa se panel ne ruši. Šifrovana podešavanja (SMTP/FTP lozinke, API ključevi) treba ponovo uneti.
3. **Neuspeo upis u Media Library ostavljao je fajl na disku.** Ako upis u bazu ne uspe, otpremljeni fajl i njegove umanjene verzije se sada brišu.

Za tačke 2 i 3 postoje automatski testovi (`BackupKeyTest`).

## Poznata ograničenja (prihvaćen rizik)

- Quill niska ranjivost (vidi gore) – ublažena na serveru.
- CSP dozvoljava `'unsafe-inline'` i `'unsafe-eval'` za skripte i `'unsafe-inline'` za stilove (zahtev Alpine.js/Livewire, AdSense i Google Analytics). Zato CSP ovde ograničava **domene** sa kojih se učitava kod, a glavna zaštita od XSS-a je escaping i čišćenje HTML-a na serveru. Strožiji CSP sa nonce-om je moguće poboljšanje.
- Teme mogu da sadrže Blade šablone, pa je instaliranje tema dozvoljeno samo Super Adminu. Instalirajte samo teme iz pouzdanog izvora.
- HTML reklame i HTML blok izvršavaju kod koji unese urednik sa posebnom dozvolom. Dodeljujte te dozvole samo poverljivim osobama.
- Sistem ne može sam da otkrije DDoS ili pad celog servera. Za to služe Cloudflare (ili sličan servis) i spoljni uptime monitor ([MONITORING.md](MONITORING.md)).

## Preporuke pre puštanja u rad

1. Sve iz odeljka „Preporuke za produkciju“ u [SECURITY.md](SECURITY.md).
2. *Admin → Bezbednost*: brza provera mora biti zelena (HTTPS, `APP_DEBUG=false`, produkcija, 2FA).
3. `APP_KEY` i `.env` sačuvati van servera, zajedno sa prvim backupom.
4. Probni restore na test instalaciji ([BACKUP-RESTORE.md](BACKUP-RESTORE.md)).
5. Spoljni test (npr. OWASP ZAP ili Mozilla Observatory) na pravom domenu.
6. Ponavljati `composer audit` i `npm audit` pri svakom ažuriranju ([MAINTENANCE.md](MAINTENANCE.md)).

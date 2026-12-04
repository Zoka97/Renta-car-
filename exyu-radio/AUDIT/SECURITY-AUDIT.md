# EXYU Radio – Bezbednosni audit

Verzija 2.5.0 · 2026-12-04 · staging okruženje (`APP_ENV=production`, `APP_DEBUG=false`).

Pravila testiranja:
- bez DoS-a i masovnih zahteva;
- bez testiranja tuđih servisa;
- bez brisanja stvarnih podataka.

Tajne (ključevi, lozinke, tokeni, TOTP) nisu prikazane u izveštaju ni u logovima. Navedeni su samo lokacija i tip problema.

**Zaključak:** nisu pronađene kritične (P0) ranjivosti. Osnova je dobra:
- obavezna 2FA za admin;
- throttle;
- CSRF;
- sanitizacija HTML-a;
- re-encode slika;
- matrica dozvola bez odstupanja;
- zaštita vlasnika.

Pronađene su 2 bezbednosne slabosti srednjeg prioriteta (P2) i nekoliko P3 poboljšanja.

## OWASP Top 10 (2021)

| Kategorija | Status | Nalaz |
|---|---|---|
| A01 Broken Access Control | PASS | 6 uloga × 146 admin ruta, 0 odstupanja između `can:` middleware-a i `hasPermission` (`tests/Audit/RoleMatrixAuditTest.php`). Licenciranje je dostupno samo vlasniku. IDOR: admin rute traže dozvolu modula, a javne rute koriste slug ili kod; nema javnog pristupa tuđim podacima po ID-u. |
| A02 Cryptographic Failures | PASS / NOT TESTED | Lozinke se hešuju sa Argon2id (ili bcrypt ako Argon2id nije dostupan); 2FA tajna je šifrovana; backup je vezan za `APP_KEY`. HTTPS/HSTS nisu testirani jer nema domena. |
| A03 Injection | PASS | 8 SQLi payload-a × 17 URL-ova sa parametrima: nema 500 grešaka ni SQLSTATE poruka. Eloquent i bind parametri. XSS: stored (kontakt, poruke, želje, posvete) se čisti na ulazu i escape-uje na izlazu; reflected (pretraga) je bezbedan; editor HTML se sanitizuje (script, onerror, javascript:, iframe). |
| A04 Insecure Design | PARTIAL | Email se menja bez trenutne lozinke (BUG-05). |
| A05 Security Misconfiguration | PARTIAL | Zaglavlja su prisutna (CSP, X-Frame-Options SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy, frame-ancestors). CSP dozvoljava `unsafe-inline` i `unsafe-eval` (potrebno za Alpine/Livewire; P3). `SESSION_SECURE_COOKIE` instaler ne postavlja automatski (BUG-17). Root `.htaccess` fallback je pogrešan (BUG-02; funkcionalni problem, ali ne curi ništa). |
| A06 Vulnerable Components | PASS / P3 | `composer audit`: 0 ranjivosti. `npm audit`: 1 niska (Quill 2.0.3). Zastarele major verzije su navedene u BUG-24. |
| A07 Identification & Authentication | PASS | Throttle 5/min za prijavu; 2FA je obavezna i throttle-ovana; ista poruka greške; sesija se rotira posle prijave; cookie `HttpOnly` + `SameSite=Lax`. |
| A08 Software & Data Integrity | PASS | Restore odbija backup sa drugim ključem, osim uz izričitu potvrdu (`ignore_key`); pre restore-a se pravi sigurnosni snapshot. |
| A09 Logging & Monitoring | PARTIAL | Bezbednosni log postoji, ali se zapis `backup_restored` gubi (BUG-08), a Monitor ne vidi greške kada je log dnevni (BUG-04). |
| A10 SSRF | PARTIAL | LinkChecker blokira privatne IP adrese. Test strima (`StreamController::test`) ne blokira, ali je dostupan samo adminu (BUG-11, P3). |

## Detaljne provere

### Autentikacija i sesije
- PASS: zahtev bez CSRF tokena → 419.
- PASS: 5 pogrešnih lozinki → 429.
- PASS: poruka greške je ista za nepostojeći nalog i pogrešnu lozinku.
- PASS: admin bez završene 2FA ne može da pristupi panelu; 2FA kod ima throttle (6 pokušaja).
- PASS: ID sesije se menja posle prijave.

### Uloge i zaštita vlasnika
- PASS: drugi Super Admin ili administrator **ne može** vlasniku (Zoran Kvrgić) da:
  - izmeni podatke;
  - deaktivira nalog;
  - obriše nalog;
  - resetuje 2FA;
  - prenese vlasništvo;
  - otvori licenciranje.
- PASS: administrator ne može da kreira ili dodeli ulogu `super_admin`.
- PASS: vlasnik ne može slučajno sam sebe da degradira ili deaktivira; samo jedan korisnik može biti vlasnik (`is_owner`).
- PASS: mass assignment preko profila ne može da postavi `is_owner`, uloge niti da obriše 2FA tajnu.

### Upload fajlova
Odbijeno:
- PHP kod preimenovan u `.jpg`;
- `.php` i `.phtml`;
- SVG sa skriptom;
- `.html`;
- `.htaccess`.

Polyglot (pravi JPEG sa PHP kodom na kraju) i ime sa `../../`: fajl je prihvaćen, ali se slika **ponovo kodira**, PHP kod nestaje, ime se generiše, a putanja nema `..`. **PASS.**

### Izloženost fajlova
`/.env`, `/.git/`, `/storage/logs/`, `/vendor/`, backup fajlovi, `composer.json` i slično vraćaju 403/404. Nema listinga direktorijuma. Produkciona stranica greške 500 ne otkriva stack trace. **PASS.**

### API
- PASS: CORS `*`, prihvatljivo jer API koristi bearer token, a ne cookie.
- PASS: automation i Liquidsoap rute zahtevaju token.
- PASS: `/api/v1/me` sa `Accept: application/json` vraća 401 JSON.
- P3: bez tog zaglavlja vraća 302 na admin login (BUG-12).
- P3: now playing ima prestrog limit (BUG-06, funkcionalni problem).

### Tajne
- PASS: u repozitorijumu nema `.env` fajla ni API ključeva.
- PASS: API ključevi za AI i integracije (AI, Search Console, strim) čuvaju se šifrovano u bazi (`Crypt`).
- PASS: API token se prikazuje samo jednom, pri kreiranju.

### Ostalo
- CSRF: sve POST/PUT/DELETE forme imaju token; izuzetak je samo API sa tokenom. **PASS.**
- Clickjacking: `X-Frame-Options SAMEORIGIN` + `frame-ancestors`. **PASS.**
- Open redirect: nije pronađen.

## Nije testirano

| Stavka | Status | Razlog |
|---|---|---|
| HTTPS, HSTS, secure cookie na pravom domenu | NOT TESTED | Nema domena i sertifikata. |
| Turnstile / hCaptcha | BLOCKED | Nema ključeva. |
| Penetracioni test hosting servera (SSH, panel) | NOT TESTED | Van obima; nema pristupa. |
| Testovi opterećenja / DoS | NOT TESTED | Namerno izostavljeno po pravilima audita. |

## Preporuke (redosled)
1. BUG-05: lozinka pri promeni emaila, log i obaveštenje.
2. BUG-08: pouzdan zapis restore-a.
3. BUG-04: Monitor treba da čita dnevne logove.
4. BUG-17: secure cookie automatski za HTTPS, uz HSTS na produkciji.
5. BUG-11: SSRF zaštita u testu strima.
6. Dugoročno: CSP sa nonce-om umesto `unsafe-eval` (zavisi od Livewire/Alpine CSP build-a).

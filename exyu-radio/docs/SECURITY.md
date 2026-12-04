# Bezbednost

## Implementirane mere

| Oblast | Mera |
|---|---|
| Lozinke | Argon2id heš (automatski bcrypt ako PHP nema Argon2), min. 12 znakova, velika/mala slova, broj |
| Promena emaila naloga | Samo uz trenutnu lozinku; upis u bezbednosni dnevnik („Promena emaila naloga“) i obaveštenje na staru adresu (od 2.5.2) |
| 2FA | TOTP (RFC 6238), obavezna za administratorske uloge, 8 jednokratnih rezervnih kodova, zaštita od ponovne upotrebe istog koda |
| Brute-force | 5 pokušaja/min po nalogu+IP, 30/h po IP; auto-blokada IP posle N neuspeha (podešivo); poruke ne otkrivaju da li nalog postoji |
| RBAC | Uloge + granularne dozvole, provera na svakoj ruti i u kontrolerima/Livewire komponentama |
| CSRF | Token na svim formama (Laravel), API bez kolačića koristi Bearer tokene |
| XSS | Blade escaping; HTML iz editora čisti se Symfony HtmlSanitizer-om (dozvoljeni tagovi/atributi, bezbedni URL-ovi); HTML blok i HTML reklame samo za posebne dozvole |
| SQL Injection | Eloquent / Query Builder (prepared statements); nema spajanja korisničkog unosa u SQL |
| Upload | Provera ekstenzije **i** stvarnog MIME tipa, ponovno kodiranje slika kroz GD (uklanja EXIF i ubačen kod), nasumična imena fajlova, `public/uploads/.htaccess` zabranjuje izvršavanje skripti |
| Javne forme | Honeypot, minimalno vreme popunjavanja, CAPTCHA (ugrađena / Cloudflare Turnstile / hCaptcha), rate limiting po IP, filter neprikladnih reči, detekcija spama (linkovi, ponavljanja) |
| Glasanje | Kolačić + heš IP adrese, limit glasova po nedelji, throttling, honeypot |
| Zaglavlja | CSP, HSTS (uz HTTPS), X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy |
| Sesije | HttpOnly kolačići, SameSite=Lax, šifrovane sesije, nova sesija posle prijave, `SESSION_SECURE_COOKIE` za HTTPS |
| Tajne | SMTP/FTP lozinke, CAPTCHA secret i 2FA tajne šifrovani `APP_KEY`-om; automation i API tokeni čuvaju se samo kao heš |
| Instalacija | `/install` trajno onemogućen posle instalacije (404 + zapis u logu) |
| Cloudflare | `CF-Connecting-IP` se prihvata samo sa Cloudflare IP opsega; `TRUSTED_PROXIES` za druge proksije |
| Logovi | Audit log (ko je šta promenio, stare/nove vrednosti), bezbednosni log (prijave, 2FA, blokade, spam, backup, ažuriranja, pokušaji pristupa instalaciji) |
| Backup | Automatski, lokalno + van hostinga (FTP/FTPS/SFTP), restore uz lozinku, potvrdu i sigurnosnu kopiju; provera da backup odgovara `APP_KEY`-u servera |
| Ažuriranja | Samo potpisani format paketa (`exyu-update.json`), provera verzije, backup pre ažuriranja, zaštićeni folderi |

Rezultati bezbednosnog pregleda (2.5.0): [SECURITY-REVIEW.md](SECURITY-REVIEW.md).

## Pregled događaja

**Admin → Bezbednost**: brza provera (HTTPS, APP_DEBUG, produkcioni režim, 2FA, Argon2id, zaključana instalacija), sumnjive IP adrese u poslednjih 7 dana (3+ neuspeha) sa dugmetom za blokadu, ručna blokada/deblokada IP adresa, filtriran bezbednosni log.

**Admin → Audit log**: sve izmene sadržaja, podešavanja i korisnika sa prikazom razlika.

## Preporuke za produkciju

1. SSL obavezno. Web instaler pokrenut preko HTTPS-a sam upisuje `SESSION_SECURE_COOKIE=true` (od 2.5.3); inače ga dodajte u `.env`.
2. `APP_DEBUG=false` (čarobnjak to postavlja).
3. Document root na `public/`.
4. Redovno ažurirajte PHP na hostingu.
5. Backup van hostinga uključen; povremeno probajte restore na test instalaciji.
6. Svaki administrator koristi sopstveni nalog (nikad deljeni) sa najmanjom potrebnom ulogom.
7. `.env` i `APP_KEY` čuvajte van servera na sigurnom mestu.

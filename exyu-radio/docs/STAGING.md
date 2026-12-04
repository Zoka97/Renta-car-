# Staging – testna kopija sajta

Staging je odvojena kopija sajta (npr. `test.exyuradio.com`) na kojoj se bezbedno isprobavaju ažuriranja, teme i podešavanja pre nego što se primene na pravi sajt.

## Šta se razlikuje u staging režimu

Kada je u `.env` postavljeno `EXYU_ENVIRONMENT=staging`:

| | Staging |
|---|---|
| Traka na vrhu | Žuta traka „TESTNO OKRUŽENJE“ na sajtu i u adminu |
| Pretraživači | `robots.txt` zabranjuje sve, zaglavlje `X-Robots-Tag: noindex, nofollow` |
| Email | Ne šalje se – upisuje se u `storage/logs` (osim uz `EXYU_STAGING_MAIL=true`) |
| AI agenti | Ne rade (nema troška API-ja) |
| Backup van servera | Isključen (ne prepisuje backup pravog sajta) |
| Muzičke želje ka streamu | Ne šalju se automation softveru |
| Google Search Console | Uvoz se ne radi |
| Lozinka za ceo sajt | Opciono: `EXYU_STAGING_PASSWORD=…` (korisnik `staging`); `/up` ostaje otvoren |

## Pravljenje staging kopije na cPanel-u

1. **Subdomen**: cPanel → *Domains* → `test.vas-domen`, document root npr. `/home/KORISNIK/exyu-test/public`.
2. **Nova baza i korisnik** (cPanel → MySQL Databases) – nikad ne koristite bazu pravog sajta.
3. **Instalacija**: raspakujte isti instalacioni ZIP u `/home/KORISNIK/exyu-test` i prođite čarobnjak na `https://test.vas-domen/install` (sa novom bazom).
4. U `.env` staging kopije dodajte:
   ```
   EXYU_ENVIRONMENT=staging
   EXYU_STAGING_PASSWORD=neka-lozinka
   ```
5. **Podaci pravog sajta** (opciono): na pravom sajtu napravite backup (*Backup i restore → Napravi backup*), preuzmite ga i na staging-u ga vratite (*Vrati iz fajla*). Fajlovi `public/uploads` dolaze uz backup.
6. **Odmah posle vraćanja** pokrenite (SSH ili cPanel → Terminal; može i kao jednokratni cron):
   ```
   cd /home/KORISNIK/exyu-test && php artisan exyu:staging-prepare --force
   ```
   Komanda anonimizuje email adrese slušalaca, pretplatnika i poruka (`…@staging.invalid`), briše heševe IP adresa, sesije i tokene, briše tajne ključeve (AI API ključ, SMTP i FTP lozinke, Google token, CAPTCHA tajna) i isključuje AI, backup van servera, CDN i slanje želja streamu. Administratorski nalozi ostaju. Na pravom sajtu (`EXYU_ENVIRONMENT=production`) komanda odbija da radi.
7. **Cron** za staging je opcion; ako ga dodate, koristite putanju staging foldera.

## Isprobavanje ažuriranja

1. Na staging-u: *Sistem i ažuriranja → Ažuriranje CMS-a* → otpremite novi paket.
2. Proverite sajt, admin i *Monitoring*.
3. Ako je sve u redu, isti paket primenite na pravi sajt (posle backup-a).

Staging nikad ne prebacujte nazad na pravi sajt kopiranjem baze – izmene sadržaja unesite na pravom sajtu.

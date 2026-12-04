# EXYU Radio – Audit performansi

Verzija 2.5.0 · 2026-12-04 · staging (Apache + PHP 8.3 OPcache, MariaDB 10.11, `APP_ENV=production`, keš konfiguracije i ruta).

Opterećenje je bilo umereno: jedan klijent, 3 merenja po URL-u, bez testova stresa.

## Podaci za test
Svi podaci za test su označeni sa `AUDIT-LOAD` i nalaze se samo u staging bazi:
- 1.000 izvođača;
- 20.000 pesama;
- 2.000 članaka;
- 100.000 zapisa istorije emitovanja.

## Vreme odgovora servera (medijana, TTFB)

| Stranica | ms |
|---|---|
| Admin dashboard i liste (članci, pesme, izvođači, istorija…) | 20–125 |
| `/admin/seo-tools/duplicates` (20k pesama) | 466 |
| Javna naslovna `/sr` | 199 |
| Javne liste (arhiva, magazin, pretraga) | 20–125 |

**Status: PASS.** Svi odgovori su ispod 0,5 s sa 20 hiljada pesama i 100 hiljada zapisa istorije.

Napomena: broj SQL upita po stranici nije pouzdano izmeren (`general_log` u ovom okruženju), pa nije prikazan.

## Lighthouse (mobilni profil, v12)

| Metrika | Rezultat |
|---|---|
| Performance | 79–89 |
| Accessibility | 94–100 |
| Best Practices | 100 |
| SEO | 100 |
| LCP | 3,1–3,8 s (element: h1 sa web fontom) |

**Status: PARTIAL.** LCP je iznad Google-ove preporuke od 2,5 s (BUG-23).

## Keširanje i kompresija
- PASS: Vite asseti imaju hash u imenu i `Cache-Control: immutable`.
- PASS: gzip je uključen.
- PASS: sitemap se kešira i obnavlja posle čišćenja keša.

## Rizici pod pravim opterećenjem
- **BUG-06 – now playing:** limit od 30 zahteva/min po IP adresi; svaki plejer šalje zahtev na 15 s. Preporuka: keš odgovora na 5–10 s na serveru, da 1.000 slušalaca ne pravi 1.000 upita ka Icecast-u.
- **Indeksi (BUG-10):** sinhronizacija sa AzuraCast-om i licencama radi pretragu po kolonama bez indeksa. Sa malo podataka to se ne primećuje, ali sa velikom bibliotekom hoće.
- **Cron:** scheduler zahteva poziv svakog minuta (`schedule:run`), a AI i redovi poslova trebaju `queue:work`. Na shared hostingu proveriti limite izvršavanja.

## Nije testirano
- Opterećenje sa više istovremenih korisnika: NOT TESTED (zabranjeno na produkciji; preporuka je k6 na stagingu pre puštanja).
- Pravi CDN i HTTP/2/3 na produkcionom serveru: NOT TESTED.

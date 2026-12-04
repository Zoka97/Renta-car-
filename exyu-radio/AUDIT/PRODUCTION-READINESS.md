# EXYU Radio – Spremnost za produkciju

Verzija 2.5.0 · 2026-12-04

## Ocena: **~80 % – NIJE spremno za javno puštanje dok se ne reše 3 P1 greške.**

Posle faze 1 (P1) i faze 2 (P2) sistem je spreman za **meko puštanje** (soft launch) na VPS ili cPanel hostingu. Ukupna procena je 2–3 radna dana programiranja, plus podešavanje servera i integracija.

| Oblast | Spremno | Šta fali |
|---|---|---|
| Instalacija | ✅ | Docroot fallback (BUG-02) |
| Admin CMS | ✅ | Sitni UX (P3) |
| Uloge i vlasnik | ✅ | — |
| Bezbednost | ✅ uz uslov | BUG-05, BUG-08; HTTPS i secure cookie na pravom domenu |
| Radio i strim | ⚠️ | BUG-03 (dijakritike), BUG-06 (limit); pravi strim server i 7-dnevni test |
| Želje slušalaca | ⚠️ | BUG-07 |
| Magazin | ❌ | BUG-01 (kategorije 500) |
| Mobilni prikaz | ⚠️ | BUG-09 |
| AI | ⚠️ | Pravi API ključ i test sa budžetom |
| Integracije (SMTP, GA4, GSC, captcha) | ⏳ | Povezati i testirati |
| Monitoring | ⚠️ | BUG-04 |
| Backup | ✅ | Kopija van servera i probni restore |
| Hosting | ⏳ | Izbor VPS ili cPanel; **Vercel nije pogodan** |
| CI / GitHub | ⏳ | Actions, glavna grana |

## Uslovi za „GO“
1. P1 = 0 i P2 = 0, uz ceo skup testova koji prolazi.
2. Produkcioni server sa SSL-om, cron-om, queue worker-om i backup-om van servera.
3. Pravi strim povezan; now playing tačan sa dijakritikama; 7-dnevni test bez kritičnih incidenata.
4. SMTP radi (resetovanje lozinke, newsletter).
5. Probni restore uspešan na stagingu.

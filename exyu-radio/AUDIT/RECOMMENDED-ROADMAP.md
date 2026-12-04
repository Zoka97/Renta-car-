# EXYU Radio – Preporučeni plan popravki

Popravke se rade **tek posle odobrenja vlasnika**. Radi se jedna grupa prioriteta po jedan korak. Za svaki korak:
1. backup;
2. popravka;
3. regresioni test;
4. ceo skup testova;
5. ažurirana dokumentacija;
6. commit.

## Faza 1 – P1 (blokira produkciju) · procena: 0,5–1 dan
1. **BUG-01:** popraviti `@elseisset` u šablonu magazina i dodati test za sve kategorije i tagove.
2. **BUG-02:** ispraviti root `.htaccess` (`/build`) i proveriti sa docroot = koren aplikacije.
3. **BUG-03:** normalizovati Icecast metapodatke (HTML entiteti, dvostruko UTF-8) i dodati testove sa „Đurđevdan“, „Čaša“ i „Žena“. Opciono: skripta koja ispravlja postojeću istoriju.

Rezultat: magazin radi, instalacija na cPanel-u radi bez obzira na docroot, a now playing je tačan za ex-YU naslove.

## Faza 2 – P2 (pre puštanja) · procena: 1–1,5 dan
4. **BUG-05:** lozinka pri promeni emaila, zapis u bezbednosnom logu i obaveštenje.
5. **BUG-08:** pouzdan zapis `backup_restored`.
6. **BUG-04:** Monitor i sistemski log treba da čitaju dnevne logove.
7. **BUG-06:** keš za now playing i realan limit zahteva.
8. **BUG-07:** odobrena želja ulazi u red i povezuje se sa slušaocem (i bez AI-ja).
9. **BUG-09:** mobilno zaglavlje na 320–390 px.

## Faza 3 – P3 (posle puštanja ili paralelno) · procena: 2–3 dana
- Indeksi (BUG-10).
- Prevodi naziva polja u validaciji (BUG-13).
- Linkovi u pomoći (BUG-14).
- Admin tabele na mobilnom (BUG-15).
- Bezbedno brisanje pesme (BUG-16).
- Secure cookie u instaleru (BUG-17).
- Poruke API-ja i Liquidsoap-a (BUG-12, BUG-18).
- Pravi RSS (BUG-19).
- Sitni UX: BUG-20, BUG-21, BUG-22.
- LCP i font (BUG-23).
- SSRF zaštita (BUG-11).

## Faza 4 – infrastruktura
- GitHub:
  - poseban repozitorijum ili spajanje u `main`;
  - GitHub Actions (testovi, audit, build) – BUG-25.
- Hosting: VPS ili cPanel (ne Vercel); SSL; cron; Supervisor za `queue:work`; backup van servera.
- Povezivanje integracija: strim server (AzuraCast ili SHOUTcast), SMTP, GA4/GSC, captcha, AI ključ. Zatim testovi koji su sada BLOCKED.
- 7-dnevni test emitovanja (TEST-7-DANA).
- Plan nadogradnje zavisnosti (BUG-24), uvek na stagingu i nikad automatski.

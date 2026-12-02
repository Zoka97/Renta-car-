# Uputstvo za rad u CMS-u

Administracija: `https://vas-domen/admin`. Meni sa leve strane prikazuje samo ono za šta vaša uloga ima dozvolu.

## Kontrolna tabla

Posete (danas / 7 / 30 dana, grafikon), aktivni i najveći broj slušalaca (kada je stream povezan), status streaminga, nove poruke i želje na čekanju, broj članaka, aktivne kampanje, najposećenije stranice i članci, poslednje administratorske aktivnosti i neuspele prijave.

## Sadržaj

### Stranice (page builder)
*Sadržaj → Stranice → Nova stranica*
- Naslov i URL (slug) za svaki jezik; nadređena stranica (za URL tipa `/sr/o-nama/tim`); šablon: standardna, puna širina, landing.
- **Page builder**: dodajte blokove i prevlačite ih (drag-and-drop) – naslov, tekst, slika, galerija, citat, dugme, video/audio embed, dve kolone, razdelnik, lista članaka, radio player, forma za želje, forma za poruke, top lista, reklamna pozicija, kontakt forma, HTML (samo administratori). Svaki jezik ima svoje blokove; dugme „Kopiraj iz …“ prenosi strukturu.
- **Status**: nacrt, zakazano (datum i vreme), objavljeno, arhivirano. Zakazani sadržaj se pojavljuje sam u zadato vreme.
- **Autosave**: na svakih ~30 s čuva se skica (ne menja objavljenu verziju).
- **Revizije**: svako čuvanje pravi novu verziju; *Revizije* → pregled bilo koje verzije i **Vrati**. Trenutno stanje se pre vraćanja čuva.
- **Pregled** pre objave (i za pojedinačne revizije).
- **SEO** panel po jeziku, **status prevoda** (Nije prevedeno / U izradi / Prevedeno / Objavljeno), **prilagođena polja**.
- Obrisane stranice idu u korpu (vraćanje ili trajno brisanje).

### Članci (ExYu muzički magazin)
Naslov, uvod, tekst (editor sa formatiranjem, linkovima, slikama iz media library), naslovna fotografija, galerija, kategorije (više), tagovi (odvojeni zarezom), autor, istaknut članak, zakazivanje, revizije, autosave, SEO, status prevoda. Editor sa dozvolom „samo sopstveni članci“ vidi i menja samo svoje članke; bez dozvole objavljivanja čuva samo nacrte.

### Kategorije, tagovi, zanimljivosti
Kategorije imaju podkategorije, opis, sliku, redosled i prevode. Osnovne kategorije magazina (ExYu muzička istorija, Legendarni izvođači, Kultni albumi, Zanimljivosti o pesmama, Muzičke grupe, Koncerti i festivali, Osamdesete, Devedesete, Dvehiljadite, Muzičke godišnjice) kreirane su pri instalaciji i mogu se menjati. *Zanimljivosti* su kratke ExYu činjenice za sekciju početne strane.

### Media Library i galerije
Otpremanje prevlačenjem (JPG, PNG, WebP, GIF, PDF), automatske WebP veličine, alt tekst i opis po jeziku, pretraga, pregled gde se fajl koristi (brisanje upozorava). Galerije: izbor i redosled slika.

### Prilagođena polja
*Prilagođena polja*: dodajte polja (tekst, broj, datum, link, da/ne, izbor, slika…) za stranice ili članke – pojavljuju se u formi za uređivanje.

## Struktura sajta

- **Početna stranica**: lista sekcija – prevlačenjem menjate redosled, prekidačem uključujete/isključujete, *Uredi* menja naslove, broj stavki i elemente; *Dodaj sekciju* (player, emitovanje, želje, live feed, zanimljivosti, članci, top lista, baner, kontakt, newsletter, slobodan tekst, galerija, poziv na akciju). U sekciji **player** posebno se uključuju: LIVE indikator, omot albuma, naziv izvođača, sledeća pesma, VU metri, equalizer; u sekciji **emitovanje**: trenutna pesma, sledeća pesma, istorija.
- **Navigacija i footer**: meniji Header, Footer i Footer – pravno; stavke (stranica, kategorija, sistemska stranica ili spoljni link) za svaki jezik, ugnježđavanje i redosled prevlačenjem.
- **Globalna podešavanja**: opšte (naziv, slogan, opis), logo i boje, kontakt i društvene mreže, player, moderacija, top lista, SEO i analitika, oglašavanje, bezbednost, email, backup, CMS.
- **Prevodi interfejsa**: svi tekstovi dugmadi i natpisa na sajtu na oba jezika (bez izmene koda).
- **Moduli**: uključivanje/isključivanje magazina, arhive, top liste, želja, live feed-a, reklama, newslettera, PWA, analitike.

## Slušaoci

- **Poruke slušalaca** i **Muzičke želje**: kartice Na čekanju / Odobreno / Odbijeno / Arhiva, pretraga, filteri (označene, realizovane želje), grupne akcije, obaveštenje zvukom i u pregledaču za nove poruke (lista se osvežava sama), email obaveštenje moderatorima. Želje imaju oznaku **realizovano**. Objavljena poruka se uklanja promenom statusa ili brisanjem.
- **Evidencija moderacije**: ko je, kada i šta promenio.
- **Kontakt poruke**, **Newsletter** (pretplatnici, CSV izvoz), **Privatnost (GDPR)**.

## Muzika

Izvođači, albumi (omot, godina), pesme (trajanje mm:ss, žanr, godina, „dozvoljeno glasanje“), žanrovi, CSV uvoz pesama, istorija emitovanja, plejliste (automation), **top lista**: trenutni poredak nedeljne/mesečne liste, arhiva snimaka (automatski na kraju perioda ili ručno). Streaming: [STREAMING.md](STREAMING.md).

## Oglašavanje

1. **Oglašivači** (kontakt podaci).
2. **Reklamne pozicije**: hero, sidebar, article, footer, mobile (dimenzije, AdSense slot).
3. **Kampanje i reklame**: slika (posebna mobilna verzija), HTML (posebna dozvola) ili AdSense; link, kampanja, pozicija, jezik, uređaj, početak i kraj, prioritet, težina rotacije, maksimum prikaza/klikova, aktivno/neaktivno.
4. **Izveštaji (CTR)**: prikazi, klikovi i CTR po reklami i danu za izabrani period, filter po oglašivaču/kampanji, CSV izvoz i verzija za štampu/PDF za oglašivača.

## SEO

Na svakoj stranici, članku i kategoriji: SEO naslov, meta opis, fokus ključna reč, canonical URL, Open Graph slika, index/noindex, follow/nofollow i pregled kako će link izgledati na Google-u i društvenim mrežama. **SEO pregled** pokazuje sadržaj kome nedostaju SEO podaci. Automatski: XML sitemap (`/sitemap.xml`, sa hreflang), `robots.txt`, Schema.org (RadioStation, Organization, Article, BreadcrumbList, WebSite), breadcrumbs, hreflang. **Redirect Manager** (301/302), **404 nadzor** (broj pogodaka, jednim klikom napravite preusmerenje). GA4 i Search Console: *Globalna podešavanja → SEO*.

## Korisnici i sistem

Korisnici, Uloge i dozvole, Bezbednost, Audit log, Backup i restore, API tokeni, Sistem i ažuriranja – vidi [ADMIN-ACCOUNTS.md](ADMIN-ACCOUNTS.md), [SECURITY.md](SECURITY.md), [BACKUP-RESTORE.md](BACKUP-RESTORE.md), [UPDATE.md](UPDATE.md), [API.md](API.md).

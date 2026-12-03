# Changelog

## 1.2.0

- **Proširena retro paleta boja** (15 imenovanih boja) i **5 gotovih paleta** za temu Retro Pop & Rock: Vintage Rock, Disco 80s, Yugo Pop, Classic Vinyl, Retro Summer.
- Promena palete jednim klikom, pregled pre aktiviranja (samo za administratora, bez čuvanja) i pojedinačno podešavanje svake boje uz izbor iz palete.
- Boje se dosledno primenjuju na plejer, mini plejer, navigaciju, dugmad, kartice, pozadine, ilustracije (SVG se boje paletom), futer i mobilnu verziju.
- Provera kontrasta (WCAG) u administraciji i upozorenje pri čuvanju slabe kombinacije. Neon, halftone i šum su suptilniji.
- Ispravka: CSS promenljive teme se sada učitavaju posle osnovnog stila, pa se boje i fontovi teme zaista primenjuju.

## 1.1.0

- **Teme**: sistem tema (Izgled i teme) sa pregledom, aktivacijom, deaktivacijom, vraćanjem prethodne teme, podešavanjima (boje, fontovi, logo, pozadine, plejer kasetofon/gramofon, efekti), bezbednom instalacijom ZIP paketa i uklanjanjem sa rezervnom kopijom.
- **Nova tema Retro Pop & Rock** i nove sekcije početne: Hero sa „Slušaj uživo“, Muzika koja je obeležila generacije, Najpopularniji izvođači i pesme, Izdvojeno i Pošalji muzičku želju (sve iz stvarnih podataka).
- **AI istoričar**: registar tema bez ponavljanja, članci i zanimljivosti na SR i EN sa proverom izvora i nivoom pouzdanosti, odobravanje i izmena nacrta, članci se nikad ne objavljuju automatski.
- **AI moderator i menadžer želja**: klasifikacija poruka, prepoznavanje pesama sa tolerancijom na greške, provera prava za emitovanje, pravila i limiti, automatski odgovori slušaocu i stranica sa statusom želje.
- **Music Request Scheduler**: red želja i slanje streaming sistemu (pull API za automation softver, AzuraCast API), uz oznaku Not Connected dok veza nije podešena.
- **Kontrolna tabla AI agenata**: režimi, model, limiti i budžet, kill switch, obaveštenja, istorija razgovora sa modelom, ručna promena odluka, audit.
- Pesme: prava za emitovanje, rok prava, dostupnost za želje, alternativni nazivi i ID u streaming sistemu. Izvođači: alternativni nazivi.

## 1.0.0

Prvo izdanje EXYU RADIO sistema:

- Retro-premium sajt (srpski/engleski), kasetofon player sa mini playerom, PWA.
- Namenski CMS: page builder, revizije, autosave, zakazivanje, media library, galerije, prilagođena polja, meniji, sekcije početne, globalna podešavanja, moduli, prevodi interfejsa.
- Live feed poruka i muzičke želje sa moderacijom u realnom vremenu, obaveštenjima, CAPTCHA, rate limiting i filterom reči.
- ExYu muzički magazin, muzička arhiva, istorija emitovanja, top lista sa glasanjem i arhivom.
- Streaming integracija (Icecast/SHOUTcast metapodaci, plejlista, automation API).
- Advertising Manager sa izveštajima (CTR), AdSense podrška.
- SEO: metapodaci po jeziku, sitemap, robots, Schema.org, hreflang, redirect manager, 404 nadzor, GA4, Search Console.
- Bezbednost: Argon2id, obavezna 2FA, uloge i dozvole, audit i bezbednosni log, blokada IP, backup (lokalno i FTP/SFTP), restore, ažuriranje paketom.
- Instalacioni čarobnjak koji se zaključava posle instalacije, API v1, dokumentacija i testovi.

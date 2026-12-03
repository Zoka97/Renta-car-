# Changelog

## 1.5.0 – Radio Automation i analitika slušanosti (faza 3 plana CMS 2.0)

- **Radio Automation**: kategorije rotacije (godine, žanr, plejlista, top lista; samo pesme sa potvrđenim pravom emitovanja), satni šabloni, nedeljni raspored 7×24, generisanje rasporeda za 1–168 sati.
- **Pravila ponavljanja** za pesmu, izvođača i album, uz stvarnu istoriju emitovanja; nepopunjive pozicije i sati bez šablona se prijavljuju, pravila se ne ublažavaju.
- Pregled generisanog rasporeda po satima, CSV izvoz, zaštita od preklapanja (zamena samo uz potvrdu), opciono automatsko generisanje u 22:40 sa obaveštenjem o nepotpunom rasporedu.
- **Rezervne plejliste**, novi izvor sledeće pesme „Generisani raspored“ i API `GET /api/v1/automation/schedule` za softver za emitovanje.
- **Izveštaj ponavljanja** nad stvarno emitovanim pesmama.
- **Analitika slušanosti**: uzorak broja slušalaca svakog minuta, satni zbirovi, prosek/maksimum/sati slušanja, pokrivenost merenjem, grafikon, toplotna mapa dan × sat, najemitovanije pesme i izvođači sa publikom u trenutku emitovanja.
- **Države i gradovi** preko Icecast admin API-ja i lokalne GeoLite2 baze (bez čuvanja IP adresa); lozinka se čuva šifrovano. Bez konfiguracije: „Not Connected“.
- Nove dozvole `automation.manage` i `analytics.listeners`; moduli se mogu isključiti (Radio Automation zavisi od muzičke arhive).


## 1.4.0 – Muzička enciklopedija i retro funkcije (faza 2 plana CMS 2.0)

- **ExYu Music Encyclopedia**: izdavačke kuće, festivali sa izdanjima i nastupima (plasman, nagrade), članovi bendova sa ulogama i godinama, istorijski događaji sa obaveznim izvorom, mesta sa koordinatama.
- Strane izvođača i albuma prikazuju članove, grupe, festivale, događaje, izdavačku kuću, format i kataloški broj.
- **Vremenska linija** po decenijama i **muzička mapa** (Leaflet; podloga se učitava tek na zahtev posetioca).
- **Retro funkcije**: pesma dana (urednički ili opcioni automatski izbor), Na današnji dan (događaji, festivali, ranije pesme dana i stvarna istorija emitovanja), stranice decenija, kvizovi sa rezultatima, retro arhiva omota i plakata.
- Nove sekcije za početnu stranu, nove stavke menija sajta, sitemap, globalna pretraga u administraciji, API (`/song-of-the-day`, `/on-this-day`, `/events`), engleski prevod.
- Nove dozvole `encyclopedia.manage` i `retro.manage`; oba modula se mogu isključiti i zavise od muzičke arhive.

## 1.3.0 – Premium Admin Control Center (faza 1 plana CMS 2.0)

- **Plan arhitekture CMS 2.0** (`docs/ARCHITECTURE-2.0.md`): moduli, baza, integracije i faze 1–6.
- **Modularno jezgro**: manifesti modula, zavisnosti, uključivanje/isključivanje po modulu sa auditom; planirani moduli su označeni „Coming Soon“ i ne mogu se uključiti.
- **Novi admin**: premium tamni i svetli režim, gustina i veličina teksta, grupisani meni (Dashboard, Radio, Content, Listener, AI, Business, Design, System), kartice sekcija, mobilna donja traka.
- **Pametna kontrolna tabla** sa prilagodljivim karticama (redosled, skrivanje) – samo stvarni podaci ili „Not Connected“.
- **Globalna pretraga** (Ctrl+K), **Quick Actions**, nedavno posećene stranice, sačuvani filteri, masovne radnje nad člancima.
- **Notification Center**: događaji, prioritet, kanali, primaoci, obaveštenja o padu streama, neuspelom backup-u i sistemskim greškama.
- **Tok odobravanja članaka** (kreira → pregleda → odobrava → objavljuje) sa istorijom.
- **Matrica uloga i dozvola**, stranice Integracije, Radio Control, Music Library, Magazin (kanban), AI troškovi i pravila, red moderacije za telefon, sistemski logovi, pomoć i dokumentacija u administraciji.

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

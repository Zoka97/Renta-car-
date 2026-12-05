# Changelog

## 2.9.0 – Brza pretraga celog sajta

- Klik na **lupu** više ne vodi na posebnu stranicu: otvara se prozor za pretragu preko sajta (radio i dalje svira), a rezultati se pojavljuju **dok kucate**.
- Pretražuje se ceo sajt: izvođači, pesme, albumi, članci iz magazina, festivali, događaji, kvizovi, zanimljivosti, stranice i delovi sajta (npr. „top lista“, „želje“).
- Pretraga je napredna:
  - nisu potrebne kvačice („corba“ = Čorba, „djordje“ = Đorđe), radi i **ćirilica** („рибља чорба“);
  - reči mogu biti bilo kojim redom („lutka riblja“);
  - ako nijedan rezultat nema sve reči, prikazuju se slični rezultati;
  - pogođena slova su istaknuta, uz slike albuma i izvođača kada postoje.
- Pesma se otvara u prozoru sa detaljima, bez napuštanja strane.
- Prazan prozor prikazuje nedavne pretrage (pamte se samo u vašem pregledaču) i najslušanije izvođače ovog meseca.
- Na računaru: strelice ↑ ↓ za izbor, Enter otvara, Esc zatvara. **Ctrl+K** ili **/** otvaraju pretragu sa bilo kog mesta. Na telefonu prozor zauzima ceo ekran.
- Stranica „Pretraga“ i dalje postoji („Prikaži sve rezultate“): rezultati su po grupama, sa karticama za filtriranje, a pretražuje i tekst članaka.
- Brzina: rezultati se pamte 60 sekundi, a zahtevi se šalju tek kada zastanete sa kucanjem.

## 2.8.2 – Dugme „Podeli“ je uvek vidljivo

- Dugme za deljenje ispod „Slušaj uživo“ sada se vidi stalno. Dok pesma svira, piše **„Podeli pesmu“** i deli naziv pesme. Kada ništa ne svira, piše **„Podeli radio“** i deli link radija.
- **„Sviđa mi se“** se i dalje prikazuje samo dok pesma svira, jer je to glas za Top listu baš za tu pesmu.

## 2.8.1 – Početna na tabletu izgleda kao na računaru

- Od 768 px naviše (tablet, telefon u „prikazu za računar“ i manji ekrani računara) početna ima isti raspored kao na računaru:
  - naslov „EXYU RADIO“ je levo, kasetofon desno. Na užim ekranima kasetofon nema klizač za jačinu, jer je jačina u plejeru na dnu ekrana;
  - **„Muzika koja je obeležila generacije“**: 70-e, 80-e i 90-e su tri kartice jedna pored druge, umesto jedne ispod druge;
  - „Muzičke želje i pozdravi“ su u dve kolone (poruke levo, forma desno);
  - Magazin: jedan veliki članak i četiri mala.
- Na telefonu (ispod 768 px) raspored ostaje kao do sada.
- U footeru na tabletu dugmad za Android i iPhone više ne izlaze van ekrana.

## 2.8.0 – Nova početna strana

**Raspored**
- Naslov i kasetofon (player) su u jednom bloku na vrhu.
- „Emitovanje“ je jedna traka: **Sada svira | Sledeće**, ispod je 6 prethodnih pesama u dve kolone, sa omotima albuma. Kada pesma nema omot, prikazuje se ikonica radija.
- **„Muzičke želje i pozdravi“** su jedna sekcija: levo poslednje 3 poruke slušalaca, desno jedna forma sa karticama „Muzička želja“ i „Pozdrav ili posveta“. U formi za želju prvo se traži pesma; ostala polja se otvaraju kada se pesma izabere (ili klikom na „Upišite je ručno“).
- **„Liste“** spajaju Top listu (glasovi), Najviše emitovano i Izvođače u jednu sekciju sa karticama.
- Magazin: jedan veliki članak i četiri mala.
- Na telefonu se Decenije, Magazin i Zanimljivosti prevlače prstom levo-desno.
- Sekcije se smenjuju sa blago tamnijom pozadinom. Sekcija bez sadržaja se ne prikazuje.
- Stare sekcije (player, poziv za želju, želje, live feed, popularno, top lista) nisu obrisane, samo su isključene. Sve se i dalje menja u Admin → Početna strana.

**Novo**
1. **„Danas na ExYu Radiju“:** Pesma dana i „Na današnji dan“ jedno pored drugog (prikazuje se samo kada za taj dan postoji sadržaj).
2. **♥ „Sviđa mi se“** na pesmi koja svira je glas za Top listu, uz ista nedeljna ograničenja kao na stranici Top liste. Radi samo za pesmu koja zaista svira i koja je u muzičkoj arhivi.
3. **Obaveštenje o želji:** pregledač pamti želje koje je slušalac poslao. Kada je želja odobrena, pojavi se poruka, a kada pesma krene: „Vaša želja ide sada!“. U listi poruka emitovane želje imaju oznaku **„✓ Emitovano“**.
4. **Brze akcije na telefonu:** dugmad „♪ Želja“ i „✉ Pozdrav“ iznad plejera (pojavljuju se posle skrolovanja). Mogu se isključiti.
5. **„Podeli pesmu“:** na telefonu se otvara sistemsko deljenje, a na računaru Viber, WhatsApp, Facebook i „Kopiraj link“.
6. **Animacije:** sekcije se blago pojavljuju pri skrolovanju (mogu se isključiti; poštuje se podešavanje uređaja „manje pokreta“). Equalizer i VU metri se zaustavljaju kada nisu na ekranu.
7. **Omoti albuma** u „Emitovanju“.
8. **Broj slušalaca** pored „Slušaj uživo“, samo kada ga strim zaista prijavljuje.
9. **Google Analytics:** pregled i klikovi po sekcijama početne (samo uz pristanak na sve kolačiće).
10. **Pregled pre objave:** u Admin → Početna strana može se uključiti „Pregled pre objave“. Tada se redosled, uključivanje i podešavanja sekcija čuvaju kao nacrt, a posetioci ih vide tek posle klika na „Objavi“. Postoje dugmad „Pregled“, „Objavi“ i „Odbaci“.
11. **Brže učitavanje:** donje sekcije se iscrtavaju tek kada se do njih skroluje.
12. **SEO:** dodate su dimenzije i opis slike za deljenje (og:image) i „Slušaj“ akcija (ListenAction) u podacima za Google. Oznaka radio stanice i slika 1200×630 su postojale i ranije.

## 2.7.14 – Bez sekcije „Priče i zanimljivosti“ na početnoj

- Sa početne strane je sklonjena sekcija **„Priče i zanimljivosti“**, jer početna već ima ExYu magazin i „Da li ste znali?“ (muzičke zanimljivosti). Sekcija je samo isključena, ne obrisana; može se ponovo uključiti u Admin → Početna strana.

## 2.7.13 – Isti footer na računaru i tabletu

- Footer izgleda isto na svakom računaru i tabletu (od 768 px naviše):
  - gore su u jednom redu logo sa opisom, Radio, Informacije (dve kolone) i Kontakt;
  - ispod je tanka traka sa dugmetom „Radio“ levo i dugmićima za Android i iPhone desno;
  - zatim potpis, „© … · Podešavanja kolačića“ i „Na vrh“ desno.
- Ranije je na ekranima užim od 1024 px logo stajao iznad kolona. Telefon ostaje prilagođen telefonu.

## 2.7.12 – Newsletter u dva uredna reda

- Newsletter traka na računaru i tabletu ima dva reda. U prvom su „Budite u toku“ levo i dugme **„Prijavi se“** desno, u istoj ravni. U drugom su polje za email levo i **zaštita od spama** desno, takođe u istoj ravni. Saglasnost i „Politika privatnosti“ su ispod. Na telefonu je redosled: naslov, email, zaštita od spama, dugme.

## 2.7.11 – Niža newsletter traka i kraći footer

- **Newsletter:** dugme „Prijavi se“ je desno, naspram naslova „Budite u toku“, a zaštita od spama je ispod njega. Traka je niža (manji razmaci i naslov).
- **Footer na računaru je kraći:** gore su u jednom redu logo sa opisom, Radio, Informacije (dve kolone) i Kontakt. Ispod je jedna tanka traka: levo dugme „Radio“ (i društvene mreže), desno „Instaliraj aplikaciju“ sa dugmićima za Android i iPhone. Na tabletu je logo pored opisa, a na telefonu je raspored kao do sada.

## 2.7.10 – Lepša newsletter traka, kraći footer, dugmad za Android i iPhone

- **Newsletter traka:** naslov „Budite u toku“ je levo, polje za email u sredini, a **provera za spam i dugme „Prijavi se“ desno**, jedno ispod drugog. Saglasnost i link „Politika privatnosti“ su ispod svega, odvojeni tankom linijom. Posle prijave poruka o potvrdi stoji na mestu forme. Na telefonu je sve jedno ispod drugog.
- **Kraći footer:** na računaru su sve četiri kolone u jednom redu, a „Informacije“ su u dve kolone, pa footer nije dugačak. Na tabletu je logo sa opisom gore (dugme „Radio“ i aplikacija desno od njega), a ispod su tri kolone u jednom redu. Na telefonu su „Radio“, „Informacije“ i „Kontakt“ uredni redovi koji se otvaraju dodirom.
- **„Instaliraj aplikaciju“** sada ima dva dugmeta sa ikonicama: **Android** i **iPhone · iPad**. Na Androidu (i u Chrome-u ili Edge-u na računaru) otvara se sistemski prozor za instalaciju. Ako ga pregledač ne nudi, prikazuje se kratko uputstvo. Za iPhone se prikazuje uputstvo za Safari („Podeli“ → „Dodaj na početni ekran“). Kada je sajt već otvoren kao aplikacija, dugmad se ne prikazuju. Prekidač je i dalje u Podešavanja → Pravni podaci i footer.
- „© … Sva prava zadržana.“ i „Podešavanja kolačića“ su od tableta naviše u jednom redu, centrirani ispod potpisa. Na telefonu su jedno ispod drugog.

## 2.7.9 – Donji deo footera na sredini

- Donji red footera je centriran, jedno ispod drugog: potpis „Napravljeno sa ❤ i nostalgijom“, zatim „© … Sva prava zadržana.“, pa „Podešavanja kolačića“. Dugme „Na vrh“ je na računaru desno, a na telefonu ispod, na sredini.

## 2.7.8 – Newsletter iznad footera, sređena početna strana

- Newsletter je izbačen iz footera i stoji kao **traka celom širinom iznad footera**, na svim stranicama. Na računaru su naslov levo, a email, provera za spam i dugme „Prijavi se“ u **jednom redu** desno; na telefonu su jedno ispod drugog. Naslov i podnaslov se uzimaju iz sekcije „Newsletter“ (Admin → Početna strana). Prekidač: Podešavanja → Pravni podaci i footer → „Newsletter traka iznad footera“.
- Sa početne strane su sklonjene sekcije **Newsletter** i **Kontakt i mreže** (kontakt je već u footeru). Sekcije su samo isključene, ne obrisane – mogu se ponovo uključiti u Admin → Početna strana.

## 2.7.7 – Novi footer i pravne stranice (Srbija i EU)

- **Šest pravnih stranica**, na srpskom i engleskom: Politika privatnosti, Uslovi korišćenja, Pravila korišćenja, Obrada podataka, Kolačići i Impresum. Usklađene su sa Zakonom o zaštiti podataka o ličnosti RS i GDPR-om, uz pozivanje na Akt o digitalnim uslugama EU (DSA), Akt o veštačkoj inteligenciji EU, Zakon o elektronskoj trgovini i Zakon o autorskom i srodnim pravima. Nalaze se samo u footeru, nikada u glavnom meniju.
- Tekst se pravi **automatski**, iz novog bloka „Pravni dokument“:
  - prema izboru **Ko vodi sajt** (fizičko lice, preduzetnik ili firma);
  - prema upisanim podacima (ime, poslovno ime, adresa, PIB, MB, odgovorni urednik, hosting);
  - prema stvarno uključenim funkcijama (nalozi, Google prijava, komentari, newsletter, Google Analytics, AdSense, AI moderacija, CAPTCHA) i rokovima čuvanja iz podešavanja.
  
  Podaci koji nisu upisani se ne izmišljaju, a administrator dobija upozorenje. Na svakoj stranici su datum „Važi od“, sadržaj sa linkovima na odeljke i dugme za štampu.
- Postojeći početni tekstovi iz instalacije zamenjuju se punim dokumentima, a stari tekst ostaje u istoriji izmena. Stranice koje je vlasnik već menjao ostaju netaknute.
- **Novi footer**: četiri kolone (O radiju, Radio, Informacije, Kontakt) koje se na telefonu otvaraju klikom. Novo:
  - animirani equalizer na vrhu footera;
  - kolone se postepeno pojavljuju pri skrolovanju;
  - linkovi sa podvlačenjem koje klizi;
  - logo svetli dok radio emituje.
- **Potpis** „Napravljeno sa ❤ i nostalgijom · Zoran K.“ sa srcem koje kuca i kasetom čiji se kolutovi vrte. Menja ga samo Super Admin.
- Dodaci u footeru, **svaki se posebno uključuje i isključuje** (Podešavanja → Pravni podaci i footer):
  - oznaka **„Uživo“** sa trenutnom pesmom (klik pušta ili zaustavlja radio);
  - prijava na **newsletter**;
  - dugme **„Instaliraj aplikaciju“** (PWA), sa uputstvom za iPhone;
  - **„Podešavanja kolačića“**: promena ili povlačenje pristanka; posle povlačenja brišu se analitički kolačići;
  - **„Na vrh“**;
  - animacije.
  
  Animacije se automatski isključuju kada je u sistemu uključeno smanjenje pokreta.
- **Saglasnost sa linkovima** ka pravilima na registraciji, porukama, željama, kontaktu, newsletteru i komentarima. Datum prihvatanja pravila beleži se uz nalog i ulazi u izvoz „Moji podaci“.
- **„Prijavi sadržaj“** (DSA) kod komentara i objavljenih poruka i želja, bez naloga, sa razlogom, opisom i opcionim emailom.
  - Moderator dobija obaveštenje i odlučuje u Admin → Zajednica slušalaca → **Prijave sadržaja**: „Ukloni sadržaj“ ili „Odbaci prijavu“, uz obrazloženje.
  - Prijavilac koji je ostavio email dobija odluku emailom.
- Bezbedna migracija dodaje samo nove kolone i tabelu: `pages.system_key`, `listeners.terms_accepted_at` i `content_reports`.

## 2.7.6 – Prijava i registracija preko Google naloga

- Dugme **„Nastavi sa Google nalogom“** na stranicama prijave i registracije slušalaca (prikazuje se samo kada je Google prijava uključena i podešena).
- Standardni OAuth 2.0 tok sa PKCE zaštitom i proverom `state` parametra; traže se samo ime i email (`openid email profile`). Prihvataju se samo Google nalozi sa **potvrđenom email adresom**.
- **Novi slušalac** dobija nalog sa već potvrđenim emailom, bez lozinke; **postojeći nalog** sa istom email adresom se povezuje sa Google-om (ime i profil se ne menjaju). Zatvorena registracija i blokiran nalog važe i za Google prijavu. Sve se beleži u bezbednosni dnevnik.
- Nalog slušaoca → „Lozinka i podaci“: kartica **Google nalog** (poveži / odvoji); nalog napravljen preko Google-a može da postavi prvu lozinku bez stare, a odvajanje Google-a traži da lozinka postoji (da se slušalac ne bi zaključao).
- Admin → Podešavanja → **Zajednica**: prekidač, Google Client ID i Client secret (čuva se šifrovan, nikada ne ide u pregledač), sa uputstvom za Google Cloud Console i adresom za preusmeravanje `/auth/google/callback`.
- Bezbedna migracija: samo nove kolone `listeners.google_id` i `listeners.has_password` (postojeći nalozi ostaju sa lozinkom).

## 2.7.5 – Sve o pesmi i albumu: prozor sa detaljima, kompilacije, zanimljivosti

- **Klik na pesmu ili album** bilo gde na sajtu (muzička arhiva, stranica izvođača i albuma, „Trenutno se emituje“, istorija emitovanja, top lista, retro stranice, pretraga, nalog slušaoca) otvara **prozor sa svim detaljima**, bez napuštanja stranice – radio ne prestaje da svira. Ctrl/⌘-klik ili bez JavaScript-a vodi na stranicu.
- **Nova stranica pesme** (`/muzicka-arhiva/pesma/…`, schema.org MusicRecording): izvođač, godina, trajanje, žanr, autori (muzika, tekst, aranžman), originalni album (omot, vrsta izdanja, izdavač, format, kataloški broj), postava benda u to vreme, **sva izdanja na kojima se pesma nalazi (kompilacije, singlovi, zbirke raznih izvođača)**, festivali, zanimljivosti sa izvorom, članci iz magazina, statistika radija (emitovanja, poslednje emitovanje, top lista, pesma dana) i dugme „Zatraži pesmu“ kada radio sme da je emituje.
- **Stranica albuma**: pesme po redosledu sa izdanja (strana/disk, pozicija), ukupno trajanje, vrsta izdanja, postava benda na albumu, zanimljivosti, „Pesme sa ovog albuma nalaze se i na“ i ostala izdanja izvođača.
- **Kompilacije i druga izdanja** iz MusicBrainz-a: novi korak uvoza povezuje pesme iz arhive sa svim izdanjima na kojima se nalaze (i kompilacije raznih izvođača – „Razni izvođači“, koji se ne prikazuju kao izvođač u pretrazi). Nove pesme se ne izmišljaju – povezuju se samo pesme koje su već u arhivi.
- **Zanimljivosti** (nova tabela `encyclopedia_facts`), uvek sa linkom ka izvoru, nikada pisane AI-jem: drugi izvođači koji su snimili pesmu (MusicBrainz), nagrade, nominacije, festivali i takmičenja sa plasmanom, studio i producent (Wikidata), broj izdanja albuma (MusicBrainz) i zanimljivosti koje upiše urednik. Kada slušalac prvi put otvori pesmu ili album, zanimljivosti se preuzimaju prve u redu (i kada je uvoz inače isključen).
- **Admin → Muzička enciklopedija → Zanimljivosti o pesmama**: pregled i pretraga, dodavanje (sa izvorom), izmena, sakrivanje (zanimljivosti iz otvorenih izvora se sakrivaju, ne brišu, da se ne bi vratile pri uvozu).
- **Ažuriranje već uvezene arhive**: posle ažuriranja na 2.7.5 raspoređivač **sam, jednom** pokreće ažuriranje svega što je ranije uvezeno (redosled pesama, vrsta izdanja, kompilacije i singlovi, zanimljivosti) – sa trakom napretka i obaveštenjem na kraju. Dugme „Ažuriraj uvezenu arhivu“ na stranici uvoza radi isto ručno.
- Bezbedna migracija: samo nove tabele (`album_track`, `encyclopedia_facts`) i nove kolone (`albums.type`, `tracks.work_mbid`); postojeći podaci se ne menjaju.

## 2.7.4 – Slike izvođača i omoti albuma (bez AI slika)

- **Omoti albuma** iz Cover Art Archive-a (arhiva omota povezana sa MusicBrainz-om), po MusicBrainz ID-u albuma – tačno taj album, ništa se ne pogađa. Uzima se prednja strana omota. Prava zadržava izdavač: fajl je označen kao „Omot izdanja“, prikazuje se samo uz album sa izvorom i AI novinar ga ne koristi kao slobodnu fotografiju.
- **Fotografije izvođača** sa Wikimedia Commons-a – samo fotografija koju Wikidata navodi za tog izvođača (svojstvo P18) i samo pod slobodnom licencom (CC0, javno dobro, CC BY, CC BY-SA). NC/ND i nepoznate licence se nikada ne preuzimaju. Autor, licenca i link ka izvoru se čuvaju i ispisuju ispod fotografije.
- Slike se preuzimaju tokom uvoza (novi koraci u redu) ili dugmetom **„Preuzmi slike za uvezene izvođače i albume“** – sa trakom napretka, radom u pozadini i obaveštenjem na kraju (broj omota i fotografija).
- Podešavanje **„Preuzete slike“**: *Odmah na sajt* ili *Prvo ih odobravam ja* (pregled sa „Odobri“, „Odbij“, „Odobri sve“; odbijena slika se briše).
- Sajt: stranice izvođača i albuma prikazuju potpis „Foto: autor, licenca · izvor“ / „Omot: Cover Art Archive · izvor“; bez slike – inicijali izvođača ili znak ploče.
- Slike prolaze iste provere kao otpremanje (stvarni tip fajla, veličina, ponovno kodiranje, WebP veličine) i čuvaju se u Medijima, folder „enciklopedija“.

## 2.7.3 – Uvoz iz MusicBrainz-a: traka napretka, rad u pozadini do kraja, obaveštenje

- *Muzička enciklopedija → Uvoz (MusicBrainz)*: traka napretka sa procentom urađenog i preostalog, brojem preostalih koraka i procenom vremena do kraja; osvežava se sama na 5 sekundi.
- „Pokreni sada“ pokreće uvoz koji radi u pozadini **do kraja**, i kada se napusti stranica ili odjavi (raspoređivač ga nastavlja svakog minuta). Dugme „Zaustavi uvoz“ ga prekida; kasnije nastavlja od mesta gde je stao.
- Kada se uvoz završi, stiže obaveštenje u *Obaveštenja* sa brojem dodatih izvođača, albuma, pesama, izdavača i članstava (novi događaj „Uvoz enciklopedije (MusicBrainz) završen“ u pravilima obaveštenja).

## 2.7.2 – Pretraga muzičke arhive za slušaoce

- **Muzička arhiva na sajtu – nova pretraga**:
  - nalazi bez obzira na kvačice, velika slova i redosled reči („riblja lutka“, „corba“, „djordje“ → Đorđe);
  - pretražuje izvođače (i njihove druge nazive), pesme, albume i autore pesama (kompozitor, tekstopisac, aranžer);
  - predlozi dok se kuca (izvođači, pesme, albumi), kartica sa brojem rezultata za pesme, izvođače i albume, istaknut izvođač kad pretraga pogodi njegovo ime;
  - filteri: decenija (od 1950-ih), država, žanr, vrsta izvođača (grupa/solo), uloga (pevačice, kompozitori, gitaristi …), „emitovano na radiju“, sortiranje (relevantnost, naziv, najnovije, najstarije, najviše emitovane), izvođači po početnom slovu;
  - uz pesmu autori (muzika/tekst), dugme za omiljene i „Zatraži“ za pesme koje se mogu poručiti (otvara formu za želje sa izabranom pesmom).
- Stranice sa rezultatima pretrage i filtera nisu za indeksiranje (noindex); sama stranica arhive ostaje u pretraživačima.
- Migracija `2027_10_20_000100_archive_search_keys` (samo dodaje): ključ za pretragu za izvođače, albume i autore pesama; popunjava se odmah.

## 2.7.1 – Uvoz enciklopedije iz MusicBrainz-a

- **Uvoz iz MusicBrainz-a** (*Muzička enciklopedija → Uvoz (MusicBrainz)*): izvođači iz SFRJ i bivših republika sa članovima, albumima, izdavačkim kućama i pesmama (trajanje, kompozitor, tekstopisac, aranžer) iz otvorene baze MusicBrainz. Bez AI-ja i bez izmišljanja: uz svaki izvođač, album i izdavača ide link ka izvoru. Popunjavaju se samo prazna polja; ništa se ne duplira; radi postepeno u pozadini (1 zahtev u sekundi), podrazumevano isključeno.
- Pesme iz uvoza su katalog enciklopedije (bez audio fajla): ne ulaze u program radija ni u muzičke želje. Nov filter *Poreklo* u Biblioteci; statistika biblioteke broji samo pesme radija.
- Migracija `2027_10_15_000100_musicbrainz_import` (samo dodaje): MusicBrainz ID za izvođače, albume, pesme i izdavače, poreklo pesme i red uvoza.

## 2.7.0 – AI urednik enciklopedije i „Ex-Yu Muzičke Zanimljivosti“

- **AI urednik enciklopedije** (*Muzička enciklopedija → AI urednik i kompletnost*):
  - Kompletnost 0–100% za svakog izvođača i album i izveštaj po kategorijama (bendovi, solo izvođači, pevači, pevačice, kompozitori, tekstopisci, aranžeri, producenti, gitaristi, basisti, bubnjari, klavijaturisti, istorijske ličnosti, albumi, pesme, izdavači, festivali, događaji), državama i decenijama; slabo popunjene kategorije i najslabija polja.
  - Otkrivanje duplikata po normalizovanom imenu i alternativnim nazivima.
  - AI istraživanje odrednice sa web pretragom: svaki podatak mora imati izvor koji je pretraga vratila; „potvrđeno“ tek sa 2 nezavisna domena; pouzdanost izvora; nepouzdani domeni se nikad ne koriste.
  - Predlozi se primenjuju samo uz urednika: prazna polja se popunjavaju, postojeći podatak se menja samo uz izričitu oznaku, a polja koja je urednik potvrdio se nikad ne nude za izmenu. Izvori se čuvaju po polju.
  - Traženje odrednica koje nedostaju (po vrsti, državi, deceniji), noćni rad i ponedeljkom automatsko traženje.
- **Novi agent „Ex-Yu Muzičke Zanimljivosti“** (*AI agenti*): 1–3 priče dnevno, samo kad postoji pouzdan i nov materijal (12 vrsta priča); tekst na srpskom i engleskom sa SEO poljima i izvorima; povezivanje sa enciklopedijom; prave fotografije sa dozvolom (nejasna prava = samo link, bez preuzimanja); samo zvanični YouTube/Vimeo embed provereni preko oEmbed-a; zaštita od ponavljanja tema i od dvostrukog pokretanja; nacrt čeka odobrenje, opcioni automatski režim samo kad prođu sve provere.
- **Enciklopedija – nova polja**: uloge (pevač, pevačica, kompozitor, tekstopisac, aranžer, producent, gitarista, basista, bubnjar, klavijaturista, istorijska ličnost), godina/datum i mesto rođenja, godina/datum smrti, nagrade, zanimljivosti, najpoznatije pesme; za pesme kompozitor, tekstopisac i aranžer. Ručna izmena polja ga označava kao potvrđeno.
- **Sajt**: profil izvođača prikazuje rođenje/smrt i uloge, najpoznatije pesme, nagrade, zanimljivosti, zvanične video snimke, povezane priče i izvore; članak prikazuje „U enciklopediji“ sa povezanim profilima.
- **Migracija** `2027_10_01_000100_encyclopedia_ai_and_trivia` (samo dodaje kolone i tabele): `encyclopedia_sources`, `encyclopedia_suggestions`, `media_references`, `video_embeds`, `article_entities`.
- Dokumentacija: [AI-AGENTS.md](docs/AI-AGENTS.md) – agenti 5 i 6.

## 2.6.1 – Ispravka: greška „Scheduled command exyu:monitor failed“

- Provera sistema (`exyu:monitor`, svakih 5 minuta) je iz raspoređivača vraćala izlazni kod 1 kad god je neka provera bila u stanju „greška“ (npr. stream nije aktivan). Laravel je to beležio kao grešku cron zadatka, svakih 5 minuta. Te greške su posle 50 u danu oborile i proveru „Greške aplikacije“, pa se greška sama održavala.
- Raspoređivač sada pokreće `exyu:monitor --scheduled`: rezultati se i dalje čuvaju, a neuspela provera šalje obaveštenje u adminu (Monitoring), ali se ne beleži kao greška zadatka. Ručno pokretanje `php artisan exyu:monitor` i dalje vraća kod 1 kada neka provera ne prođe (za spoljni nadzor).

## 2.6.0 – AI fotografije, stil pisanja, samostalno objavljivanje, čišćenje, novi izgled članka

- **Prave fotografije u AI člancima**: AI novinar i AI istoričar dodaju naslovnu fotografiju i 2–4 fotografije u tekstu, samo iz izvora sa dozvolom korišćenja: Media Library (fotografije sa potvrđenim pravima), Wikimedia Commons i Openverse (Creative Commons, uključujući Flickr).
  - Koriste se samo CC0, javno dobro, CC BY i CC BY-SA; NC, ND i ostale licence odbacuje kod.
  - AI pregleda svaku kandidat-fotografiju (vision) i prihvata je samo kada se vidi da prikazuje traženo. Kad ništa ne odgovara, ne koristi se nijedna fotografija, a članak prikazuje grafiku kategorije.
  - Fotografije se obrađuju kao otpremanja (GD, WebP verzije) i čuvaju u Media Library (folder „ai-foto“) sa licencom, autorom, izvorom i alt tekstom. Na sajtu se ispod fotografije prikazuju opis, autor, licenca i link ka izvoru.
  - Izvori se biraju u *AI agenti → Pregled AI agenata*; broj fotografija i uključivanje po agentu.
- **Stil pisanja**: AI bira stil prema temi (podrazumevano), profesionalno ili opušteno. Za AI novinara, AI istoričara i AI SEO asistenta. Pravila o činjenicama važe u svakom stilu.
- **Samostalno objavljivanje**: vlasnik sistema može odmah da uključi automatsko objavljivanje AI novinara (bez uslova o 3 pregledana članka; drugi Super Admin i dalje ima taj uslov) i, novo, automatsko objavljivanje članaka AI istoričara. Kontrola kvaliteta ostaje: objavljuje se samo članak koji prođe sve provere. Članci koji ne prođu automatski se odbacuju posle podešenog broja dana (podrazumevano 7).
- **Automatsko brisanje starih AI članaka**: posle 1–180 dana (podrazumevano 180), samo članci AI agenata, uz zaštitu istaknutih i popularnih. Obrisan članak ide u otpad, adresa vraća 410, nestaje iz mape sajta i RSS-a, a njegove fotografije se brišu sa servera samo ako ih ništa drugo ne koristi. Režim „Arhiviraj“ zadržava tekst i briše samo fotografije. Oslobođen prostor se upisuje u audit. Podrazumevano isključeno; komanda `exyu:ai-retention [--dry-run]`.
- **Ispravka – preusmerenja 410**: zapis „410 – trajno uklonjeno“ u *Preusmerenjima* je ranije vraćao preusmerenje 301; sada vraća stranicu 410.
- **Novi izgled članka u Magazinu**:
  - **Ispravka**: na telefonu je tekst izlazio van ekrana. Uzrok su bile duge adrese izvora ispisane u tekstu i tekst bez prelamanja dugih reči. Izvori su sada kratki linkovi („Discogs ↗“, „sr.wikipedia.org“), a duge reči i adrese se prelamaju. Provereno na 360, 390, 768 i 1366 px: ništa ne izlazi van ekrana.
  - Naslovna fotografija preko cele širine na telefonu, sa opisom i autorom; fotografije u tekstu sa opisom; prikaz fotografije preko celog ekrana na klik.
  - Veća slova i razmak za čitanje na telefonu, istaknut uvodni pasus, traka napretka čitanja, deljenje preko menija telefona, povezani članci uvek popunjeni (najnoviji, kad kategorija nema dovoljno), grafika kategorije umesto prazne slike.
  - Lighthouse (telefon): Performance 88, Accessibility 100, Best Practices 100, SEO 100.
- **Dokumentacija**: [AI-AGENTS.md](docs/AI-AGENTS.md) – fotografije, stil pisanja, automatsko objavljivanje i brisanje; ispravljen naziv menija („Pregled AI agenata“).

## 2.5.5 – Railway / Docker

- **Railway**: Docker slika (`exyu-radio/Dockerfile`, PHP 8.3 + Apache), `railway.json` i `.dockerignore` u korenu repozitorijuma, i uputstvo [RAILWAY.md](docs/RAILWAY.md).
  - Trajni podaci (`.env`, storage, uploads, instalirane teme) čuvaju se na volumenu `/data`.
  - Pri svakom pokretanju izvršavaju se migracije i osvežavaju teme; raspoređivač radi u istom kontejneru.
  - Ugrađeni updater je u Docker slici isključen, uz objašnjenje u admin panelu, jer se nova verzija postavlja iz Git-a.
  - Probano lokalno sa MariaDB-om i HTTPS proxy-jem: instalacija, 2FA, bezbedni kolačići, Livewire, novo postavljanje i raspoređivač rade.
- **Ispravka – proxy i HTTPS**: `TRUSTED_PROXIES` iz `.env` se ranije nije primenjivao. Čitao se u `bootstrap/app.php` pre učitavanja `.env`-a, a posle keširanja konfiguracije nije bio dostupan. Zato sajt iza proxy-ja (Railway, load balancer) nije prepoznavao HTTPS: preusmeravao je na `http://`, a kolačići nisu bili označeni kao bezbedni. Vrednost se sada čita iz `config('app.trusted_proxies')`. Dodat je test.

## 2.5.4 – Faza 4: zavisnosti, CI, hosting

- **Zavisnosti (BUG-24)**: Livewire 4.4, pragmarx/google2fa 9.1, laravel/tinker 3.2, Anthropic SDK 1.17, Vite 8, laravel-vite-plugin 3, Tailwind 4 (najnovija), concurrently 10. `composer audit` nema nalaza. `npm audit` prijavljuje samo 1 nalaz niske ozbiljnosti u Quill 2.0.3 (XSS u funkciji `getSemanticHTML`). Ta funkcija se u CMS-u ne koristi, sadržaj editora se čisti na serveru (`HtmlSanitizer`), a ispravljena verzija Quill-a još ne postoji.
- **Livewire 4**: rute su sada `/livewire-<heš>/…`. Prilagođeni su prepoznavanje admin zahteva (tema) i 404 obrada. Polja izvođača i naslova u formi za želje koriste `wire:model.live.blur`. Tako ručna izmena, kao i ranije, poništava pesmu izabranu iz arhive, pa se želja ne vezuje za pogrešnu pesmu.
- **CI (BUG-25)**: GitHub Actions radni tok je premešten u koren repozitorijuma (`.github/workflows/exyu-radio.yml`). Ranije je bio u podfolderu i GitHub ga nikad nije pokretao. Proverava PHP testove, `composer audit`, `npm audit` (moderate+) i Vite build.
- **Testovi**: CI je otkrio dva testa zavisna od lokalnog `.env`-a: `APP_URL` i guard u pomoćnoj funkciji za prijavu administratora. Oba su ispravljena: `phpunit.xml` postavlja `APP_URL`, a `actingAsAdmin` koristi `web` guard. Zaglavlje sajta dodatno proverava da je prijavljeni nalog zaista slušalac.
- **Ažuriranje**: updater iz `vendor/` uklanja fajlove koje nova verzija više ne isporučuje i briše keš otkrivenih paketa. Bez toga bi prelazak sa Livewire 3 na 4 ostavio zaostale fajlove. Ručno ažuriranje (UPDATE.md) dopunjeno je istim koracima.
- **Integracije**: nova komanda `php artisan exyu:integrations` uživo proverava stream, AzuraCast, AI, SMTP (prijava bez slanja), captcha (ispravnost tajnog ključa), GA4 i Search Console. Ključeve ne ispisuje, a izlazni kod je 1 ako neka provera ima grešku.
- **Hosting**: novo uputstvo [INSTALL-VPS.md](docs/INSTALL-VPS.md) i šabloni `deploy/vps/` (Nginx, PHP-FPM pool, cron, systemd radnik reda), provereni sa Nginx-om i PHP 8.3-FPM. cPanel uputstvo je dopunjeno (Livewire putanja za Cloudflare, minimalna veličina otpremanja).

## 2.5.3 – Popravke iz audita, faza 3 (P3)

- **Brzina (BUG-23)**: JavaScript fajlovi su se slali nekomprimovani, jer Apache šalje `.js` kao `text/javascript`, a kompresija je bila podešena samo za `application/javascript`. Livewire skripta se sada šalje kao 73 KB umesto 210 KB. Komprimuju se i RSS, manifest i tekst. Naslovni font se unapred učitava. Lighthouse (mobilni): LCP 2,9–3,1 s umesto 3,7–4,0 s, Performance 82–91 umesto 72–82.
- **Baza (BUG-10)**: indeksi na `external_id` (pesme, džinglovi, red želja), `installation_id` (licence, aktivacije, događaji) i `newsletter_campaigns.last_subscriber_id`.
- **Bezbednost (BUG-11)**: test veze i čitanje metapodataka odbijaju link-local adrese (169.254.x.x, metadata servisi cloud servera), `0.0.0.0` i multicast, i ne prate preusmerenja. Stream na istom serveru ili u lokalnoj mreži i dalje radi.
- **API (BUG-12)**: greške se uvek vraćaju kao JSON, i bez zaglavlja `Accept: application/json` (ranije preusmerenje na prijavu admina).
- **Poruke validacije (BUG-13)**: umesto tehničkih naziva („festival id“, „title.sr“, „artist name“) prikazuju se nazivi polja iz forme („Festival“, „naslov (SR)“, „izvođač“) na srpskom i engleskom.
- **Pomoć (BUG-14)**: linkovi između dokumenata otvaraju se u pregledu pomoći (ranije 404); upozorenje o cron-u vodi na uputstvo za instalaciju.
- **Admin na mobilnom (BUG-15)**: tabele imaju sopstveni horizontalni skrol, a kartice i grid-ovi se više ne šire preko ekrana. Na 390 px 0 od 150 admin stranica ima preliv (osim stranice za štampu); ranije 14.
- **Brisanje pesme (BUG-16)**: pesma koja se koristi (glasovi, plejliste, omiljene, red, pesma dana) briše se tek uz izričitu potvrdu na stranici pesme, uz prikaz šta se briše. Brisanje se beleži u audit log.
- **Instaler (BUG-17)**: instalacija preko HTTPS-a sama uključuje `SESSION_SECURE_COOKIE=true`.
- **Liquidsoap (BUG-18)**: ispravan token dok je aktivan drugi provajder vraća 409 sa objašnjenjem umesto „Unauthorized“.
- **RSS (BUG-19)**: pravi RSS feed Magazina po jeziku (`/feed/sr.xml`, `/feed/en.xml`); link u zaglavlju sajta više ne vodi na sitemap.
- **Prijava (BUG-20)**: prijavljen admin koji otvori `/admin/login` ide na Kontrolni centar umesto na javni sajt.
- **Stranice grešaka (BUG-21)**: brendirane stranice za 405, 419 (istekla sesija) i 429.
- Ažuriranje: jedna migracija (samo indeksi; postojeći podaci se ne menjaju). Na Apache-u se primenjuje novi `public/.htaccess`.

## 2.5.2 – Popravke iz audita, faza 2 (P2)

- **Bezbednost (BUG-05)**: email administratorskog naloga menja se samo uz trenutnu lozinku. Promena se upisuje u bezbednosni dnevnik („Promena emaila naloga“), a na staru adresu stiže obaveštenje. Ime, biografija i fotografija i dalje se menjaju bez lozinke.
- **Bezbednost (BUG-08)**: zapis „Vraćen backup“ više se ne gubi kada nalog koji vraća backup ne postoji u vraćenoj bazi. Zapis čuva ko je i iz kog fajla vratio backup i ime sigurnosne kopije, a upisuje se i u log fajl. Bezbednosni dnevnik generalno zadržava događaj i kada korisnik više ne postoji.
- **Monitoring (BUG-04)**: provera „Greške aplikacije“ i prikaz loga u *Sistem* čitaju i dnevne log fajlove (`LOG_CHANNEL=daily`). Ranije je Monitor tada uvek prijavljivao „Nema grešaka“. *Sistem* prikazuje ime log fajla.
- **Radio (BUG-06)**: ograničenje za `/api/v1/now-playing` podignuto je sa 30 na 300 zahteva u minuti po IP adresi (podešava se u *Podešavanja › Bezbednost*). Slušaoci iza iste IP adrese (mobilni operateri, firme) više ne dobijaju grešku 429.
- **Muzičke želje (BUG-07)**: ručno odobrena želja (red za moderaciju, brzo odobravanje, grupna akcija, API) dodaje se u red za emitovanje, povezana sa željom. Slušalac vidi „U redu čekanja“, a posle emitovanja „Emitovan“, i bez AI moderatora. Ako pesma nije u arhivi ili nema prava, moderator dobija objašnjenje. Novo dugme **U red** i opciono polje „ID želje“ pri ručnom dodavanju u *Red za emitovanje*.
- **Mobilni prikaz (BUG-09)**: zaglavlje sajta staje na ekrane od 320 px i više (dugme menija više nije odsečeno). Kartice „Najpopularniji“ i „Trenutno se emituje“ na naslovnoj više ne šire stranicu kod dugih naslova. Na užim ekranima pretraga je u mobilnom meniju.
- Ažuriranje: bez migracija; postojeći podaci se ne menjaju.

## 2.5.1 – Popravke iz audita, faza 1 (P1)

- **Ispravka (BUG-01)**: stranice kategorija Magazina (sve, na srpskom i engleskom) vraćale su grešku 500. Uzrok je bila nepostojeća Blade direktiva u šablonu. Na stranicama tagova naslov je sada „#tag“ umesto „Magazin“. Dodat je test koji otvara svaku kategoriju i tag.
- **Ispravka (BUG-02)**: kada domen ne može da pokazuje na `public/` (fallback `.htaccess` u korenu aplikacije), CSS i JavaScript (`/build/…`) bili su blokirani, pa su sajt i admin radili bez dizajna i skripti. `/build` se sada prosleđuje u `public/build`; aplikacioni fajlovi (`.env`, `app/`, `storage/`, `vendor/`, `docs/`…) i dalje su zabranjeni.
- **Ispravka (BUG-03)**: naslovi sa dijakritikom iz Icecast-a prikazivali su se kao HTML entiteti ili pokvareni znakovi i nisu se povezivali sa muzičkom arhivom. Metapodaci (Icecast, SHOUTcast, JSON/AzuraCast i automation API) sada se normalizuju pre prikaza, poređenja i upisa u istoriju. Proveravano sa pravim Icecast 2.4 serverom.
- **Nova komanda** `php artisan exyu:repair-stream-titles [--dry-run]` ispravlja ranije upisane pokvarene naslove u istoriji emitovanja i povezuje ih sa arhivom. Može se pokrenuti više puta; preporuka je backup pre pokretanja.
- Ažuriranje: bez migracija. Ako koristite Icecast i imate pesme sa dijakritikom, posle ažuriranja pokrenite komandu iznad.

## 2.5.0 – Bezbednosni pregled, test backupa, kompletna dokumentacija (faza 5 plana završetka)

- **Bezbednosni pregled** ([SECURITY-REVIEW.md](docs/SECURITY-REVIEW.md)): provera zavisnosti (`composer audit` bez nalaza; `npm audit` 1 niska ranjivost u editoru Quill, ublažena čišćenjem HTML-a na serveru), pristup svim admin rutama, neobrađen HTML, SQL, upload, ograničenja zahteva, zaglavlja i tajne. Novi automatski test proverava da korisnik bez dozvola ne može da otvori nijednu admin stranicu niti izvrši radnju.
- **Ispravka**: dijalog potvrde pre vraćanja backupa iz fajla nije se prikazivao (polje forme sa imenom `confirm`). Svi dijalozi potvrde sada koriste `window.confirm`.
- **Backup na drugom serveru**: backup pamti otisak `APP_KEY`-a (ne sam ključ). Ako se ključ servera razlikuje, vraćanje se zaustavlja sa uputstvom; uz izričitu potvrdu se nastavlja, a 2FA naloga se resetuje, pa admin panel više ne pada sa greškom 500.
- **Ispravka**: ako upis slike u Media Library ne uspe, otpremljeni fajl i umanjene verzije se brišu (ranije su ostajali na disku).
- **Test vraćanja na drugoj instalaciji**: nova instalacija iz paketa, vraćen backup sa svim podacima i slikama, identični kontrolni zbirovi, prijava sa 2FA. Rezultati i uputstvo za prelazak na drugi server u [BACKUP-RESTORE.md](docs/BACKUP-RESTORE.md).
- **Nova dokumentacija**: spoljni servisi i zavisnosti ([SERVICES.md](docs/SERVICES.md)), postavljanje streaming VPS-a sa AzuraCast-om ili Icecast + Liquidsoap ([VPS-STREAMING.md](docs/VPS-STREAMING.md)), održavanje ([MAINTENANCE.md](docs/MAINTENANCE.md)), lista za sedmodnevni test emitovanja ([TEST-7-DANA.md](docs/TEST-7-DANA.md)). Dopunjeni SECURITY i LIMITATIONS.
- Ažuriranje: bez migracija; postojeći podaci se ne menjaju. Backupi napravljeni pre 2.5.0 nemaju otisak ključa i vraćaju se kao i ranije.

## 2.4.1 – ExYu AI muzički novinar (dodatni modul)

- **AI novinar** (AI agenti › AI novinar (ExYu Magazine)): novi, četvrti AI agent koji svakog dana istražuje, piše i proverava članke za ExYu Magazine. Podrazumevano piše 2 članka dnevno (07:00 i 12:00) i čuva ih kao **nacrte**. Radi tek kada su uneti AI ključ i uključen AI globalno.
- **Teme** (smenjuju se redom): ExYu pop i rok, scena 70-ih/80-ih/90-ih, legendarni izvođači, istorija albuma i pesama, novi talas i alternativa, festivali i koncerti, zanimljivosti, „Na današnji dan“ i aktuelne vesti (samo izvori iz poslednjih 30 dana; bez pouzdanih vesti članak se ne piše).
- **Istraživanje i pouzdanost**: web pretraga sa prednošću enciklopedija, arhiva, medija i diskografskih baza. Kao izvor važi samo URL koji je pretraga stvarno vratila. Svaka tvrdnja je vezana za izvor, nepotvrđeno se navodi u tekstu ili na listi za proveru, a lista izvora je na kraju članka. Teme se ne ponavljaju (registar tema + postojeći članci).
- **Dvojezično**: srpski (latinica) i engleski tekst, pisani za svoje čitaoce, ne doslovno prevedeni.
- **SEO**: SEO naslov, meta opis, URL slug (jedinstven), ključne reči (prva postaje fokusna), kategorija Magazina, predlog naslovne fotografije sa uputstvom gde se nabavlja uz prava, alt tekst i interni linkovi („Pročitajte i“) samo na postojeće objavljene članke.
- **Kontrola kvaliteta** pre objave, na članku kakav je u CMS-u (uključuje izmene urednika): duplikati i sličnost sa postojećim člancima, originalnost (poklapanje sa izvodima izvora), pouzdanost izvora (lista pouzdanih i nepouzdanih domena, najmanji broj izvora), činjenice (druga provera sa web pretragom: potvrđeno / osporeno / nejasno), jezik (dužina, latinica, jezička recenzija), SEO polja i prava korišćenja fotografije.
- **Prava fotografija**: Media Library dobija polja „Prava korišćenja“ (vrsta licence, autor, link i potvrda). AI ne preuzima fotografije; članak sa fotografijom bez potvrđenih prava ne prolazi kontrolu.
- **Administracija**: uključivanje i isključivanje, kill switch, broj članaka dnevno (1–5), termini, teme, kategorija, model, mesečni budžet i dnevni limit, pravila izvora i sličnosti, pregled članaka sa izvorima i proverama, „Odobri i objavi“ (blokirano ako provera ne prođe, osim uz izričitu potvrdu urednika), „Odbij“ (nacrt ide u otpad), ručno „Napiši članak sada“ i dnevnik AI aktivnosti.
- **Automatsko objavljivanje** je podrazumevano isključeno. Uključuje ga samo Super Admin, posle najmanje 3 ručno pregledana članka i uz izričitu potvrdu. Članak se tada objavljuje posle podešenog vremena (podrazumevano 3 h), samo ako prođe sve provere i ima dovoljnu pouzdanost, najviše onoliko dnevno koliko se piše.
- Ažuriranje: migracija dodaje AI nacrtima agenta, kategoriju, SEO paket i izveštaj kontrole, a medijima prava korišćenja. Postojeći podaci se ne menjaju.

## 2.4.0 – AI orkestracija i bezbednost, GA4 izveštaji, dopune oglašavanja (faza 4 plana završetka)

- **AI orkestracija i bezbednost** (AI agenti › AI orkestracija i bezbednost): globalni kill switch za sve agente (uz potvrdu; otpuštanje vraća samo agente koje je on zaustavio), ograničenje AI zadataka po minuti za sve agente, automatska pauza agenta posle uzastopnih grešaka (audit, bezbednosni dnevnik i obaveštenje), pregled agenata sa limitima, budžetom i razlogom zašto ne rade, i greške u poslednjih 7 dana.
- **Google Analytics 4 izveštaji** (Analitika › Google Analytics 4, opciono): korisnici, sesije, pregledi stranica, prosečno trajanje sesije, korisnici po danu, najposećenije stranice, zemlje i izvori saobraćaja preko GA4 Data API-ja, samo čitanje, keš 3 sata. Koristi isti Google OAuth klijent kao Search Console; izbor GA4 svojstva sa liste naloga. Bez veze, dozvole ili svojstva stranica jasno kaže šta nedostaje i ne prikazuje brojeve. Google nalozi povezani pre 2.4 treba da se povežu ponovo (dozvola za Analytics).
- **Oglašavanje**: termin prikazivanja po danima u nedelji i satima (i preko ponoći), najviše prikaza iste reklame jednom posetiocu dnevno, status „Van termina prikazivanja“, obaveštenja (jednom po kampanji) na 90 % i 100 % budžeta i limita prikaza/klikova i 3 dana pre kraja kampanje (novi tip obaveštenja „Oglašavanje“, provera svakog sata).
- Ažuriranje: migracija dodaje reklamama kolone za termin, dnevni limit po posetiocu i poslata obaveštenja; ostali podaci se ne menjaju.

## 2.3.0 – Biblioteka, rotacija, Provider Manager i statusi želja (faza 3 plana završetka)

- **Muzička biblioteka**:
  - interni ID svake pesme `EXYU-TRACK-000001` (stalan, pretraživ; postojeće pesme ga dobijaju pri ažuriranju);
  - audio fajl na streaming serveru (putanja) i status: Nema audio fajla / Povezan (nije provereno) / Dostupan na serveru / Nedostaje na serveru. „Dostupan“ postavlja samo sinhronizacija sa provajderom;
  - status sinhronizacije: Nije sinhronizovano / Sinhronizovano / Izmenjeno posle sinhronizacije / Greška;
  - filteri po deceniji, audio statusu i sinhronizaciji;
  - ekran **Duplikati** (isti izvođač i naziv posle normalizacije) sa spajanjem uz potvrdu: istorija, plejliste, glasovi, želje, omiljene pesme i enciklopedija prelaze na pesmu koja ostaje, prazna polja se popunjavaju, naziv duplikata postaje alternativni naziv. Ništa se ne spaja automatski.
- **Rotacija**:
  - udeo kategorije u programu u procentima (npr. Ex-Yu Pop 25 %), sa zbirom aktivnih kategorija na listi;
  - satni šablon „po procentualnom udelu“: generator ravnomerno raspoređuje kategorije prema udelima (25/25/50 → A-C-B-C);
  - **Džinglovi i ID stanice** (džingl, ID, sweeper, promo): šablon ubacuje džingl posle svakih N pesama i ID na početku sata. Koriste se samo stavke sa audio fajlom ili ID-jem u playout sistemu; kad ih nema, pozicija se prijavljuje u izveštaju, ne izmišlja se.
  - CSV i Automation API rasporeda imaju vrstu stavke, ID pesme i putanju fajla.
- **Provider Manager** (Streaming provajderi): uvek tačno jedan aktivan provajder – AzuraCast ili SHOUTcast / Icecast + playout softver. Na jednom mestu: stream, veza sa provajderom, slanje muzičkih želja, automation token, sinhronizacija i Icecast admin API (premešten iz analitike slušanosti). Failover je označen kao „Uskoro“.
- **AzuraCast**: sinhronizacija medija (povezivanje po AzuraCast ID-ju, putanji ili izvođaču i nazivu; pesme kojih nema na serveru dobijaju „Nedostaje“; fajlovi van biblioteke se samo prijavljuju), lista plejlista, podaci o stanici i AutoDJ-u (backend, server, mountovi, šta sada svira – samo kako javi AzuraCast).
- **SHOUTcast + Liquidsoap**: endpoint `GET /api/v1/automation/liquidsoap/next` (Bearer token) vraća jednu `annotate:` stavku – prvo odobrenu želju, zatim sledeću stavku generisanog rasporeda (pesma, džingl, ID), ili prazan odgovor kada nema ničega. Primer Liquidsoap skripte je u Provider Manager-u.
- **7 statusa muzičkih želja** – Primljen, Na proveri, Odobren, Odbijen, U redu čekanja, Emitovan, Greška u obradi – isti u administraciji (oznaka i filter) i na stranici statusa za slušaoca; razlog (npr. „Nije u biblioteci“) prikazuje se ispod statusa.
- **Javne stranice** „Slušaj uživo“ (`/sr/slusaj-uzivo`, `/en/listen-live`) i „Trenutno se emituje“ (`/sr/trenutno-se-emituje`, `/en/now-playing`), dostupne i kao stavke menija. Sistemska stranica „O nama“ i dalje se pravi pri instalaciji.
- Ažuriranje: migracija dodaje kolone pesmama, kategorijama, šablonima i podešavanjima streama i tabelu `jingles`; provajder se određuje iz postojećih podešavanja (AzuraCast veza → AzuraCast; SHOUTcast stream → SHOUTcast). Ostali podaci se ne menjaju.

## 2.2.0 – Administracija na srpskom i engleskom, meni u 20 celina (faza 2b plana završetka)

- **Jezik administracije**: srpski je podrazumevan, engleski se bira u meniju korisnika (i na ekranu za prijavu) i čuva po nalogu. Nezavisno od jezika sajta; sadržaj se u adminu prikazuje na glavnom jeziku sajta. Novo podešavanje „Podrazumevani jezik administracije“.
- Prevedeni svi meniji, ekrani, dugmad, poruke o uspehu i greškama, provera formulara (srpski `lang/sr/validation.php`), obaveštenja, rezultati nadzora, SEO analiza i istorija licenci (oko 3.250 prevoda u `lang/admin/en.json`). Sačuvani tekstovi se upisuju na srpskom i prevode pri prikazu. Test proverava da svaki tekst administracije ima prevod i da se parametri (`:n`, `:name`…) poklapaju.
- **Meni u 20 celina** iz zahteva (Kontrolna tabla … Upravljanje licencama); srpski nazivi stranica i kartica. Moduli sa engleskim imenima dobili su srpska (npr. „Radio automatizacija“, „Zajednica slušalaca“, „AI SEO i menadžer sajta“).
- **Jedinstveni statusi** Aktivan / Nije povezan / Isključen / Greška na stranicama Moduli i Integracije i na novoj kartici kontrolne table „Integracije i statusi“; kartica streama prikazuje i provajdera za muzičke želje. Integracije Search Console (podaci), CDN i GeoIP sada prikazuju stvarno stanje umesto „Coming Soon“.
- **Retro paleta iz zahteva**: nova gotova paleta „ExYu Retro“ teme Retro Pop & Rock (mat crna, metalik srebrna, narandžasta, krem, retro braon, tirkizna, bordo, maslinasta; prolazi sve provere kontrasta). Tema administracije koristi iste boje (srebrna, braon i maslinasta kao nove oznake).
- Ažuriranje: migracije `users.admin_locale` i srpsko ime SEO agenta; ostali podaci se ne menjaju.

## 2.1.0 – Vlasnički nalog i licenciranje (faza 2a plana završetka)

- **Vlasnik sistema**: jedan Super Admin označen kao vlasnik (prvi administrator iz instalacije; na postojećim instalacijama najstariji Super Admin; komanda `exyu:owner`). Ostali administratori, uključujući druge Super Admine, ne mogu ga menjati, deaktivirati, obrisati, degradirati niti mu resetovati 2FA. Prenos vlasništva uz lozinku.
- **Licenca ove instalacije** (*Sistem → Licenca*): aktivacija ključem, status, dnevna provera (cron), offline period 14 dana, uklanjanje radi seljenja. Bez važeće licence javni sajt i emitovanje rade, a admin je ograničen na licencu, profil, backup i pomoć. Kartica „Licenca“ na kontrolnoj tabli, obaveštenje „Licenca“.
- **Upravljanje licencama** (Licensing Manager, samo vlasnik):
  - izdavanje jedinstvenih ključeva `EXYU-GGGG-XXXX-XXXX-XXXX` sa kontrolnim znakom;
  - trajanje, početak i istek, vezivanje za domen ili instalaciju;
  - liste aktivnih, isteklih, deaktiviranih i opozvanih licenci;
  - deaktivacija i ponovna aktivacija, opoziv, odobravanje prenosa, oslobađanje instalacije;
  - istorija aktivacija i pokušaja.
- **Bezbednost licenci**:
  - Ed25519 potpisani odgovori, a javni ključ je ugrađen u paket (ne u `.env`);
  - samo HTTPS;
  - ključevi šifrovani;
  - zaštita od pogađanja (ograničenje zahteva i blokada IP adrese posle 10 grešaka);
  - zapis svih pokušaja;
  - rezervna kopija i vraćanje ključa izdavača (`exyu:license-issuer-export/import`).
- `build/release.sh` ugrađuje licencni server u pakete za kupce (`EXYU_LICENSE_SERVER`, `EXYU_LICENSE_PUBLIC_KEY`). Ažuriranje odbija paket sa drugim licencnim serverom.
- Nova dozvola `license.manage` (Super Admin). Dokumentacija: LICENSING.md, ADMIN-ACCOUNTS (vlasnik), UPDATE, INSTALL.

## 2.0.0 – Monitoring, CDN, keš i staging (faza 6, završetak plana CMS 2.0)

- **Monitoring**: 11 provera stvarnog stanja (streaming server, cron, red poslova, disk, backup, baza, greške aplikacije, SSL sertifikat, email, migracije, CDN) svakih 5 minuta (`exyu:monitor`), istorija 30 dana, istorija 24 h i problemi u 7 dana na stranici, „Proveri sada“. Nepodešena integracija je „Not Connected“, nikad „U redu“.
- **Obaveštenje „Monitoring“** (kritično, panel + email) kada provera pređe u grešku i kada se oporavi; brojač grešaka u meniju. Uputstvo za spoljni uptime monitor (`/up`).
- **Performanse i keš**: stanje keša konfiguracije/ruta/događaja/šablona, OPcache, drajveri, upozorenje za `APP_DEBUG`; „Optimizuj“ i „Obriši keš“. Statički fajlovi iz `build/assets` keširaju se godinu dana (`immutable`), manifest se ne kešira.
- **CDN** (pull): uključuje se tek posle provere (isti manifest, CORS zaglavlje, svež kontrolni fajl), samo na javnom sajtu, automatski dodat u CSP; ako provera ne uspe, sajt se sam vraća na lokalne fajlove i stiže obaveštenje.
- **Staging režim** (`EXYU_ENVIRONMENT=staging`): traka „Testno okruženje“, `noindex` i zabrana u robots.txt, email u log, bez AI agenata, backup-a van servera, slanja želja streamu i uvoza Search Console-a; opciona lozinka za ceo sajt. Komanda `exyu:staging-prepare` anonimizuje podatke slušalaca i briše tajne ključeve posle vraćanja backup-a (odbija da radi na pravom sajtu).
- Dokumentacija 2.0: instalacija (zahtevi, cron, SMTP, moduli, kontrolna lista), ažuriranje 1.x → 2.0, MONITORING.md, STAGING.md, ažurirana ograničenja.
- Nova dozvola `monitoring.view` (Super Admin, Administrator). Svi moduli plana su implementirani – više nema „Coming Soon“ modula.
- **Ispravka backup-a**: na MySQL/MariaDB backup je uzimao spisak tabela iz svih baza kojima korisnik ima pristup (Laravel 12) i padao ako je korisnik imao još neku bazu – a s njim i ažuriranje. Sada se uzimaju samo tabele baze sajta (vidi UPDATE.md za ažuriranje sa 1.x).
- „Obriši keš“ više ne briše oznaku poslednjeg pokretanja crona; poruka posle „Optimizuj“ se ispravno prikazuje.
- Ispravke: provera grešaka broji samo zapise trenutnog okruženja; tema ne pokušava proveru dozvola za nalog slušaoca.

## 1.7.0 – Advanced SEO i AI SEO & Website Manager (faza 5 plana CMS 2.0)

- **SEO analiza**: ocena 0–100 po sadržaju i jeziku sa merljivim primedbama (naslov, opis, ključna reč, dužina, podnaslovi, ALT, interni linkovi, slika, noindex, duplikati, neispravni linkovi); noćna analiza, filteri po oceni, tipu, jeziku i primedbi.
- **Predlozi internih linkova** ka izvođačima, albumima i člancima koje tekst pominje.
- **Provera linkova**: prikupljanje iz sadržaja, provera preko HTTP-a sa praćenjem preusmerenja, „neispravan“ tek posle dve greške, bez provere privatnih adresa, ignorisanje, obaveštenje o novim neispravnim linkovima.
- **Duplikati**: slični članci (naslov i preklapanje teksta) i ponovljeni SEO naslovi/opisi.
- **ALT tekstovi**: pregled slika bez ALT-a, ručni unos.
- **Google Search Console** (OAuth, samo čitanje): povezivanje, izbor svojstva, noćni uvoz, upiti, strane, prilike; šifrovan token, odvezivanje i brisanje podataka.
- **Nedeljni SEO izveštaj** sa obaveštenjem, ručno pravljenje i štampa.
- **AI SEO & Website Manager** (treći AI agent): SEO naslov i opis, ALT tekst iz slike, teme iz praznina u sadržaju (u registar tema), procena duplikata, rezime izveštaja – sve na odobrenje; kill switch, limiti i budžet kao kod ostalih agenata. Jedini automatski upis (opciono, samo u automatskom režimu): prazan SEO naslov/opis.
- SEO pregled prikazuje ocenu, neispravne linkove, status Search Console-a i AI predloge; ispravljeno isticanje kartica na stranama detalja.

## 1.6.0 – Zajednica slušalaca i dopune oglašavanja (faza 4 plana CMS 2.0)

- **Nalozi slušalaca** (poseban guard, odvojen od administracije): registracija sa CAPTCHA zaštitom i potvrdom email-a, prijava sa ograničenjem pokušaja, zaboravljena lozinka (bez otkrivanja da li nalog postoji), profil, javni profil po izboru, izvoz podataka i brisanje naloga.
- **Omiljene pesme** (dugme na stranama izvođača i albuma), **posvete** (javna strana), poruke i muzičke želje se vezuju za nalog i popunjavaju ime i grad.
- **Komentari na člancima**: samo potvrđeni nalozi, pre-moderacija, pouzdani slušaoci, provera zabranjenih reči i linkova, ograničenje po satu, odgovori u jednom nivou, moderacija sa grupnim akcijama i obaveštenjem o novom komentaru.
- **Top 20/50** na top listi; opcija glasanja samo za prijavljene (jedan glas po nalogu).
- **Newsletter kampanje**: test email, slanje odmah ili zakazano, serije iz cron-a sa nastavkom posle prekida, zaustavljanje, kopiranje, List-Unsubscribe zaglavlja; samo potvrđeni pretplatnici, bez slanja dok mail nije podešen.
- **Oglašavanje**: model cene (CPM/CPC/fiksno), budžet sa automatskim gašenjem, iznos u izveštajima i CSV-u, **sponzorstva rubrika** sa brojanjem prikaza i klikova.
- Admin: Zajednica (pregled), Nalozi slušalaca, Komentari (sa brojačem na čekanju), Kampanje, Sponzorstva; globalna pretraga naloga; sitemap strane Posvete; engleski prevod.
- Privatnost: brisanje heša IP adrese komentara po isteku roka i nepotvrđenih naloga posle 30 dana.
- Nove dozvole `community.manage`, `comments.moderate` (i moderator), `newsletter.send`.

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

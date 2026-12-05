# Uputstvo za rad u CMS-u

Administracija: `https://vas-domen/admin`. Meni sa leve strane prikazuje samo ono za šta vaša uloga ima dozvolu.

## Admin Control Center (1.3)

**Izgled.** Tamni režim je podrazumevan; svetli režim, gustina prikaza (udobno/kompaktno) i veličina teksta menjaju se u meniju korisnika (gore desno) i čuvaju se za vaš nalog. Na telefonu je dole traka: Pregled, Moderacija, Članci, Radio, Meni.

**Jezik administracije (2.2).** Administracija je podrazumevano na srpskom; engleski se bira u meniju korisnika (gore desno, „Jezik administracije“) i čuva se za vaš nalog. Izbor važi samo za administraciju – jezik javnog sajta se ne menja, a sadržaj (naslovi stranica, članaka, kategorija) prikazuje se na glavnom jeziku sajta. Podrazumevani jezik za nove korisnike menja se u *Opšta podešavanja › Opšte › Podrazumevani jezik administracije*. Prevedeni su meniji, ekrani, dugmad, poruke o uspehu i greškama i provera formulara. Tekstovi koje sistem čuva (dnevnik aktivnosti, obaveštenja, rezultati nadzora i SEO analize, istorija licenci) upisuju se na srpskom i prevode se pri prikazu.

**Meni** ima 20 celina: Kontrolna tabla, Radio kontrolni centar, Streaming provajderi, Muzička biblioteka, Plejliste i automatizacija, Muzičke želje, Izvođači i albumi, ExYu Magazine, AI agenti, Zajednica slušalaca, Analitika, Oglašavanje, SEO menadžer, Teme i uređivanje stranica, Korisnici i dozvole, Integracije i API, Bezbednost i rezervne kopije, Sistemski dnevnici i nadzor, Opšta podešavanja i Upravljanje licencama. Celine se skupljaju klikom na naslov. Stavke sa oznakom **Uskoro** su planirane – njihova stranica objašnjava šta dolazi i vodi na funkcije koje već postoje. Meni prikazuje samo ono za šta vaša uloga ima dozvolu i samo uključene module.

**Jedinstveni statusi (2.2).** Moduli, integracije i kartica „Integracije i statusi“ na kontrolnoj tabli koriste iste četiri oznake: **Aktivan** (podešeno i provereno), **Nije povezan** (nije podešeno ili još nije potvrđeno), **Isključen** (namerno isključeno) i **Greška** (podešeno, ali poslednja provera nije uspela). Nedovršeni moduli nose oznaku **Uskoro**.

**Kontrolna tabla (Overview).** Kartice: status streama (sa provajderom za muzičke želje), integracije i statusi, aktivni slušaoci, trenutno emitovanje, muzička biblioteka, želje i poruke na čekanju, članci koji čekaju, AI agenti, sistemska upozorenja, posete, statistika slušanja, oglašavanje, brze akcije, najnovije aktivnosti i najposećeniji sadržaj. Klik na **Prilagodi kontrolnu tablu** omogućava promenu redosleda (prevlačenjem) i skrivanje kartica. Svi brojevi su stvarni; kada stream ili druga integracija nije povezana, kartica piše **Nije povezan** (na engleskom: Not Connected) – sistem nikada ne prikazuje procene ni simulirane vrednosti.

**Globalna pretraga** (dugme Pretraga ili `Ctrl+K`): stranice administracije, brze akcije, pesme, izvođači, albumi, članci, stranice, korisnici, poruke, želje, reklame, oglašivači i podešavanja. Bez upita prikazuje nedavno posećene stranice. Rezultati poštuju dozvole i uključene module.

**Quick Actions** (ikonica munje): najčešće radnje; one koje nešto pokreću (test streama, backup baze, brisanje keša) traže potvrdu.

**Filteri i masovne radnje.** Na listama (članci, audit, korisnici i dr.) trenutni filter može se sačuvati pod imenom („Sačuvani filteri“). Članci podržavaju masovno objavljivanje, vraćanje u nacrt, izdvajanje i premeštanje u otpad (svaka radnja se proverava po članku i traži potvrdu).

**Notification Center** (zvonce): obaveštenja o novim željama i porukama, sadržaju koji je AI označio, člancima za odobravanje, problemima sa streamom, sistemskim greškama, neuspelim backup-ima i završenim AI zadacima. U **Notifications › Pravila** za svaki događaj birate da li je uključen, prioritet, kanal (u aplikaciji / e-mail, ako je e-mail podešen) i primaoce (uloge ili pojedinačni korisnici; bez izbora – svi koji imaju odgovarajuću dozvolu).

**Tok odobravanja članaka** (System › Users & Roles › Tok rada): kada je uključen, članak prolazi korake kreira → pregleda → odobrava → objavljuje. Matrica određuje koja uloga sme koji korak. Članak se ne može objaviti dok nije odobren; svaki prelaz se beleži u istoriji članka i u audit logu.

**Uloge i dozvole** (System › Permissions): matrica uloga × dozvola, prilagođene uloge; uloga Super Admin se ne može menjati. Sve izmene idu u audit log.

**Moduli** (System › Moduli): svaki modul se uključuje/isključuje posebno, uz proveru zavisnosti. Isključen modul nestaje iz menija, kontrolne table, pretrage i javnog sajta; podaci ostaju u bazi.

**Sistemski logovi** (System › System Logs): poslednje greške aplikacije i neuspeli pozadinski zadaci; **Recent Activity** prikazuje vaše (ili, uz dozvolu, sve) aktivnosti; **Help & Documentation** prikazuje ova uputstva u administraciji.

## Muzička enciklopedija i retro funkcije (1.4)

Meni **Content Management › Music Encyclopedia**. Kartica **Pregled** prikazuje broj unosa i šta nedostaje (npr. izvođači bez mesta, albumi bez izdavačke kuće).

- **Izdavačke kuće**: naziv, sedište, godine rada, logo, istorija. Album se povezuje sa kućom u formi albuma (polja izdavačka kuća, kataloški broj, format).
- **Festivali → Izdanja → Nastupi**: festival ima izdanja po godinama (datum početka se koristi za „Na današnji dan“), a izdanje ima nastupe (izvođač, pesma iz arhive ili naziv pesme, plasman, nagrada).
- **Članovi bendova**: i bend i član se vode kao izvođači (vrsta „Grupa“ ili „Solo izvođač / muzičar“); svako članstvo ima ulogu i godine. Strana izvođača automatski prikazuje članove, odnosno grupe u kojima je svirao.
- **Događaji**: godina je obavezna, mesec i dan po potrebi. **Izvor je obavezan.** Samo događaji sa tačnim danom i mesecom ulaze u „Na današnji dan“.
- **Mesta**: grad, država i koordinate. Mesto se dodeljuje izvođaču (mesto nastanka) i festivalu i pojavljuje se na **Muzičkoj mapi**. Podloga mape se učitava sa servera podešenog u Podešavanja › Enciklopedija i retro tek kada posetilac klikne „Prikaži mapu“.
- **Pesma dana**: urednik bira pesmu iz biblioteke za određeni datum (može unapred). Ako ništa nije izabrano, sekcija se ne prikazuje. Opcioni automatski izbor (Podešavanja › Enciklopedija i retro) bira pesmu sa potvrđenim pravom emitovanja i označava je kao automatsku.
- **Kvizovi**: kviz se vidi na sajtu kada je objavljen i ima bar jedno pitanje. Odgovori se pišu jedan po redu, isti redosled za sve jezike; „tačan odgovor“ je redni broj reda.
- **Retro arhiva**: omoti, plakati, fotografije i ulaznice sa poreklom i podacima o autorskim pravima. Objavljujte samo materijal za koji imate dozvolu.

Javne stranice: Enciklopedija, Vremenska linija, Muzička mapa, Pesma dana, Na današnji dan, Decenije (60-e…2000-e), Kvizovi, Retro arhiva. Mogu se dodati u meni sajta (tip „Sistemska stranica“). Sekcije za početnu: „Pesma dana“, „Na današnji dan“, „Decenije“. Prazne sekcije se ne prikazuju.

## Radio Automation i analitika slušanosti (1.5)

Meni **Radio Management › Radio Automation**. Redosled podešavanja je prikazan na kartici **Pregled**:

1. **Kategorije rotacije** – pravilo nad muzičkom arhivom: godine izdanja (npr. 1980–1989), žanr, samo pesme iz određene plejliste ili samo pesme sa top liste. U kategoriju ulaze samo pesme sa **potvrđenim pravom emitovanja** kojima pravo nije isteklo. Lista pokazuje koliko pesama ispunjava pravilo; prazna kategorija je označena crveno.
2. **Satni šabloni** – redosled kategorija u satu (npr. „Hit 80-ih, Rok 90-ih, Hit 80-ih, Balade“). Generator ide redom i ponavlja niz dok se sat ne popuni prema trajanju pesama.
3. **Nedeljni raspored** – tabela 7 dana × 24 sata; za svaki sat izaberite šablon. Dugmad „Popuni“ popunjavaju dan, sat ili celu nedelju izabranim šablonom.
4. **Generisanje** – na Pregledu izaberite datum, početni sat i broj sati. Ako za taj period već postoji generisani raspored, generisanje se odbija dok ne označite „Zameni postojeći“ (uz potvrdu).

**Pravila ponavljanja** (Podešavanja › Radio automation i analitika): najmanji razmak za istu pesmu, izvođača i album, u minutima. Uzimaju se u obzir stvarna istorija emitovanja i ranije generisani rasporedi. Ako nijedna pesma u kategoriji ne ispunjava pravila, **pozicija ostaje prazna i prijavljuje se u izveštaju** – generator nikad ne ubacuje muziku van pravila. Pesme bez upisanog trajanja računaju se sa podrazumevanim trajanjem i označene su kao procena.

**Generisani rasporedi**: pregled po satima, izveštaj (sati bez šablona, prazne pozicije), preuzimanje CSV-a za uvoz u softver za emitovanje, brisanje uz potvrdu. **Izveštaj ponavljanja** proverava pravila na onome što je zaista emitovano (1, 7 ili 30 dana).

**Rezervna plejlista**: u Plejlistama označite „Rezervna plejlista“. Koristi se kad za trenutni period nema generisanog rasporeda. Da bi sajt prikazivao sledeću pesmu iz rasporeda, u Streaming podešavanjima izaberite izvor „Generisani raspored (Radio Automation)“. Softver za emitovanje raspored čita preko `GET /api/v1/automation/schedule` (vidi API.md).

Automatsko generisanje za sledeći dan u 22:40 uključuje se u Podešavanjima; o nepotpunom rasporedu stiže obaveštenje.

### Analitika slušanosti

Meni **Broadcast History › Analitika slušanosti**. Broj slušalaca se svakog minuta čita sa streaming servera (potreban je cron). Prikazuju se prosek, maksimum, sati slušanja, **pokrivenost merenjem** (koliki deo perioda ima uzorke), grafikon, toplotna mapa po danu i satu, najemitovanije pesme i izvođači sa prosečnim brojem slušalaca u trenutku emitovanja i pesme sa najvećom publikom. Kada server nije bio dostupan, nema uzoraka – ništa se ne procenjuje.

**Države i gradovi** zahtevaju Icecast admin pristup (adresa, korisnik, lozinka, mount – unose se na dnu stranice; lozinka se čuva šifrovano) i besplatnu bazu **GeoLite2-City** sa maxmind.com, kopiranu u `storage/app/geoip/GeoLite2-City.mmdb` (ili putanju iz Podešavanja). Bez toga sekcija stoji „Not Connected“. IP adrese slušalaca se nikada ne upisuju u bazu.

## Biblioteka, rotacija, provajder i želje (2.3)

- **Pesme**: svaka ima interni ID `EXYU-TRACK-000001` (pretraga po ID-ju radi), polje „Audio fajl na streaming serveru“ i kolone Audio i Sinhronizacija. Filteri: decenija, audio, sinhronizacija.
- **Duplikati** (*Muzička biblioteka → Duplikati*): grupe pesama sa istim izvođačem i nazivom. „Spoji u …“ uz potvrdu prebacuje sve zapise na pesmu koja ostaje i briše duplikat.
- **Kategorije rotacije**: polje „Udeo u programu (%)“; lista prikazuje zbir aktivnih kategorija (treba da bude 100 %).
- **Satni šabloni**: način „Ručni redosled“ ili „Po procentualnom udelu“; „Džingl posle svakih N pesama“ i „ID stanice na početku sata“.
- **Džinglovi i ID** (*Automatizacija 24/7 → Džinglovi i ID*): naziv, vrsta, trajanje i putanja fajla ili ID u playout sistemu.
- **Provider Manager**: izaberite jednog provajdera, unesite vezu i (za AzuraCast) pokrenite sinhronizaciju. Detalji u STREAMING.md.
- **Brisanje pesme** (od 2.5.3): ako se pesma koristi u glasanju, plejlistama, omiljenim, redu za emitovanje ili pesmi dana, brisanje sa liste se odbija sa objašnjenjem. Trajno brisanje se potvrđuje u delu „Brisanje pesme“ na stranici pesme, uz prikaz šta se sve briše. Istorija emitovanja i želje ostaju. Ako pesma samo ne treba da se pušta, isključite „Dostupna za muzičke želje slušalaca“.
- **Muzičke želje** imaju 7 statusa: Primljen, Na proveri, Odobren, Odbijen, U redu čekanja, Emitovan, Greška u obradi. Filter „Status želje“ na listi; slušalac vidi isti status na svojoj stranici statusa.
- **Javne stranice** „Slušaj uživo“ i „Trenutno se emituje“ dodajete u meni (*Struktura sajta → Meniji*, vrsta „Sistemska stranica“).

## AI novinar za ExYu Magazine (2.4.1)

1. Unesite AI API ključ i uključite AI (AI agenti › Pregled AI agenata › Podešavanja).
2. U **AI agenti › AI novinar** proverite raspored (podrazumevano 2 članka dnevno), teme, budžet i liste izvora.
3. Članci stižu kao nacrti. Otvorite **Pregled** i proverite kontrolu kvaliteta, izvore i tvrdnje. Tekst menjate u CMS-u („Izmeni u CMS-u“), pa kliknite **Proveri ponovo**.
4. Naslovnu fotografiju dodajte iz Media Library i u panelu fotografije popunite **Prava korišćenja**.
5. **Odobri i objavi** ili **Odbij**.
6. Automatsko objavljivanje može kasnije da uključi Super Admin (posle najmanje 3 pregledana članka).

## Zajednica slušalaca (1.6)

Modul **Listener Community** (Moduli) dodaje naloge slušalaca na sajtu: registracija, prijava, zaboravljena lozinka, profil, omiljene pesme, komentari i strana **Posvete**. **Potreban je ispravan SMTP** (Globalna podešavanja › Email): bez potvrde email adrese nalog ne može da čuva omiljene pesme, komentariše niti glasa kao nalog. Nepotvrđeni nalozi se brišu posle 30 dana.

- **Nalozi slušalaca** (Listener Management › Zajednica): pretraga, blokiranje uz razlog, ručna potvrda email-a, ponovno slanje potvrde, brisanje uz potvrdu. Lozinke administrator ne vidi.
- **Komentari**: ispod članaka (isključivo za potvrđene naloge; po članku se mogu zatvoriti opcijom „Komentari otvoreni“). Podrazumevano idu na odobravanje; slušalac sa dovoljno odobrenih komentara postaje „pouzdan“ i objavljuje odmah, osim ako komentar sadrži zabranjene reči ili linkove. Moderacija: Na čekanju / Označeni / Odobreni / Odbijeni, grupno odobravanje, odbijanje i brisanje.
- **Profil slušaoca**: slušalac bira da li je javan (ime, grad, opis, omiljene pesme). U nalogu može da preuzme svoje podatke (JSON) i obriše nalog.
- **Top lista**: prikaz Top 20 ili Top 50. Opcijom „Glasanje samo za prijavljene“ (Podešavanja › Zajednica) anonimno glasanje se isključuje.
- Podešavanja › **Zajednica**: otvorena registracija, komentari, pre-moderacija, prag za pouzdane slušaoce, najveća dužina i broj komentara po satu.
- **Prijava i registracija preko Google naloga (2.7.6)**: u Google Cloud Console (APIs & Services → Credentials) napravite *OAuth client ID* tipa **Web application**; u „Authorized redirect URIs“ upišite adresu sajta + `/auth/google/callback` (npr. `https://vas-sajt.rs/auth/google/callback`). Client ID i Client secret upišite u Podešavanja › **Zajednica** i uključite „Prijava i registracija preko Google naloga“. Na stranicama prijave i registracije pojavljuje se dugme „Nastavi sa Google nalogom“. Prihvataju se samo Google nalozi sa potvrđenom email adresom; ako nalog sa tom adresom već postoji, Google se povezuje sa njim (profil se ne menja). Novi nalog dobija već potvrđen email i nema lozinku – slušalac je može postaviti kasnije u „Lozinka i podaci“, gde može i da poveže ili odvoji Google nalog. Zatvorena registracija i blokirani nalozi važe i za Google prijavu. Client secret se čuva šifrovan i nikada ne ide u pregledač.

### Pravne stranice i footer (2.7.7)

Podešavanja › **Pravni podaci i footer**:
- **Ko vodi sajt**: fizičko lice, preduzetnik ili firma. Prema ovom izboru automatski se menjaju Politika privatnosti, Uslovi korišćenja, Pravila korišćenja, Obrada podataka, Kolačići i Impresum.
- **Podaci**: upišite ime ili poslovno ime, adresu, PIB i MB (za preduzetnika i firmu), email za privatnost, odgovornog urednika i hosting. Dok nešto nedostaje, kontrolna tabla prikazuje upozorenje, a na sajtu se taj red ne prikazuje.

Pravne stranice su obične stranice sa blokom **„Pravni dokument“**. Iznad i ispod tog bloka možete dodati sopstveni tekst. Stranice su samo u footeru (meni „Footer – pravne informacije“).

Dodaci u footeru se uključuju i isključuju pojedinačno: oznaka „Uživo“, newsletter, „Instaliraj aplikaciju“ (dugmad za Android i iPhone; na Androidu se otvara instalacija, za iPhone se prikazuje uputstvo za Safari), „Podešavanja kolačića“, „Na vrh“, animacije i linkovi za saglasnost. Potpis menja samo Super Admin.

Dugme „Prijavi sadržaj“ se nalazi kod komentara i poruka. Prijave stižu u Zajednica slušalaca › **Prijave sadržaja**, gde birate „Ukloni sadržaj“ ili „Odbaci prijavu“. Tekstovi su šabloni usklađeni sa propisima; preporuka je da ih pre punog pokretanja pregleda pravnik.

### Newsletter kampanje

Listener Management › Newsletter › **Kampanje**: naslov, preheader, sadržaj, jezik publike (svi ili samo sr/en). Pre slanja pošaljite **test email** sebi. Slanje odmah ili zakazano; šalje se samo potvrđenim pretplatnicima, u serijama (Podešavanja › Zajednica › veličina serije) iz cron-a, sa linkom za odjavu u svakom emailu. Slanje se može zaustaviti i nastaviti; posle 5 grešaka zaredom kampanja se prekida sa opisom greške. Ako mail nije podešen (mailer „log“), slanje je onemogućeno.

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
  - **Od 2.8.0**: nove sekcije **Danas** (Pesma dana + Na današnji dan), **Želje i pozdravi** (poruke + jedna forma sa karticama) i **Liste** (Top lista, Najviše emitovano, Izvođači). U sekciji *naslov (hero)* se uključuju kasetofon pored naslova, dugme ♥ (glas za Top listu) i „Podeli pesmu“; u *emitovanju* broj prethodnih pesama. Prazne sekcije se ne prikazuju.
  - **Ponašanje početne strane**: animacije pri skrolovanju i brze akcije „Želja / Pozdrav“ na telefonu (prekidači ispod liste sekcija).
  - **Pregled pre objave**: kada je uključen, izmene sekcija se čuvaju kao nacrt. *Pregled* otvara početnu sa nacrtom (vidite je samo vi, uz žutu traku), *Objavi* ih objavljuje posetiocima, a *Odbaci* briše nacrt.
- **Navigacija i footer**: meniji Header, Footer i Footer – pravno; stavke (stranica, kategorija, sistemska stranica ili spoljni link) za svaki jezik, ugnježđavanje i redosled prevlačenjem.
- **Globalna podešavanja**: opšte (naziv, slogan, opis), logo i boje, kontakt i društvene mreže, player, moderacija, top lista, SEO i analitika, oglašavanje, bezbednost, email, backup, CMS.
- **Prevodi interfejsa**: svi tekstovi dugmadi i natpisa na sajtu na oba jezika (bez izmene koda).
- **Moduli**: uključivanje/isključivanje magazina, arhive, top liste, želja, live feed-a, reklama, newslettera, PWA, analitike.

## Slušaoci

- **Poruke slušalaca** i **Muzičke želje**: kartice Na čekanju / Odobreno / Odbijeno / Arhiva, pretraga, filteri (označene, realizovane želje), grupne akcije, obaveštenje zvukom i u pregledaču za nove poruke (lista se osvežava sama), email obaveštenje moderatorima. Želje imaju oznaku **realizovano**. Kada moderator **odobri** želju (i bez AI moderatora), pesma se pronalazi u arhivi i dodaje u **red za emitovanje**, povezana sa željom – slušalac zatim vidi „U redu čekanja“, a posle emitovanja „Emitovan“. Ako pesma nije u arhivi ili nema odobrena prava, želja ostaje „Odobren“ i moderator dobija objašnjenje; dugme **U red** ponovo pokušava (npr. posle odobrenja prava), a u *Red za emitovanje* pesma se može dodati ručno sa ID-jem pesme i ID-jem želje (#broj u listi želja). Objavljena poruka se uklanja promenom statusa ili brisanjem.
- **Evidencija moderacije**: ko je, kada i šta promenio.
- **Kontakt poruke**, **Newsletter** (pretplatnici, CSV izvoz), **Privatnost (GDPR)**.

## Muzika

Izvođači, albumi (omot, godina), pesme (trajanje mm:ss, žanr, godina, „dozvoljeno glasanje“), žanrovi, CSV uvoz pesama, istorija emitovanja, plejliste (automation), **top lista**: trenutni poredak nedeljne/mesečne liste, arhiva snimaka (automatski na kraju perioda ili ručno). Streaming: [STREAMING.md](STREAMING.md).

## Oglašavanje

1. **Oglašivači** (kontakt podaci).
2. **Reklamne pozicije**: hero, sidebar, article, footer, mobile (dimenzije, AdSense slot).
3. **Kampanje i reklame**: slika (posebna mobilna verzija), HTML (posebna dozvola) ili AdSense; link, kampanja, pozicija, jezik, uređaj, početak i kraj, prioritet, težina rotacije, maksimum prikaza/klikova, aktivno/neaktivno.
4. **Cena i budžet** (1.6): model cene CPM (na 1.000 prikaza), CPC (po kliku) ili fiksno, iznos i ukupni budžet. Trošak se računa samo iz stvarnih prikaza i klikova; kad se budžet potroši, reklama se više ne prikazuje (status „Budžet potrošen“). Valuta: Podešavanja › Oglašavanje.
5. **Izveštaji (CTR)**: prikazi, klikovi, CTR i iznos po reklami i danu za izabrani period, filter po oglašivaču/kampanji, CSV izvoz i verzija za štampu/PDF za oglašivača.
6. **Sponzorstva rubrika**: oglašivač kao sponzor rubrike (top lista, posvete, magazin…), kategorije magazina ili stranice; natpis „… podržava“ sa logom i linkom, period trajanja. Prikazi i klikovi se broje.
7. **Termin i učestalost (2.4)**: dani u nedelji i sati prikazivanja (npr. 22–6 noću; prazno = ceo dan), najviše prikaza iste reklame jednom posetiocu dnevno (anonimno, heš IP adrese). Van termina status je „Van termina prikazivanja“.
8. **Obaveštenja (2.4)**: jednom po kampanji kada potroši 90 % i 100 % budžeta ili limita prikaza/klikova i 3 dana pre kraja (Obaveštenja › „Oglašavanje“). Promena limita ponovo omogućava obaveštenja.
9. **Google Analytics 4 (2.4)**: Analitika › Google Analytics 4 prikazuje korisnike, sesije, preglede, najposećenije stranice, zemlje i izvore saobraćaja direktno iz vašeg GA4 svojstva (keš 3 sata). Potrebno je povezati Google nalog (SEO menadžer › Search Console) i izabrati svojstvo; nalozi povezani pre 2.4 moraju se ponovo povezati. Bez veze se ne prikazuju nikakvi brojevi.

## SEO

Na svakoj stranici, članku i kategoriji: SEO naslov, meta opis, fokus ključna reč, canonical URL, Open Graph slika, index/noindex, follow/nofollow i pregled kako će link izgledati na Google-u i društvenim mrežama. **SEO pregled** pokazuje sadržaj kome nedostaju SEO podaci. Automatski: XML sitemap (`/sitemap.xml`, sa hreflang), `robots.txt`, Schema.org (RadioStation, Organization, Article, BreadcrumbList, WebSite), breadcrumbs, hreflang. **Redirect Manager** (301/302), **404 nadzor** (broj pogodaka, jednim klikom napravite preusmerenje). GA4 i Search Console: *Globalna podešavanja → SEO*.

### Advanced SEO (1.7)

Modul **Advanced SEO** dodaje kartice u SEO Manager-u:
- **Analiza** – SEO ocena 0–100 za svaki objavljeni članak i stranicu, po jeziku. Svaka primedba je merljiva: dužina SEO naslova i opisa, ključna reč (naslov, opis, uvod, adresa, prečesto ponavljanje), dužina teksta, podnaslovi, slike bez ALT-a, interni linkovi, naslovna slika, noindex, ponovljeni SEO naslov/opis, neispravni linkovi u tekstu. Računa se svake noći i posle čuvanja SEO podataka. Klik na primedbu filtrira listu.
- **Detalji i SEO** (stranica pojedinačnog sadržaja) – ocena i primedbe za izabrani jezik, **predlozi internih linkova** (izvođači, albumi i članci koje tekst pominje, a nisu povezani – link dodajete sami) i AI predlog SEO naslova i opisa.
- **Linkovi** – svi linkovi iz sadržaja sa statusom. Neispravan je tek posle dve uzastopne greške; „Nije moguće proveriti“ znači da sajt blokira automatske provere. Link se može ignorisati. Obaveštenje stiže kada se pojave novi neispravni linkovi.
- **Duplikati** – članci sa skoro istim naslovom ili velikim preklapanjem teksta i ponovljeni SEO naslovi/opisi.
- **ALT tekstovi** – slike bez ALT opisa, ručni unos ili AI predlozi na odobrenje.
- **Search Console** – povezivanje preko OAuth-a (koraci su na ekranu), izbor svojstva, uvoz svake noći, klikovi, prikazi, CTR, pozicija, upiti, strane i „prilike“ (mnogo prikaza, malo klikova). Odvezivanje i brisanje uvezenih podataka uz potvrdu.
- **Izveštaji** – nedeljni SEO izveštaj (ponedeljkom 07:10, isključuje se u Podešavanja › SEO) sa obaveštenjem; može se napraviti i ručno i odštampati. Ako je AI SEO agent uključen, dodaje rezime i prioritete.

**SEO Assistant** (AI Management) – predlozi trećeg AI agenta: SEO naslov i opis, ALT tekst, mogući duplikati. Svaki predlog se pregleda, po potrebi izmeni i primeni ili odbaci. Vidi [AI-AGENTS.md](AI-AGENTS.md).

## Monitoring, performanse i staging (2.0)

- **Sistem → Monitoring**: 11 provera (stream, cron, red poslova, disk, backup, baza, greške, SSL, email, migracije, CDN) sa istorijom 24 h i problemima iz poslednjih 7 dana; „Proveri sada“. Brojač uz stavku menija pokazuje provere u grešci, a obaveštenje „Monitoring“ stiže kada nešto prestane da radi i kada se oporavi.
- **Performanse, keš i CDN**: stanje optimizacije, „Optimizuj“ / „Obriši keš“, CDN sa proverom pre uključivanja.
- **Staging**: testna kopija sa žutom trakom, bez emailova, AI-ja i indeksiranja.

Detalji: [MONITORING.md](MONITORING.md), [STAGING.md](STAGING.md).

## Korisnici i sistem

Korisnici, Uloge i dozvole, Bezbednost, Audit log, Backup i restore, API tokeni, Sistem i ažuriranja – vidi [ADMIN-ACCOUNTS.md](ADMIN-ACCOUNTS.md), [SECURITY.md](SECURITY.md), [BACKUP-RESTORE.md](BACKUP-RESTORE.md), [UPDATE.md](UPDATE.md), [API.md](API.md).

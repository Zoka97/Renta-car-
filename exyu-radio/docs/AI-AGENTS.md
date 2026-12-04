# AI agenti

Sistem ima četiri AI agenta. Svi su **podrazumevano isključeni** i rade tek kada administrator unese API ključ i uključi ih u **AI agenti → Kontrolna tabla**. Dok ključ nije unet, sve što je u administraciji vezano za AI označeno je kao **Not Connected**, a sajt radi kao i ranije (ručna moderacija i ručni red želja).

Za AI se koristi Anthropic API (zvanični PHP SDK `anthropic-ai/sdk`). Modeli i cene po milionu tokena su u `config/exyu_ai.php`. API ključ se čuva šifrovan u bazi i nikada se ne prikazuje.

## Osnovna pravila bezbednosti

- AI **nikada** ne dobija alate koji menjaju sajt. Model vraća samo strukturisane podatke (JSON po šemi), a kod odlučuje šta se sme uraditi.
- AI ne može da menja podešavanja sistema, korisničke naloge, uloge ni dozvole, i ne može da šalje komande streaming serveru.
- **Kill switch** za svakog agenta odmah zaustavlja rad: proverava se pre svakog poziva modelu, a raspoređivač želja pauzira slanje. Zaustaviti agenta može svako ko vidi AI panel, a ponovo ga uključiti samo onaj ko ima dozvolu `ai.manage`.
- Limiti: dnevni broj AI zahteva i mesečni budžet po agentu, plus globalni mesečni budžet. Kada se dostignu, agent staje i šalje obaveštenje.
- Svaki poziv modelu se beleži (Aktivnost i greške): upit, odgovor, tokeni, broj web pretraga, cena i greške. Važne radnje idu i u audit log.
- Administrator ili moderator može ručno da promeni bilo koju AI odluku (Odluke moderacije → Ručna promena).
- Režimi: **Ručno** (AI samo predlaže), **Poluautomatski** (sigurni i jasni slučajevi automatski, ostalo moderatoru), **Automatski** (u okviru pravila).

Dozvole: `ai.view` (pregled panela i kill switch), `ai.manage` (podešavanja, uključivanje, pravila, pokretanje zadataka), `ai.review` (pregled, izmena i odobravanje nacrta, registar tema), `ai.moderation` (ručna promena odluka i upravljanje redom želja).

## Agent 1: ExYu muzički istoričar i kreator sadržaja

Teme: istorija jugoslovenske pop i rok muzike, bendovi, priče iza pesama i albuma, festivali, žanrovi (novi talas, pank, disko…), gradske scene, časopisi, radio i TV, Jugoton i PGP RTB/RTS, nastanak hitova, zaboravljeni izvođači, nekad i sad, oprema i studiji.

Šta pravi:
- **predloge tema** (dnevno ili nedeljno, ili ručno), koji idu u **registar tema**. Ista ili vrlo slična tema ne može se ponoviti, a odbačene teme ostaju u registru;
- **članke** na srpskom i engleskom: naslov, podnaslov, uvod, tekst, SEO naslov i opis, objavu za društvene mreže i povezane izvođače, albume i pesme iz arhive;
- **kratke zanimljivosti** za početnu stranu.

Kako se sprečava izmišljanje:
1. Prvi korak koristi **web pretragu** i pravi beleške samo iz pronađenih izvora.
2. Drugi korak piše tekst **samo iz tih beležaka**. Svaka činjenica se navodi kao tvrdnja sa URL-om izvora.
3. Kod proverava svaku tvrdnju: kao izvor važi **samo URL koji je web pretraga stvarno vratila**. Izmišljeni linkovi se odbacuju, a tvrdnja bez izvora označava se kao nepotvrđena.
4. **Pouzdanost** je manja od dve vrednosti: procene modela i udela potvrđenih tvrdnji. Nacrt sa izvorima sa manje od podešenog broja domena dobija status *Nedovoljno izvora*. Takav nacrt urednik može da odobri tek kada potvrdi da je tvrdnje ručno proverio.
5. Tekst pod navodnicima (mogući citat) označava se za proveru. Modelu je zabranjeno da izmišlja citate, intervjue, datume i događaje.
6. **Dugački članci se nikada ne objavljuju automatski.** Uvek su „Čeka odobrenje“, a pri odobrenju postaju nacrt članka u CMS-u, sa listom izvora na kraju teksta. Automatski se mogu objaviti samo kratke zanimljivosti, i to samo u automatskom režimu i samo ako je taj tip izričito dozvoljen.
7. Objave za društvene mreže se **ne objavljuju automatski**: tekst je spreman za kopiranje.

## Agent 2: Moderator slušalaca i menadžer muzičkih želja

### Poruke
Prvo se primenjuju pravila: spam, linkovi, zabranjene reči i reči pretnje. Zatim, ako je uključeno, AI svrstava poruku u kategoriju: bezbedno, uvreda, govor mržnje, pretnja, spam, reklama, neprikladno ili nejasno. Odluka zavisi od režima i pragova sigurnosti:
- bezbedne poruke se odobravaju;
- očigledan spam i reklame se odbijaju;
- uvrede i neprikladne poruke se u automatskom režimu odbijaju, a inače prosleđuju moderatoru;
- **pretnje uvek idu moderatoru.**

Svaka odluka se čuva sa razlogom, kategorijom, sigurnošću i izvorom (pravila ili AI).

### Muzičke želje
1. Proverava se tekst posvete.
2. Pesma se traži u **internoj arhivi** uz toleranciju na greške u kucanju, ćirilicu, slova bez kvačica, zamenjena polja i alternativne nazive izvođača i pesama. Kada rezultat nije jednoznačan, AI sme da izabere **samo jedan od ID-jeva iz arhive** ili „nijedna“.
3. **Prava za emitovanje**: pesma mora imati status „odobreno“, mora biti dostupna za želje i prava ne smeju biti istekla. To proverava kod, ne AI (`RequestQueueItem::enqueue` odbija sve ostalo).
4. Proverava se da li je pesma već u redu.
5. Pravila: dnevni limit po slušaocu, minimalni razmak do ponavljanja pesme, razmak istog izvođača, maksimalna veličina reda, broj slanja na sat i termin za želje.
6. Pesma se stavlja u red. U ručnom režimu AI samo predlaže, a moderator odlučuje.

Slušalac odmah dobija odgovor, a posle slanja i link za praćenje statusa. Mogući odgovori:
- „Vaša muzička želja je prihvaćena. Pesma je pronađena u našoj bazi i čeka emitovanje.“
- „Nažalost, ovu pesmu trenutno nemamo u našoj muzičkoj biblioteci.“
- „Vaš zahtev je prosleđen moderatoru.“
- odgovori za duplikat, limit, odbijeno, poslato, potvrđeno, emitovano, isteklo i grešku.

### Music Request Scheduler (slanje streaming sistemu)
AI ne šalje ništa streaming serveru. Red obrađuje raspoređivač (`php artisan schedule:run` svakog minuta), i to samo preko autentifikovane veze podešene u **Streaming → Slanje muzičkih želja**:

| Način | Status |
|---|---|
| Nije povezano | Želje čekaju u redu (**Not Connected**), a urednik ih pušta ručno i označava kao emitovane. |
| Automation softver (pull API) | Kompatibilan sistem za softvere koji ne mogu da primaju zahteve: softver ili skripta preuzima spremne želje (`GET /api/v1/automation/requests`) i potvrđuje ubacivanje (`POST …/{id}/ack`) sa Bearer tokenom. Opisano u [API.md](API.md). |
| AzuraCast API | Šalje zahtev preko zvaničnog AzuraCast REST API-ja (X-API-Key, samo HTTPS) i proverava da je pesma u redu stanice. **Napomena:** integracija je pokrivena automatskim testovima sa simuliranim serverom, ali nije testirana na pravom AzuraCast serveru. Proverite je na svom serveru pre uključivanja automatskog režima. |

Emitovanje se potvrđuje iz stvarne istorije emitovanja (metapodaci streama ili automation API). Neuspešno slanje se ponavlja do 3 puta, a zatim stavka dobija status greške i šalje se obaveštenje.

## Agent 3: AI SEO & Website Manager (1.7)

Uključuje se kao i ostali (AI agenti → Kontrolna tabla), a radi samo dok su uključeni moduli **AI agenti**, **Advanced SEO** i **AI SEO & Website Manager**. Radni ekran: **AI Management › SEO Assistant**.

Šta radi – **uvek kao predlog na odobrenje**:
- **SEO naslov, meta opis i ključna reč** za članak ili stranicu (po jeziku). Ulaz: tekst, trenutni SEO podaci, primedbe automatske analize i, kada je povezan, stvarni Search Console upiti za tu stranu. Urednik može da izmeni predlog pre primene.
- **ALT tekst slika** (sr/en). Modelu se šalje umanjena slika i kontekst sa sajta (naziv fajla, članak/album/izvođač uz koji je slika). Model ne prepoznaje osobe po licu – ime navodi samo kada ga sajt već navodi; nesiguran predlog je označen.
- **Predlozi tema** iz stvarnih praznina: izvođači iz arhive bez članka i Google upiti na kojima sajt slabo stoji. Teme idu u postojeći registar tema (bez ponavljanja), a članke piše istoričar.
- **Procena mogućih duplikata** koje pronađe automatska provera: isti ili različit sadržaj i preporuka (zadržati, različit ugao, spojiti, preusmeriti). Spajanje i preusmerenje radi čovek.
- **Rezime nedeljnog SEO izveštaja** sa prioritetima, samo iz podataka izveštaja.

Neispravne linkove, duplikate i SEO ocenu računa kod (bez AI-ja), pa rade i kada je AI isključen.

Jedini automatski upis: u **automatskom režimu**, ako je izričito uključeno „popuni PRAZAN SEO naslov i opis“, agent sme da popuni samo prazna polja – postojeće nikad ne menja. Svaki upis ide u audit log.

Nedeljni rad (ako je „Automatski rad: nedeljno“): ponedeljkom posle izveštaja – rezime, predlozi za najslabije ocenjen sadržaj, ALT predlozi, teme i procena duplikata, u okviru podešenih brojeva, dnevnog limita i budžeta. Kill switch zaustavlja agenta pre sledećeg poziva modelu.

## Agent 4: ExYu AI muzički novinar (2.4.1)

Stranica: **AI agenti › AI novinar (ExYu Magazine)**. Za razliku od ostalih agenata, novinar je posle instalacije uključen. Ipak ne radi i ne troši ništa dok nisu uneti API ključ i uključen AI globalno.

**Raspored:** podrazumevano 2 članka dnevno, u 07:00 i 12:00 (1–5 članaka, do 5 termina). Raspoređivač proverava svakih 5 minuta i piše jedan članak po terminu, u roku od 90 minuta od termina. Teme se smenjuju tako da prvo dođe ona sa najmanje članaka u poslednjih 30 dana. Ručno: dugme „Napiši članak sada“ ili `php artisan exyu:ai-journalist write --category=new_wave`.

**Jedan članak:**
1. Istraživanje web pretragom. Ako nema pouzdanog materijala (npr. nema svežih vesti), članak se ne piše.
2. Tekst na srpskom i engleskom, samo iz beleški istraživanja. Uz tekst se prave i SEO paket, predlog fotografije i interni linkovi.
3. Druga provera činjenica sa web pretragom i jezička recenzija (može se isključiti).
4. Članak se čuva kao **nacrt** u CMS-u, sa listom izvora, i pokreće se kontrola kvaliteta. Urednik dobija obaveštenje.

**Kontrola kvaliteta** (prošlo / upozorenje / nije prošlo):
- duplikati: sličnost teksta (granica je podesiva) i isti naslov;
- originalnost: tekst se poredi sa izvodima iz izvora;
- izvori: najmanji broj različitih domena, liste pouzdanih i nepouzdanih domena;
- činjenice: tvrdnje sa izvorom i rezultat druge provere (svaka osporena tvrdnja = nije prošlo);
- jezik: dužina obe verzije, latinica, primedbe recenzije;
- SEO: naslov, opis, slug, ključna reč i kategorija;
- fotografija: potvrđena prava korišćenja (Media Library › Prava korišćenja).

**Objavljivanje:**
- Urednik sa dozvolom za objavu članaka bira „Odobri i objavi“. Ako provera nije prošla, mora izričito da potvrdi da objavljuje uprkos tome, i to se upisuje u audit.
- „Odbij“ premešta nacrt u otpad.
- **Automatsko objavljivanje** može da uključi samo Super Admin, posle 3 ručno pregledana članka i uz potvrdu. Članak se objavljuje posle podešenog odlaganja, samo ako sve provere prođu i pouzdanost je dovoljna. Opciono se dozvoljava objava bez naslovne fotografije.

Ograničenja: provera originalnosti poredi tekst samo sa izvodima koje je vratila pretraga, ne sa celim tuđim člancima. Jezička recenzija i druga provera su takođe AI, pa ne zamenjuju urednika.

## AI orkestracija i bezbednost (2.4)
Stranica **AI agenti › AI orkestracija i bezbednost** objedinjuje pravila za sve agente:
- **Globalni kill switch** – jednim klikom (uz potvrdu) zaustavlja sve agente; zadaci u toku se prekidaju pre sledećeg poziva modelu. Otpuštanjem se ponovo pokreću samo agenti koje je zaustavio taj kill switch; ručno zaustavljeni ostaju zaustavljeni. Ručna moderacija i red želja rade i bez AI-ja.
- **Ograničenje brzine** – najviše AI zadataka u minuti za sve agente zajedno (podrazumevano 20; 0 = bez ograničenja). Zadatak preko limita se blokira i upisuje u dnevnik sa razlogom.
- **Automatska pauza** – posle N uzastopnih neuspešnih zadataka (podrazumevano 5; 0 = isključeno) agent se zaustavlja, upisuje se u audit i bezbednosni dnevnik i šalje obaveštenje.
- Pregled svih agenata (režim, dnevni limit, mesečni budžet, uzastopne greške, razlog zašto agent ne radi) i grešaka u poslednjih 7 dana grupisanih po poruci.
Dnevni limit, budžet, režim i dozvole i dalje se podešavaju po agentu.

## Pokretanje
- Planirani zadaci: istoričar se proverava svakog sata (radi u podešeni sat, dnevno ili nedeljno), raspoređivač želja radi svakog minuta, a provera veze svakih 15 minuta. Potreban je cron: `* * * * * php artisan schedule:run`.
- Ručno: `php artisan exyu:ai-historian topics|facts|scheduled`, `php artisan exyu:requests-tick`, `php artisan exyu:seo-weekly` (SEO izveštaj + nedeljni rad SEO agenta).
- Hitno zaustavljanje iz konzole: `php artisan exyu:ai-kill` (svi agenti) ili `php artisan exyu:ai-kill moderator` / `seo`.

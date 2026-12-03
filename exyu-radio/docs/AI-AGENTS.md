# AI agenti

Sistem ima dva AI agenta. Oba su **podrazumevano isključena** i rade tek kada administrator unese API ključ i uključi ih u **AI agenti → Kontrolna tabla**. Dok ključ nije unet, sve što je u administraciji vezano za AI označeno je kao **Not Connected**, a sajt radi kao i ranije (ručna moderacija i ručni red želja).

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

## Pokretanje
- Planirani zadaci: istoričar se proverava svakog sata (radi u podešeni sat, dnevno ili nedeljno), raspoređivač želja radi svakog minuta, a provera veze svakih 15 minuta. Potreban je cron: `* * * * * php artisan schedule:run`.
- Ručno: `php artisan exyu:ai-historian topics|facts|scheduled`, `php artisan exyu:requests-tick`.
- Hitno zaustavljanje iz konzole: `php artisan exyu:ai-kill` (svi agenti) ili `php artisan exyu:ai-kill moderator`.

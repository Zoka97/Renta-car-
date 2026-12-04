# EXYU RADIO – pregled postojećeg sistema i plan završetka (faza 1)

Polazna verzija: **2.0.0** (Laravel 12, PHP 8.3, MySQL/MariaDB, 159 automatskih testova). Ovaj dokument je rezultat faze 1 iz konačnih zahteva: šta već radi, šta treba dopuniti, šta nedostaje i redosled rada. Ništa što radi se ne razvija ponovo.

Oznake: ✅ postoji i radi · 🔧 postoji, treba dopuna · ➕ nedostaje · ⚠ ne može se uraditi/proveriti bez spoljnog sistema

## 1. Stanje po zahtevima

### 2. Licenciranje – ➕ ne postoji
Ništa od licenciranja ne postoji. Gradi se kao novi modul (vidi odeljak 3).

### 3. Vlasnički Super Admin nalog – 🔧
| Stavka | Stanje |
|---|---|
| Uloga Super Admin sa svim dozvolama | ✅ |
| Obavezna 2FA za administratore, Argon2id lozinke (min. 12 znakova) | ✅ |
| Administrator ne može menjati/brisati Super Admin naloge; poslednji Super Admin ne može izgubiti ulogu | ✅ |
| **Vlasnički nalog** (jedan, iznad ostalih Super Admina) | ➕ Sada su svi Super Admini ravnopravni – drugi Super Admin bi mogao da degradira vlasnika |
| Samo vlasnik upravlja licencama i vlasničkim podešavanjima | ➕ |
| Prenos vlasništva / oporavak vlasničkog naloga | ➕ (postoji samo opšta komanda za oporavak naloga) |

### 4. Jezik administracije – 🔧 veliki posao
| Stavka | Stanje |
|---|---|
| Javni sajt SR/EN, `/sr/` i `/en/`, odvojen sadržaj, hreflang | ✅ |
| Admin tekstovi na srpskom | ✅ ali **nisu prevodivi** (upisani direktno u ~5.100 linija šablona i ~76 kontrolera) |
| Glavni meni admina | 🔧 nazivi stavki su na engleskom („Overview“, „Radio Control“…) – suprotno zahtevu |
| Izbor jezika admina (SR/EN), nezavisno od sajta | ➕ admin je fiksno na srpskom |
| Dodavanje novih jezika | ✅ za sajt (podešavanje jezika); za admin se dobija istim mehanizmom prevoda |

### 5. Retro tema – ✅ / 🔧
Tema „Retro Pop & Rock“ postoji, sa paletama (5 gotovih + podešavanje boja), pregledom pre primene, proverom kontrasta, upravljanjem temama iz admina (instalacija ZIP-a, aktivacija) bez izmena koda, responzivan prikaz. Dopuna: paleta prema zahtevu (mat crna, metalik srebrna, narandžasta, krem/bež, retro braon, tirkizna, bordo, maslinasta) kao gotova paleta, i ujednačavanje admin teme sa njom.

### 6. Administratorsko okruženje – 🔧
| Stavka | Stanje |
|---|---|
| Meni po grupama, dozvole, moduli, globalna pretraga, Quick Actions, obaveštenja | ✅ |
| Organizacija u 20 celina iz zahteva | 🔧 sadržaj postoji, potrebno je preurediti meni (bez dupliranja funkcija) |
| Kontrolna tabla: status radija, trenutna pesma, slušaoci, poslednje pesme, želje, zahtevi na odobrenju, AI status, sistemska upozorenja | ✅ |
| Kontrolna tabla: aktivni streaming provajder, **status licence**, status integracija | ➕ |
| Jedinstveni statusi modula „Aktivan / Nije povezan / Isključen / Greška“ | 🔧 postoje „Not Connected“ i „Isključen“, nema jedinstvenog prikaza za sve module |

### 7. Javni sajt – ✅ / 🔧
✅ Početna, Muzičke želje (sa statusom zahteva), ExYu Magazine, Muzička arhiva, Top lista, Oglašavanje, Kontakt, Privatnost, Kolačići, Uslovi korišćenja, istorija emitovanja, enciklopedija i retro stranice, PWA, mobilni player, SEO, SR/EN.
🔧 Nedostaju posebne strane **„Slušaj uživo“** i **„Trenutno se emituje“** (player je u zaglavlju, istorija postoji) i sistemska strana **„O nama“** (može se napraviti kroz CMS, ali se ne kreira pri instalaciji).

### 8. Muzička biblioteka – 🔧
| Stavka | Stanje |
|---|---|
| Naziv, izvođač, album, godina, žanr, omot, status prava (sa datumom isteka), može se tražiti | ✅ |
| Pretraga, filteri, CSV uvoz, masovne izmene | ✅ (filter po deceniji 🔧 – izvodi se iz godine, treba ga dodati na listu) |
| Interni ID **EXYU-TRACK-000001** | ➕ (postoji samo numerički ID i `external_id`) |
| Referenca na audio fajl, status audio fajla | ➕ |
| Status sinhronizacije sa streaming sistemom, sinhronizacija | ➕ |
| Provera duplikata pesama | 🔧 postoji ključ za poklapanje (`match_key`), nema ekrana za duplikate |

### 9. Automatizacija 24/7 – 🔧
| Stavka | Stanje |
|---|---|
| Kategorije rotacije (godine, žanr, plejlista), satni šabloni, nedeljni raspored, generisanje rasporeda, pravila ponavljanja pesme/izvođača/albuma, rezervne plejliste, red za želje | ✅ |
| **Udeo kategorija u procentima** (Ex-Yu Pop 25 %…) | ➕ sada se udeo zadaje rasporedom pozicija u satu; treba podešavanje procenata i generisanje sata iz njih |
| Plejliste po decenijama | ✅ (kategorija po godinama) |
| **Džinglovi i radio identifikacije** | ➕ |
| Samo emitovanje 24/7 | ⚠ radi ga AutoDJ (AzuraCast ili Liquidsoap), ne CMS – CMS šalje raspored/plejliste |

### 10–11. Streaming i Radio Integration Hub – 🔧
| Stavka | AzuraCast | SHOUTcast |
|---|---|---|
| Status servera, trenutna pesma, broj slušalaca | ✅ (JSON „nowplaying“) | ✅ (v1 i v2 DNAS) |
| Istorija emitovanja | ✅ iz metapodataka koje CMS beleži | ✅ isto |
| Muzičke želje (slanje u red, provera) | ✅ API drajver | ➕ preko automation softvera (postoji pull API za RadioDJ/mAirList; Liquidsoap ➕) |
| Sinhronizacija biblioteke (CMS ↔ AzuraCast mediji) | ➕ | n/a |
| Plejliste i raspored (slanje u AzuraCast) | ➕ | ➕ preko Liquidsoap-a |
| Informacije o AutoDJ-u | ➕ | n/a |
| Test veze | ✅ | ✅ |
| **Provider Manager** (jedan aktivan provajder: AzuraCast ili SHOUTcast+playout) | 🔧 podešavanja su razbacana (stream, drajver želja, Icecast admin) – objediniti |
| Health Monitor | ✅ (monitoring 2.0) |
| Failover | ➕ samo kao „Coming Soon“ (po zahtevu, ne prikazuje se kao završen) |
| Ključevi samo na serveru | ✅ šifrovano, nikad u frontend kodu |

⚠ Nijedna integracija nije proverena sa pravim AzuraCast/SHOUTcast serverom (samo simulacijom API-ja u testovima). Za to je potreban streaming VPS.

### 12. AI agenti – ✅ / 🔧
| Agent | Stanje |
|---|---|
| AI 1 Music Historian | ✅ teme, web pretraga sa izvorima, nacrti SR/EN, reference uz nacrt, objava samo uz odobrenje urednika, zabrana izmišljanja (provera izvora) |
| AI 2 Listener Moderator | ✅ spam/uvrede, poklapanje sa bazom, prava, pravila ponavljanja, odobri/moderatoru, red za stream, evidencija, odgovor slušaocu |
| AI 3 SEO & Website Manager | ✅ (1.7.0) |
| AI 4 Orchestration & Safety | ✅ (2.4) objedinjeni modul „AI orkestracija i bezbednost“: globalni kill switch, ograničenje AI zadataka po minuti, automatska pauza posle uzastopnih grešaka, pregled agenata, budžeta i grešaka (7 dana) |
| AI bez direktnog pristupa streamu | ✅ (red prolazi kroz CMS servis sa tvrdim pravilima u kodu) |

### 13. Muzičke želje – ✅ / 🔧
Ceo tok postoji (prijem → AI provera → baza → prava i rotacija → odobrenje/moderator → red → evidencija, bez prekidanja pesme). 🔧 Statusi se vode u dva polja (moderacija i red); treba jedinstven prikaz sa tačno 7 statusa iz zahteva: Primljen, Na proveri, Odobren, Odbijen, U redu čekanja, Emitovan, Greška u obradi.

### 14. Magazine – ✅
Vizuelni editor (blokovi), kategorije, oznake, galerije, SEO polja, nacrti, zakazivanje, revizije, tok odobravanja, SR/EN, AI istoričar.

### 15. Oglašavanje i analitika – ✅ / 🔧
✅ Oglašivači, kampanje, pozicije, datumi, prioritet i težina, prikazi, klikovi, CTR, izveštaji i CSV, budžet, sponzorstva, GA4, Search Console. ✅ (2.4) GA4 izveštaji u adminu preko GA4 Data API-ja, uz Google nalog vlasnika (opciono); termin prikazivanja po danima i satima, limit prikaza po posetiocu dnevno i obaveštenja o budžetu/limitima/kraju kampanje.

### 16. SEO – ✅
Naslovi, opisi, canonical, Open Graph, sitemap, robots.txt, Schema.org, hreflang, 301 preusmerenja, 404 nadzor, SEO analiza, provera linkova, brzina (keš, CDN).

### 17. Uloge – ✅ / 🔧
Postoje sve tražene uloge (Super Admin, Administrator, Editor, Moderator, Advertising Manager, SEO Manager) sa matricom dozvola. 🔧 Dodati dozvole za licence i vlasnička podešavanja (samo vlasnik).

### 18. Bezbednost – ✅ / 🔧
✅ CSRF, XSS (sanitizer, CSP), SQL injection (ORM, parametrizovani upiti), Argon2id, 2FA, RBAC, rate limiting, bezbedan upload (provera tipa, nova imena), audit i bezbednosni log, evidencija prijava, šifrovani ključevi, blokada IP, HSTS. 🔧 Dodati licencni sistem; dokumentovati rezultat pregleda za verziju 2.x (SECURITY.md).

### 19. Hosting – ✅
cPanel uputstvo, provera servera u čarobnjaku i adminu, cron obrada umesto stalnih procesa, streaming odvojen od CMS hostinga. 🔧 Dopuniti uputstvom za streaming VPS (AzuraCast; SHOUTcast + Liquidsoap) sa preporučenim resursima.

### 20. Backup – ✅ / 🔧
✅ Baza, mediji, ručno i automatski, provera, restore (testiran automatski), van servera (FTP/FTPS/SFTP). 🔧 Uključiti licencne podatke (biće u bazi – automatski) i opcioni backup konfiguracije (`.env` šifrovano); ⚠ vraćanje na drugi server treba probati na staging-u.

### 21. Dokumentacija – ✅ / 🔧
Postoji 16 dokumenata. ➕ LICENSING.md, spisak spoljnih servisa i zavisnosti, uputstvo za streaming VPS; 🔧 ažuriranje ostalih.

### 22. Završno testiranje – ⚠ delimično
Automatski testovi i provera čiste instalacije se rade kao i do sada. **Sedmodnevni test neprekidnog emitovanja i provera sa pravim AzuraCast/SHOUTcast serverom ne mogu se izvesti u razvojnom okruženju** – potreban je streaming VPS i rade se pre puštanja u produkciju (biće pripremljena lista za proveru).

## 2. Šta se gradi – redosled

| Faza | Verzija | Sadržaj |
|---|---|---|
| **2a** ✅ | 2.1.0 | Vlasnički nalog; Licensing Manager (izdavanje) i aktivacija licence (klijent); status licence na kontrolnoj tabli; LICENSING.md |
| **2b** ✅ | 2.2.0 | Admin na srpskom sa izborom engleskog (svi meniji, ekrani, poruke, greške); meni u 20 celina; jedinstveni statusi modula; retro paleta iz zahteva |
| **3** ✅ | 2.3.0 | Biblioteka (EXYU-TRACK ID, audio fajl, duplikati, filter decenija, status sinhronizacije); udeo kategorija u %; džinglovi/identifikacije; Provider Manager (AzuraCast / SHOUTcast + playout, jedan aktivan); AzuraCast sinhronizacija biblioteke i plejlista, AutoDJ info; SHOUTcast + Liquidsoap integracija; 7 statusa želja; strane „Slušaj uživo“, „Trenutno se emituje“, „O nama“; Failover kao „Coming Soon“ |
| **4** ✅ | 2.4.0 | AI Orkestracija i bezbednost (objedinjeni modul); GA4 izveštaji (opciono, uz Google nalog); dopune oglašavanja |
| **4+** ✅ | 2.4.1 | Dodatni modul: ExYu AI muzički novinar (istraživanje, dvojezični članci sa SEO, kontrola kvaliteta, nacrti, odobravanje, automatsko objavljivanje samo uz odobrenje Super Admina); prava korišćenja fotografija |
| **5** ✅ | 2.5.0 | Bezbednosni pregled i dokumentovanje, test backup/restore na drugoj instalaciji, kompletna dokumentacija (servisi, VPS, održavanje), lista za sedmodnevni test emitovanja, finalni paketi |

Svaka faza: testovi, provera čiste instalacije i ažuriranja, commit, ZIP paketi. Pre svake faze postoji prethodni commit i paket (vraćanje je moguće), a ažuriranje kroz admin pravi backup baze.

## 3. Predlog rešenja za licenciranje

**Kako radi**
- **Licensing Manager** (izdavanje) radi na vlasnikovoj instalaciji. Vlasnik generiše ključ oblika `EXYU-2027-XXXX-XXXX-XXXX` (slučajni znakovi bez dvosmislenih slova, sa kontrolnim znakom koji odmah odbija pogrešno ukucan ključ), bira trajanje, domen ili instalaciju, i upravlja aktivacijom, opozivom, prenosom i istorijom.
- **Aktivacija** na svakoj instalaciji: ekran za unos ključa; instalacija preko HTTPS-a šalje ključ, domen i ID instalacije licencnom serveru. Server vraća **digitalno potpisan** odgovor (Ed25519). Instalacija proverava potpis javnim ključem, pa se odgovor ne može falsifikovati bez vlasnikovog privatnog ključa.
- Provera jednom dnevno (cron). Ako server nije dostupan, važi **offline period od 14 dana** (podesivo), uz upozorenje u adminu.
- Ključevi se u bazi čuvaju šifrovano i kao heš za pretragu; nikad se ne šalju u pregledač osim vlasniku u Licensing Manageru.
- Zaštita: ograničenje pokušaja po IP adresi i po ključu, privremena blokada posle uzastopnih grešaka, zapis svakog pokušaja.
- Bez važeće licence: **javni sajt i emitovanje nastavljaju da rade**, a admin je ograničen na ekran licence (i backup). Gašenje sajta radio stanice zbog licence bi bilo preoštro; može se promeniti ako želite.
- Oporavak: vlasnik u Licensing Manageru oslobađa staru instalaciju (prenos), a privatni ključ za potpisivanje ima rezervnu kopiju (uputstvo u LICENSING.md).

**Iskreno ograničenje**: CMS je PHP aplikacija čiji se izvorni kod predaje. Ko ima pristup kodu može ukloniti proveru licence. Licenciranje sprečava neovlašćeno korišćenje bez izmene koda, daje vlasniku evidenciju i kontrolu i služi kao osnova ugovora. Ne može tehnički sprečiti nekoga ko namerno menja kod. Jaču zaštitu daje samo enkodovanje koda (npr. ionCube), koje je plaćeno i otežava ažuriranja; nije uključeno.

## 4. Vlasnički nalog

- U bazi se jedan nalog označava kao **vlasnik**. Samo vlasnik može da upravlja licencama, vlasničkim podešavanjima i drugim Super Adminima i da prenese vlasništvo. Niko drugi ne može da ga obriše, blokira, degradira ili mu promeni email i lozinku.
- Vlasnik se određuje **pri instalaciji** (prvi administrator) ili komandom `php artisan exyu:owner email@adresa` na postojećoj instalaciji. Email vlasnika se namerno **ne upisuje u izvorni kod**: isti kod će se licencirati drugim korisnicima, a lični podaci ne treba da budu u repozitorijumu i ZIP paketima.

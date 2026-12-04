# Streaming: povezivanje Icecast / SHOUTcast servera

Streaming server je **odvojen od web hostinga** (cPanel hosting nije namenjen za audio stream). Koristite sopstveni VPS sa Icecast-om/SHOUTcast-om ili komercijalnog stream provajdera. Sajt se samo povezuje na njega.

Dok stream nije podešen, sajt prikazuje **OFF AIR** i poruku iz *Globalna podešavanja → Player i emitovanje → Tekst kada stream nije povezan*. Nikada se ne prikazuje lažni LIVE status ni izmišljene pesme.

## Podešavanje (Admin → Streaming)

| Polje | Opis |
|---|---|
| Stream uključen | Glavni prekidač. |
| Tip streama | Icecast 2, SHOUTcast v2, SHOUTcast v1 ili prilagođeni JSON endpoint |
| Stream URL | Adresa audio strima, npr. `https://stream.exyuradio.com/live` (mora biti **HTTPS** jer je sajt na HTTPS-u – inače pregledači blokiraju zvuk) |
| Rezervni stream | Koristi se automatski ako glavni ne radi |
| Metadata URL | Prazno = automatski: Icecast `…/status-json.xsl`, SHOUTcast v2 `…/stats?sid=1&json=1`, SHOUTcast v1 `…/7.html` |
| Format / bitrate | Prikazuje se kao kvalitet streama u playeru (MP3/AAC, kbps); bitrate se automatski čita iz metapodataka ako je dostupan |
| Izvor za „Sledeća pesma“ | Ne prikazuj / Aktivna plejlista / Automation API |

Dugme **„Testiraj sada“** otvara stream, proverava da li server vraća audio, čita metapodatke i upozorava na mešani sadržaj (HTTP stream na HTTPS sajtu).

## Kako radi „Trenutno svira“

1. Player na sajtu periodično poziva `GET /api/v1/now-playing` (interval: *Player i emitovanje → Osvežavanje*).
2. Server čita metapodatke sa streaming servera (kešira ih nekoliko sekundi da ne opterećuje server).
3. Naslov `Izvođač - Pesma` se razdvaja i upoređuje sa **muzičkom arhivom** (Admin → Pesme). Ako postoji poklapanje, prikazuju se omot albuma, album, godina i link na izvođača.
   Naslovi sa dijakritikom (Đ, Č, Ć, Ž, Š, ćirilica) normalizuju se pre poređenja: Icecast ih vraća kao HTML entitete (`&#272;ur&#273;evdan`) kada je metapodatak poslat sa `charset=UTF-8`, ili dvostruko kodirane (`Ä\u0090urÄ\u0091evdan`) kada nije – oba oblika se prikazuju i upisuju kao „Đurđevdan“ (od 2.5.1). Naslove pokvarene u ranijim verzijama ispravlja komanda `php artisan exyu:repair-stream-titles` (prvo `--dry-run`; napravite backup pre pokretanja).
4. Svaka nova pesma upisuje se u **istoriju emitovanja** (`track_history`) – javno na stranici „Istorija“ i u Admin → Istorija emitovanja.
5. LIVE indikator je uključen samo kada streaming server stvarno odgovara da je izvor aktivan.

Broj slušalaca se čita iz metapodataka (Icecast/SHOUTcast) i prikazuje u kontrolnoj tabli; javno samo ako je uključeno *Prikaži broj slušalaca javno*.

## Sledeća pesma

Streaming metapodaci ne sadrže sledeću pesmu, zato postoje dva izvora:

**A) Plejlista (automation modul)** – Admin → Plejliste: napravite plejlistu, dodajte pesme iz arhive redosledom emitovanja, pa je u *Admin → Streaming* izaberite kao **Aktivnu plejlistu** (izvor „Aktivna plejlista“). Kada trenutna pesma odgovara nekoj stavci plejliste, kao sledeća se prikazuje naredna stavka.

**C) Generisani raspored (Radio Automation, 1.5)** – izvor „Generisani raspored“ uzima sledeću pesmu iz rasporeda koji pravi modul Radio Automation (vidi USER-GUIDE). Softver za emitovanje može ceo raspored čitati preko `GET /api/v1/automation/schedule` istim automation tokenom.

**B) Automation API** – softver za emitovanje (RadioDJ, PlayIt Live, mAirList, SAM Broadcaster, AzuraCast webhook…) šalje podatke pri svakoj promeni pesme:

```
POST https://vas-domen/api/v1/automation/now-playing
Authorization: Bearer <AUTOMATION_TOKEN>
Content-Type: application/json

{"artist": "Bijelo Dugme", "title": "Đurđevdan", "next_artist": "Riblja Čorba", "next_title": "Lutka sa naslovne strane"}
```

Dozvoljeno je i `{"raw": "Izvođač - Pesma"}`, kao i slanje tokena poljem `token` (za softver koji ne podržava zaglavlja). Token se generiše dugmetom *Admin → Streaming → „Generiši novi token“* i prikazuje **samo jednom** (u bazi se čuva samo heš).

Primer (curl): `curl -X POST -H "Authorization: Bearer TOKEN" -d "artist=Azra&title=Balkan" https://vas-domen/api/v1/automation/now-playing`

## Player – ponašanje

- Play/Pause, jačina zvuka, mute (pamti se u pregledaču), VU metri i equalizer animacija (vizuelni efekat, aktivan samo dok zvuk svira).
- Automatsko ponovno povezivanje posle prekida (razmak između pokušaja raste od 2 do 30 sekundi), naizmenično sa rezervnim streamom.
- Mini player ostaje aktivan tokom navigacije po sajtu (stranice se učitavaju bez prekidanja zvuka).
- Media Session API: naziv pesme i kontrole na zaključanom ekranu telefona i slušanje u pozadini, gde OS i pregledač to dozvoljavaju (iOS Safari ograničava pozadinsku reprodukciju u nekim režimima).

## Provider Manager (2.3)

*Admin → Streaming provajderi → Provider Manager.* Uvek je aktivan tačno jedan provajder:

| Provajder | Želje | Biblioteka | Sledeća stavka |
|---|---|---|---|
| Nije izabran | urednik ručno | – | – |
| AzuraCast | AzuraCast API (`/request`) | sinhronizacija medija i plejlista | AutoDJ (AzuraCast) |
| SHOUTcast / Icecast + playout | pull API ili Liquidsoap | putanje se upisuju ručno ili CSV-om | Liquidsoap endpoint / pull API |

Failover (automatski prelazak na rezervnog provajdera) još nije implementiran – označen je kao „Uskoro“.

### AzuraCast

1. Unesite URL servera (HTTPS), ID stanice i API ključ (AzuraCast → Moj nalog → API ključevi).
2. **Sinhronizuj medije i plejliste** čita `/api/station/{id}/files`, `/playlists`, `/api/station/{id}` i `/api/nowplaying/{id}`.
   - Pesma se povezuje po AzuraCast ID-ju (`unique_id`), pa po putanji, pa po izvođaču i nazivu.
   - Povezane pesme: audio „Dostupan na serveru“, status „Sinhronizovano“, upisuje se AzuraCast ID, putanja i trajanje (ako nedostaje).
   - Pesme sa ID-jem ili putanjom koje nisu nađene: „Nedostaje na serveru“ / „Greška“.
   - Fajlovi kojih nema u biblioteci se samo broje i prikazuju primeri – nove pesme se ne prave automatski.
   - Izmena sinhronizovane pesme u adminu menja status u „Izmenjeno posle sinhronizacije“.

### SHOUTcast / Icecast + Liquidsoap

Liquidsoap pita sajt za sledeću stavku (automation token iz istog ekrana):

```liquidsoap
def exyu_next() =
  uri = string.trim(http.get(headers=[("Authorization", "Bearer TOKEN")], "https://vas-sajt/api/v1/automation/liquidsoap/next"))
  if uri == "" then null() else request.create(uri) end
end
exyu = request.dynamic(exyu_next)
radio = fallback([exyu, playlist("/var/music")])
```

Odgovor je `annotate:title="…",artist="…",exyu_code="EXYU-TRACK-000123":/var/music/putanja.mp3`:
1. odobrena želja iz reda (označava se kao ubačena), zatim
2. sledeća stavka generisanog rasporeda (pesma, džingl ili ID), ili
3. prazan odgovor (HTTP 204) – Liquidsoap pušta svoju rezervnu plejlistu.

Neispravan token vraća `401`. Ispravan token dok je aktivan drugi provajder vraća `409` sa objašnjenjem (od 2.5.3).

**Bezbednost testa veze i metapodataka** (od 2.5.3): dozvoljeni su samo `http://` i `https://` URL-ovi. Adrese na istom serveru ili u lokalnoj mreži (127.0.0.1, 10.x, 192.168.x) su dozvoljene, jer stream server često radi tu. Link-local adrese (169.254.x.x, gde su metadata servisi cloud servera), `0.0.0.0` i multicast se odbijaju. Preusmerenja se ne prate: unesite konačnu adresu.

Vraćaju se samo stavke sa upisanom putanjom fajla. „Folder sa muzikom“ se dodaje ispred relativnih putanja. Drugi playout softver (RadioBOSS, mAirList…) koristi pull API (`/api/v1/automation/requests`, `/ack`, `/schedule`).

## Slanje muzičkih želja streaming sistemu

Podešava se u **Streaming → Slanje muzičkih želja**. Odobrene želje šalje isključivo Music Request Scheduler (cron), i to samo za pesme iz arhive sa odobrenim pravima za emitovanje. AI agent nikada ne kontroliše zvuk niti zaobilazi streaming sistem. Dok veza nije podešena, status je **Not Connected**: želje čekaju u redu (*AI agenti → Red želja*), a urednik ih pušta ručno. Detalji su u [AI-AGENTS.md](AI-AGENTS.md#music-request-scheduler-slanje-streaming-sistemu) i [API.md](API.md#red-muzičkih-želja-za-automation-softver-pull-api).

## Analitika slušanosti i Icecast admin API (1.5)

- Broj slušalaca se uzorkuje svakog minuta iz istog izvora kao „Trenutno svira“ (Icecast `status-json.xsl`, Shoutcast, AzuraCast…). Potreban je cron (`* * * * * php artisan schedule:run`). Ručno: `php artisan exyu:listeners`.
- Za države i gradove: u *Broadcast History › Analitika slušanosti* unesite adresu Icecast servera, admin korisnika, lozinku i mount, pa kliknite „Testiraj vezu“. Svakih 5 minuta se čita `/admin/listclients?mount=…`.
- GeoIP: preuzmite **GeoLite2-City.mmdb** (besplatan MaxMind nalog, licenca GeoLite2) i kopirajte u `storage/app/geoip/GeoLite2-City.mmdb`. Bazu osvežavajte jednom mesečno. Nema slanja IP adresa spoljnim servisima.
- IP adrese se koriste samo u memoriji (heš za prepoznavanje iste konekcije) i ne upisuju se u bazu.
- Shoutcast i AzuraCast nemaju podršku za države/gradove u ovoj verziji – broj slušalaca radi, geografska sekcija ostaje „Not Connected“.

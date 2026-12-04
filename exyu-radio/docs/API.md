# API (v1)

Osnova: `https://vas-domen/api/v1`. Odgovori su JSON. API je osnova za buduću mobilnu aplikaciju i spoljne alate.

## Javni (bez autentifikacije)

| Metod | Putanja | Opis |
|---|---|---|
| GET | `/now-playing` | Status streama, `live`, trenutna i sledeća pesma, kvalitet, istorija (podrazumevano 300 zahteva/min po IP, podešava se u *Podešavanja › Bezbednost*; odgovor se kešira na serveru) |
| GET | `/history?limit=20` | Istorija emitovanja (do 100) |
| GET | `/articles?lang=sr&per_page=10` | Objavljeni članci (paginacija, do 50 po strani) |
| GET | `/articles/{id}?lang=en` | Jedan članak sa sadržajem |
| GET | `/chart?period=weekly\|monthly` | Trenutna top lista |
| GET | `/messages` | Poslednjih 30 odobrenih poruka slušalaca |
| GET | `/tracks?q=bajaga&per_page=20` | Pretraga muzičke arhive |
| GET | `/song-of-the-day?lang=sr` | Pesma dana (`data: null` ako za danas nije izabrana; `automatic: true` za automatski izbor). Modul Retro funkcije |
| GET | `/on-this-day?month=12&day=3&lang=en` | Istorijski događaji sa tačnim datumom (podrazumevano današnji). Modul Retro funkcije |
| GET | `/events?from=1970&to=1989&per_page=50` | Objavljeni istorijski događaji sa izvorom. Modul Enciklopedija |

Ograničenje: 120 zahteva/min po IP (osim `/now-playing`). Greške (401, 403, 404, 422, 429) API uvek vraća kao JSON, i kada klijent ne pošalje `Accept: application/json` (od 2.5.3).

**RSS** (od 2.5.3): `GET /feed/sr.xml` i `/feed/en.xml` – RSS 2.0 sa poslednjih 30 objavljenih članaka Magazina na tom jeziku (keš 15 min, osvežava se pri izmeni članka).

Primer `/now-playing` kada stream nije povezan (bez lažnih podataka):

```json
{"configured": false, "live": false, "status": "not_configured", "stream": null, "current": null, "next": null, "listeners": null, "history": [], "updated_at": "…"}
```

## Automation (softver za emitovanje)

`POST /automation/now-playing` sa `Authorization: Bearer <automation token>` – vidi [STREAMING.md](STREAMING.md#sledeća-pesma).

### Red muzičkih želja za automation softver (pull API)

Radi samo kada je u *Streaming → Slanje muzičkih želja* izabran način „Automation softver (pull API)“. Koristi isti automation token. Ograničenje je 60 zahteva u minuti.

`GET /api/v1/automation/requests?limit=5` vraća spremne želje i označava ih kao poslate:

```json
{"ok":true,"items":[{"id":12,"track_id":340,"external_id":"RB-1234","artist":"Idoli","title":"Rusija","album":"Odbrana i poslednji dani",
  "duration_seconds":214,"priority":0,"requested_by":"Ana","dedicated_to":"Marku"}]}
```

`POST /api/v1/automation/requests/{id}/ack` sa telom `{"status":"inserted"}`, `{"status":"played"}` ili `{"status":"failed","message":"…"}` potvrđuje ubacivanje, emitovanje ili grešku. Slušalac vidi status na svojoj stranici za praćenje želje. Neispravan token vraća `401` i beleži se u bezbednosni log.

### Generisani raspored (Radio Automation)

`GET /api/v1/automation/schedule?from=2027-02-01T06:00:00&limit=50` sa automation tokenom (do 500 stavki, 60 zahteva/min). Modul Radio Automation mora biti uključen.

```json
{"ok":true,"from":"2027-02-01T06:00:00+01:00","source":"schedule","items":[{"id":881,"scheduled_at":"2027-02-01T06:00:00+01:00","track_id":340,
  "external_id":"RB-1234","artist":"Idoli","title":"Rusija","album":"Odbrana i poslednji dani","duration":214,"category":"Hitovi 80-ih"}]}
```

`source` je `schedule` (generisani raspored), `fallback` (nema rasporeda – stavke rezervne plejliste, polje `playlist` je njen naziv; bez `scheduled_at`) ili `none` (prazna lista). `duration_estimated: true` znači da pesma nema upisano trajanje.

## Autentifikovani (lični API tokeni)

Token: **Admin → API tokeni** (naziv, ovlašćenja, rok važenja). Token se prikazuje samo jednom; u bazi se čuva heš. Ovlašćenja tokena ne mogu biti veća od dozvola korisnika.

Zaglavlje: `Authorization: Bearer <token>`

| Metod | Putanja | Ovlašćenje | Opis |
|---|---|---|---|
| GET | `/me` | – | Podaci o korisniku i ulogama |
| GET | `/moderation/pending` | `messages.moderate` / `requests.moderate` | Poruke i želje na čekanju |
| POST | `/moderation/{messages\|requests}/{id}` | isto | `{"status": "approved\|rejected\|archived\|pending", "note": "…"}` |

Sve moderacije preko API-ja beleže se u evidenciji moderacije kao i iz admin panela.

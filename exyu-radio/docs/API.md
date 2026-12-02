# API (v1)

Osnova: `https://vas-domen/api/v1`. Odgovori su JSON. API je osnova za buduću mobilnu aplikaciju i spoljne alate.

## Javni (bez autentifikacije)

| Metod | Putanja | Opis |
|---|---|---|
| GET | `/now-playing` | Status streama, `live`, trenutna i sledeća pesma, kvalitet, istorija (30 zahteva/min po IP) |
| GET | `/history?limit=20` | Istorija emitovanja (do 100) |
| GET | `/articles?lang=sr&per_page=10` | Objavljeni članci (paginacija, do 50 po strani) |
| GET | `/articles/{id}?lang=en` | Jedan članak sa sadržajem |
| GET | `/chart?period=weekly\|monthly` | Trenutna top lista |
| GET | `/messages` | Poslednjih 30 odobrenih poruka slušalaca |
| GET | `/tracks?q=bajaga&per_page=20` | Pretraga muzičke arhive |

Ograničenje: 120 zahteva/min po IP (osim `/now-playing`).

Primer `/now-playing` kada stream nije povezan (bez lažnih podataka):

```json
{"configured": false, "live": false, "status": "not_configured", "stream": null, "current": null, "next": null, "listeners": null, "history": [], "updated_at": "…"}
```

## Automation (softver za emitovanje)

`POST /automation/now-playing` sa `Authorization: Bearer <automation token>` – vidi [STREAMING.md](STREAMING.md#sledeća-pesma).

## Autentifikovani (lični API tokeni)

Token: **Admin → API tokeni** (naziv, ovlašćenja, rok važenja). Token se prikazuje samo jednom; u bazi se čuva heš. Ovlašćenja tokena ne mogu biti veća od dozvola korisnika.

Zaglavlje: `Authorization: Bearer <token>`

| Metod | Putanja | Ovlašćenje | Opis |
|---|---|---|---|
| GET | `/me` | – | Podaci o korisniku i ulogama |
| GET | `/moderation/pending` | `messages.moderate` / `requests.moderate` | Poruke i želje na čekanju |
| POST | `/moderation/{messages\|requests}/{id}` | isto | `{"status": "approved\|rejected\|archived\|pending", "note": "…"}` |

Sve moderacije preko API-ja beleže se u evidenciji moderacije kao i iz admin panela.

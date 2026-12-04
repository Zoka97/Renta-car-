# Sedmodnevni test emitovanja (lista za proveru)

Pre puštanja radija u javni rad, sistem treba da radi **7 dana bez prekida** na pravom hostingu i pravom streaming serveru. Ovaj test se ne može izvesti u razvojnom okruženju (nema streaming VPS-a ni pravih slušalaca), pa ga radi vlasnik ili tehničar po ovoj listi. Rezultate upisujte u tabelu na kraju.

## Pre početka (dan 0)

- [ ] Sajt na pravom domenu, HTTPS, `APP_DEBUG=false` (*Admin → Bezbednost*: brza provera zelena).
- [ ] Cron radi svakog minuta (*Monitoring → Cron* zeleno).
- [ ] Streaming server postavljen ([VPS-STREAMING.md](VPS-STREAMING.md)), stream preko HTTPS-a; *Admin → Streaming → Testiraj sada* uspešno.
- [ ] Provider Manager: izabran i testiran provajder (AzuraCast ili SHOUTcast/Icecast + Liquidsoap).
- [ ] Biblioteka: pesme imaju putanje / sinhronizovane su; status prava podešen (pesme sa „Nepoznato“ ne idu u red želja).
- [ ] Generisan raspored emitovanja za naredne dane (ako koristite Radio Automation).
- [ ] Rezervni stream podešen (ako postoji) i AutoDJ / rezervna plejlista na serveru.
- [ ] Spoljni uptime monitor na `https://sajt/up` **i** na adresu streama, obaveštenja na email/telefon.
- [ ] Backup: automatski dnevni, slanje van hostinga uspešno; jedan ručni backup preuzet.
- [ ] SMTP radi (Test email stiže).
- [ ] Zapisano: vreme početka, verzija CMS-a, verzija AzuraCast/Liquidsoap, VPS paket.

## Svakog dana (dani 1–7)

| Provera | Gde | Očekivano |
|---|---|---|
| Stream sluša | Sajt, player (računar + telefon) | Zvuk bez prekida; LIVE samo dok izvor stvarno emituje |
| Trenutno svira | Player, „Trenutno se emituje“ | Naslov se menja sa pesmom (kašnjenje do intervala osvežavanja) |
| Istorija emitovanja | Admin → Istorija emitovanja | Nove pesme, bez rupa dužih od pauza u programu |
| Broj slušalaca | Kontrolna tabla, Analitika slušanosti | Uzorci svakog minuta, brojevi odgovaraju serveru |
| Uptime | Spoljni monitor | Bez prekida (zapisati svaki) |
| Monitoring | Sistem → Monitoring | Sve zeleno; zapisati upozorenja |
| Greške | Sistem → Logovi | Nema novih grešaka 500 (zapisati ako ih ima) |
| Želje | Slanje želje sa sajta → odobrenje → emitovanje | Status prolazi do „Emitovano“; vreme od odobrenja do emitovanja |
| Backup | Backup i restore | Noćni backup uspeo i poslat van hostinga |
| Resursi VPS-a | `htop`, `df -h`, panel provajdera | CPU < 70 %, RAM bez swap-a, disk sa rezervom, saobraćaj u okviru paketa |
| Resursi hostinga | cPanel → Resource Usage | Bez prekoračenja (CPU, procesi, I/O) |
| Brzina sajta | PageSpeed Insights ili *Monitoring → Performanse* | Bez pogoršanja tokom nedelje |

## Posebni testovi (bar jednom tokom nedelje)

- [ ] **Restart streaming servera** (`reboot` VPS-a): emitovanje se samo vraća; sajt u međuvremenu prikazuje OFF AIR, a ne lažni LIVE.
- [ ] **Prekid izvora** (zaustavite Liquidsoap/AutoDJ na 2–3 minuta): player prelazi na rezervni stream ili OFF AIR; posle vraćanja sam nastavlja.
- [ ] **Vršno opterećenje**: najavite emisiju i pratite broj slušalaca i resurse u tom terminu.
- [ ] **Noć**: program teče bez urednika (raspored/AutoDJ), želje ne idu mimo pravila.
- [ ] **Mobilni uređaji**: Android (Chrome) i iOS (Safari), zaključan ekran, prelazak Wi-Fi ↔ mobilni internet.
- [ ] **Probno vraćanje backupa** na test instalaciji ([BACKUP-RESTORE.md](BACKUP-RESTORE.md)).
- [ ] **AI agenti** (ako se koriste): AI novinar piše nacrte u zadatim terminima; troškovi u okviru budžeta; kill switch zaustavlja sve.

## Kriterijumi za uspeh

- Dostupnost streama ≥ 99,5 % (ukupno najviše ~50 minuta prekida za 7 dana), bez prekida dužeg od 5 minuta koji nije planiran.
- Dostupnost sajta ≥ 99,9 %.
- Nijedan backup nije propao; probno vraćanje uspelo.
- Nema neobjašnjenih grešaka 500.
- „Trenutno svira“ i istorija odgovaraju onome što se stvarno čuje.
- Resursi VPS-a i hostinga sa rezervom za vršno opterećenje.

Ako kriterijum nije ispunjen: otkloniti uzrok i **ponoviti test od početka**.

## Dnevnik testa

| Dan | Datum | Prekidi streama (vreme, trajanje, uzrok) | Prekidi sajta | Greške / upozorenja | Backup | Slušaoci (vrh) | Potpis |
|---|---|---|---|---|---|---|---|
| 1 | | | | | | | |
| 2 | | | | | | | |
| 3 | | | | | | | |
| 4 | | | | | | | |
| 5 | | | | | | | |
| 6 | | | | | | | |
| 7 | | | | | | | |

Zaključak: ☐ Spremno za javni rad ☐ Ponoviti test posle ispravki

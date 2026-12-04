# Backup i restore

## Šta sadrži backup

ZIP arhiva u `storage/app/backups/` (folder nije dostupan sa weba):

- `manifest.json` – verzija sistema, datum, broj redova po tabeli
- `database/<tabela>.json` – svi podaci (prenosivo između servera i verzija)
- `database.sql` – klasičan MySQL dump (za ručni uvoz kroz phpMyAdmin)
- `uploads/…` – svi medijski fajlovi (samo kod tipa „Baza + mediji“)

Ne sadrži: `.env` (lozinke baze i `APP_KEY`), sesije, keš. **`.env` sačuvajte posebno** (npr. u password manager-u) – bez `APP_KEY` se ne mogu dešifrovati 2FA tajne i sačuvane lozinke servisa.

## Automatski backup

*Globalna podešavanja → Backup*:

| Podešavanje | Vrednosti |
|---|---|
| Automatski backup | isključen / svaki dan u 03:30 / ponedeljkom u 03:30 |
| Tip | baza + mediji / samo baza |
| Broj čuvanih fajlova | stariji se automatski brišu (lokalno) |
| Backup van hostinga | FTP/FTPS ili SFTP: server, port, korisnik, lozinka (šifrovano), folder |

Zahteva cron (vidi [INSTALL-cPanel.md](INSTALL-cPanel.md#6-cron-obavezno)). Iz komandne linije: `php artisan exyu:backup --type=full --offsite`.

## Backup van primarnog hostinga

Kada je podešen FTP/SFTP, svaki novi backup se automatski šalje na udaljeni server; status („poslato“/„greška“) vidi se u listi. *Admin → Backup i restore → Testiraj vezu sa udaljenim serverom* upisuje i briše probni fajl. Preporuka: poseban FTP nalog sa pristupom samo jednom folderu, na drugom provajderu (npr. storage box). Rotacija starih kopija na udaljenom serveru se ne radi automatski – podesite je kod provajdera ili povremeno obrišite stare fajlove.

## Ručni backup i preuzimanje

*Admin → Backup i restore → Kreiraj backup sada*, zatim **Preuzmi**. Svako preuzimanje se beleži u bezbednosni log.

## Vraćanje (restore)

1. *Admin → Backup i restore* → kod željenog backupa **Vrati**, ili **Vrati iz fajla** (otpremanje ZIP-a sa računara – limit zavisi od PHP `upload_max_filesize`).
2. Unesite svoju lozinku i potvrdite.
3. Sistem: proverava da je arhiva ExYu Radio backup → **automatski pravi sigurnosnu kopiju trenutne baze** → zamenjuje podatke iz arhive → po izboru vraća medijske fajlove (samo slike i PDF; izvršni fajlovi se nikada ne raspakuju) → briše keš → odjavljuje vas.
4. Prijavite se ponovo (nalozi i lozinke su oni iz backupa).

Ako nešto pođe naopako, vratite sigurnosnu kopiju napravljenu u koraku 3 (napomena „Automatski pre vraćanja …“).

### Prelazak na novi hosting (drugi server)

1. Na starom serveru: napravite backup „Baza + mediji“ i preuzmite ga. Sačuvajte `APP_KEY` iz `.env`.
2. Ako je ovo **vlasnička** instalacija (izdaje licence): *Licensing Manager → Preuzmi ključ izdavača* (ili `php artisan exyu:license-issuer-export fajl`). Ključ za potpisivanje licenci se namerno **ne nalazi u backupu**.
3. Na novom serveru instalirajte sistem kroz `/install` (ista ili novija verzija).
4. U `.env` novog servera zamenite `APP_KEY` starim, pa `php artisan config:clear` (ili *Admin → Sistem → Obriši keš*).
5. *Admin → Backup i restore → Vrati iz fajla*.
6. Vlasnička instalacija: `php artisan exyu:license-issuer-import fajl`; adresa licencnog servera (domen) mora ostati ista. Kupac: licenca je vezana za domen – kod promene domena prenesite licencu ([LICENSING.md](LICENSING.md)).
7. Prijavite se nalogom iz backupa (lozinka i 2FA kao na starom serveru) i proverite stranice, slike, cron i stream.

**Provera ključa (od 2.5.0).** Backup pamti otisak `APP_KEY`-a (ne sam ključ). Ako se ključ novog servera razlikuje, vraćanje se zaustavlja sa uputstvom. Ako stari ključ nije sačuvan, uključite „Vrati i ako je backup sa drugim APP_KEY“: podaci se vraćaju, 2FA svih naloga se resetuje (podešava se ponovo pri prijavi), a šifrovana podešavanja (SMTP i FTP lozinke, API ključevi, Google veza) treba ponovo uneti.

## Test vraćanja na drugoj instalaciji (2.5.0)

Urađen u razvojnom okruženju, verzija 2.4.1:

| Korak | Rezultat |
|---|---|
| Instalacija A (radna, 100 tabela, 603 reda, članci, pesme, slike) → backup „Baza + mediji“ | ✅ |
| Nova instalacija B iz instalacionog paketa, druga baza, drugi `APP_KEY` → vraćanje backupa A | ⚠️ Admin panel je padao (500) zbog 2FA tajni šifrovanih ključem A → **ispravljeno** provera ključa i reset 2FA (vidi gore) |
| B sa `APP_KEY` iz A → vraćanje | ✅ Isti broj redova u svim tabelama (razlike samo očekivane: jedno novo obaveštenje i lokalna lista backupa); identični kontrolni zbirovi za korisnike, članke, pesme, podešavanja i medije; slika identična (MD5) |
| Prijava na B nalogom iz A (lozinka + 2FA iz A) | ✅ Admin, `/sr` i Magazin rade |
| Vlasnička instalacija na B | ⚠️ Traži licencu dok se ne prenese ključ izdavača – očekivano, sada opisano u koraku 2 i 6 |
| Forma „Vrati iz fajla“ | ⚠️ Dijalog potvrde se nije prikazivao (polje `confirm` zaklanjalo je funkciju) → **ispravljeno** |

Preporuka: posle svakog većeg ažuriranja ponovite probno vraćanje na test instalaciji ([STAGING.md](STAGING.md)).

### Ručno vraćanje bez admin panela

phpMyAdmin → izaberite bazu → *Import* → `database.sql` iz ZIP-a; folder `uploads/` kopirajte u `public/uploads/`.

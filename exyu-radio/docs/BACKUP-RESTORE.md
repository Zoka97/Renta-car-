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

### Prelazak na novi hosting

1. Na starom: napravite backup „Baza + mediji“ i preuzmite ga; sačuvajte `APP_KEY` iz `.env`.
2. Na novom: instalirajte sistem kroz `/install` (ista ili novija verzija).
3. U `.env` novog servera zamenite `APP_KEY` starim (da bi 2FA i šifrovana podešavanja radila).
4. *Admin → Backup i restore → Vrati iz fajla*.

### Ručno vraćanje bez admin panela

phpMyAdmin → izaberite bazu → *Import* → `database.sql` iz ZIP-a; folder `uploads/` kopirajte u `public/uploads/`.

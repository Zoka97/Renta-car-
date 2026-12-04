# Ažuriranje CMS-a

## Postupak (Admin → Sistem i ažuriranja)

1. Napravite pun backup (*Backup i restore*) i preuzmite ga.
2. *Sistem i ažuriranja → Ažuriranje CMS-a*: otpremite `exyu-radio-update-X.Y.Z.zip`, unesite lozinku, potvrdite.
3. Sistem:
   - proverava da je paket ispravan i **noviji** od instalirane verzije (i da je ispunjena minimalna verzija ako je paket zahteva),
   - automatski pravi backup baze,
   - zamenjuje fajlove aplikacije – **nikada ne dira** `.env`, `storage/`, `public/uploads/` i `public/.htaccess.custom`,
   - iz `vendor/` uklanja fajlove koje nova verzija više ne isporučuje (od 2.5.4; samo kada paket sadrži ceo `vendor/`),
   - izvršava nove migracije baze i briše keš, uključujući keš otkrivenih paketa (`bootstrap/cache/packages.php`, `services.php`).
4. Verzija i neizvršene migracije vide se na istoj stranici. Akcija se beleži u bezbednosni log.

Pristup imaju samo korisnici sa dozvolom „Ažuriranje sistema“ (podrazumevano samo Super Admin).

Paketi se ne preuzimaju automatski sa interneta – sistem ne zavisi od spoljnog servera za ažuriranja; paket otpremate sami.

## Ažuriranje na 2.1 (licenciranje)

- Najstariji aktivni Super Admin postaje vlasnik sistema (promena: `php artisan exyu:owner email`).
- Posle ažuriranja administracija je ograničena dok se ne podesi licenca:
  - **Vaša (vlasnička) instalacija**: *Licenca → Upravljanje licencama → Pokreni Licensing Manager*. Odmah zatim preuzmite ključ izdavača.
  - **Instalacija kupca**: *Licenca* → unos ključa.
- Ažuriranje odbija paket sa drugim licencnim serverom od onog kome instalacija veruje – [LICENSING.md](LICENSING.md).

## Ažuriranje sa 1.x na 2.0

- Paket za ažuriranje 2.0.0 zahteva najmanje verziju 1.7.0. Sa starijih verzija prvo primenite 1.7.0 (ili koristite ručno ažuriranje ispod – sve migracije se izvršavaju redom).
- Nove tabele: `monitor_checks`. Nova dozvola `monitoring.view` dodeljuje se Super Admin-u i Administratoru.
- Modul **Monitoring** je uključen; cron sada pokreće i `exyu:monitor` svakih 5 minuta (bez izmene cron komande).
- `public/.htaccess` ima nova pravila keširanja i CORS zaglavlje za CSS/JS/fontove. Ako ste ga menjali, svoje izmene držite u `public/.htaccess.custom`.
- Posle ažuriranja: *Sistem → Monitoring → Proveri sada*, zatim *Performanse → Optimizuj*.
- Ako koristite CDN: uradite *purge* na CDN-u – dok to ne uradite, sajt automatski koristi lokalne fajlove.

**Poznat problem u verzijama 1.x (ispravljen u 2.0):** ako isti MySQL korisnik ima pristup i drugim bazama (čest slučaj na cPanel-u – npr. staging baza), automatski backup pre ažuriranja ne uspe porukom *„Base table or view not found … Table 'baza.ime_tabele' doesn't exist“*. Ažuriranje se tada prekida **pre bilo kakve izmene** (sajt radi kao pre). Rešenje – jedno od dva:
1. privremeno (cPanel → MySQL Databases) uklonite korisniku pristup drugim bazama, ažurirajte, pa vratite pristup; ili
2. uradite ručno ažuriranje (ispod), posle ručnog backup-a.

Od 2.0 backup uzima samo tabele baze sajta.

Najpre isprobajte ažuriranje na staging kopiji – [STAGING.md](STAGING.md).

## Ručno ažuriranje (FTP/SSH)

1. Backup.
2. Raspakujte instalacioni ZIP nove verzije preko postojećih fajlova, **osim** `.env`, `storage/` i `public/uploads/`. Folder `vendor/` prethodno **obrišite** i zamenite novim, jer bi zaostali fajlovi starih verzija paketa (npr. Livewire 3 → 4 u 2.5.4) mogli da izazovu grešku. Obrišite i `bootstrap/cache/packages.php` i `bootstrap/cache/services.php`. Primer za VPS (rsync): [INSTALL-VPS.md](INSTALL-VPS.md#8-ažuriranje).
3. `php artisan migrate --force && php artisan optimize:clear` (ili *Sistem → Izvrši migracije / Obriši keš*), zatim po želji `php artisan optimize` (*Performanse → Optimizuj*).

## Pravljenje paketa (za programera)

```bash
# 1. povećajte 'version' u config/exyu.php i opišite izmene u CHANGELOG.md
# 2. commit, pa:
build/release.sh            # ili: build/release.sh 1.0.0   (minimalna verzija za update)
```

Rezultat u `dist/`: instalacioni ZIP (sa `vendor/` i izgrađenim CSS/JS), paket za ažuriranje (`exyu-update.json` + `files/`) i `SHA256SUMS`.

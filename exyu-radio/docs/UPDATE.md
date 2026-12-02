# Ažuriranje CMS-a

## Postupak (Admin → Sistem i ažuriranja)

1. Napravite pun backup (*Backup i restore*) i preuzmite ga.
2. *Sistem i ažuriranja → Ažuriranje CMS-a*: otpremite `exyu-radio-update-X.Y.Z.zip`, unesite lozinku, potvrdite.
3. Sistem:
   - proverava da je paket ispravan i **noviji** od instalirane verzije (i da je ispunjena minimalna verzija ako je paket zahteva),
   - automatski pravi backup baze,
   - zamenjuje fajlove aplikacije – **nikada ne dira** `.env`, `storage/`, `public/uploads/`, `bootstrap/cache/` i `public/.htaccess.custom`,
   - izvršava nove migracije baze i briše keš.
4. Verzija i neizvršene migracije vide se na istoj stranici. Akcija se beleži u bezbednosni log.

Pristup imaju samo korisnici sa dozvolom „Ažuriranje sistema“ (podrazumevano samo Super Admin).

Paketi se ne preuzimaju automatski sa interneta – sistem ne zavisi od spoljnog servera za ažuriranja; paket otpremate sami.

## Ručno ažuriranje (FTP/SSH)

1. Backup.
2. Raspakujte instalacioni ZIP nove verzije preko postojećih fajlova, **osim** `.env`, `storage/` i `public/uploads/`.
3. `php artisan migrate --force && php artisan optimize:clear` (ili *Sistem → Izvrši migracije / Obriši keš*).

## Pravljenje paketa (za programera)

```bash
# 1. povećajte 'version' u config/exyu.php i opišite izmene u CHANGELOG.md
# 2. commit, pa:
build/release.sh            # ili: build/release.sh 1.0.0   (minimalna verzija za update)
```

Rezultat u `dist/`: instalacioni ZIP (sa `vendor/` i izgrađenim CSS/JS), paket za ažuriranje (`exyu-update.json` + `files/`) i `SHA256SUMS`.

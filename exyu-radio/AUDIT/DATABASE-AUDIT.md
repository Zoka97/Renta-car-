# EXYU Radio – Audit baze podataka

Verzija 2.5.0 · 2026-12-04 · MariaDB 10.11 (staging baza dobijena čistom instalacijom i restore-om backup-a).

## Struktura

| Provera | Rezultat | Status |
|---|---|---|
| Broj tabela | 106 | — |
| Engine | sve InnoDB | PASS |
| Kodiranje | sve `utf8mb4` / `utf8mb4_unicode_ci` (ćirilica, latinica, emoji) | PASS |
| Primarni ključ | sve tabele ga imaju | PASS |
| Strani ključevi | 118 (39 CASCADE, 79 SET NULL) | PASS |
| Migracije | `php artisan migrate` na praznoj bazi bez grešaka; instaler i restore rade | PASS |
| Indeksi | nedostaje 7 (vidi dole) | PARTIAL |

## Indeksi koji nedostaju (BUG-10, P3)
Kolone koje se koriste za pretragu ili povezivanje, a nemaju indeks:
- `tracks.external_id` (sinhronizacija sa AzuraCast-om)
- `jingles.external_id`
- `request_queue.external_id`
- `licenses.installation_id`
- `license_activations.installation_id`
- `license_events.installation_id`
- `newsletter_campaigns.last_subscriber_id`

Popravka: jedna nova migracija sa `->index()`. Ne menja postojeće podatke.

## Integritet i brisanje
- **Izvođač:** brisanje je blokirano ako izvođač ima pesme. PASS.
- **Članci:** soft delete. PASS.
- **Pesma:** brisanje je trajno. Kaskadno briše glasove, „pesmu dana“, stavke plejlista, red želja i omiljene slušalaca. Nema koša za smeće (BUG-16, P3).
- **Festival:** brisanje kaskadno briše izdanja i nastupe.
- **Medij:** brisanje kaskadno briše stavke arhive i galerija.
- Preporuka: za pesme i festivale uvesti soft delete ili ekran za potvrdu koji prikazuje šta će sve biti obrisano.

## Kvalitet podataka
- **Istorija emitovanja:** naslovi sa dijakritikom iz Icecast-a upisuju se pokvareni (mojibake ili HTML entiteti), bez `track_id` (BUG-03). Posle popravke parsera preporučuje se jednokratna skripta koja ispravlja postojeće zapise (uz backup).
- **Muzičke želje:** status `approved` bez stavke u `request_queue`, kada se odobrava bez AI-ja (BUG-07).

## Backup i restore
- PASS: backup iz UI-ja (baza + uploads).
- PASS: restore iz UI-ja:
  - odbija backup sa drugim `APP_KEY` dok se izričito ne potvrdi;
  - pre restore-a pravi sigurnosni snapshot;
  - vraćeno je 98 tabela.
- PARTIAL: zapis `backup_restored` u bezbednosnom logu se gubi (BUG-08).
- Preporuka:
  - dnevni automatski backup van servera (S3, Backblaze ili drugi server);
  - mesečni probni restore na stagingu.

## Performanse upita
Sa 20.000 pesama i 100.000 zapisa istorije, sve stranice odgovaraju za ≤ 466 ms (vidi PERFORMANCE-AUDIT).

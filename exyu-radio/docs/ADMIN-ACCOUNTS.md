# Administratorski nalozi, uloge i 2FA

## Kreiranje prvog administratora

- **Čarobnjak** (`/install`, korak 4) kreira glavnog Super Admin naloga.
- **SSH / cPanel Terminal** (ako je čarobnjak već završen):

```bash
php artisan exyu:create-admin admin@example.com --name="Ime Prezime"            # Super Admin
php artisan exyu:create-admin urednik@example.com --name="Urednik" --role=editor
```

Lozinka se unosi skriveno; mora imati najmanje 12 znakova, velika i mala slova i broj.

## Vlasnik sistema

Jedan Super Admin nalog je **vlasnik sistema** (oznaka „Vlasnik“ u listi korisnika):

- Postaje to prvi administrator iz instalacionog čarobnjaka. Na postojećim instalacijama to je najstariji aktivni Super Admin (pri ažuriranju na 2.1). Vlasnik se menja komandom na serveru `php artisan exyu:owner email@adresa`.
- Samo vlasnik upravlja licencama (*Upravljanje licencama*) i može da prenese vlasništvo (*Korisnici → nalog drugog Super Admina → Prenos vlasništva*, uz lozinku). Vlasništvo se prenosi samo na aktivan Super Admin nalog sa uključenom 2FA.
- Nijedan drugi administrator, ni drugi Super Admin, ne može da menja, deaktivira, obriše ili degradira vlasnički nalog niti da mu resetuje 2FA. 2FA vlasnika se resetuje samo na serveru (`php artisan exyu:reset-2fa email`).
- Vlasnik ne može ukloniti sopstvenu ulogu Super Admin, a dvofaktorska autentifikacija mu je obavezna kao i svim administratorima.
- Email vlasnika se zadaje pri instalaciji; nije upisan u izvorni kod.

## Ostali korisnici

**Admin → Korisnici → Novi korisnik**: ime, email, lozinka, uloga, aktivan/neaktivan, kratka biografija i avatar (prikazuju se uz članke autora).

Zaštite: Super Admin nalog može kreirati/menjati samo Super Admin; poslednji aktivni Super Admin ne može biti obrisan, deaktiviran ni degradiran; korisnik ne može obrisati sam sebe.

## Uloge

| Uloga | Namena (podrazumevane dozvole) |
|---|---|
| **Super Admin** | Sve, uključujući uloge/dozvole, ažuriranje sistema i HTML reklame |
| **Administrator** | Sve osim uređivanja uloga, ažuriranja sistema i HTML/skript reklama |
| **Editor** | Stranice, članci (objavljivanje), kategorije/tagovi, zanimljivosti, mediji, galerije, muzička arhiva |
| **Moderator** | Poruke slušalaca, muzičke želje, kontakt poruke |
| **Advertising Manager** | Oglašivači, kampanje, pozicije, izveštaji (CTR) |
| **SEO Manager** | SEO metapodaci, SEO podešavanja, redirect manager, 404 nadzor |

Dozvole su granularne (35+ dozvola u grupama sadržaj, mediji, struktura, slušaoci, muzika, reklame, SEO, sistem). **Admin → Uloge i dozvole** omogućava izmenu dozvola postojećih uloga i kreiranje novih (npr. „Autor“ sa dozvolom samo za sopstvene članke, bez objavljivanja – takav korisnik može samo da pravi nacrte).

Posle ažuriranja koje donosi nove dozvole: `php artisan exyu:sync-permissions` (izvršava se i automatski kroz seeder pri instalaciji).

## Dvofaktorska autentifikacija (2FA)

- Obavezna za sve administratorske uloge (podešavanje: *Globalna podešavanja → Bezbednost → Obavezna 2FA*; preporuka: uvek uključeno).
- Pri prvoj prijavi korisnik skenira QR kod aplikacijom (Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden…) i potvrđuje 6-cifreni kod.
- Dobija **8 rezervnih kodova** (format `XXXXX-XXXXX`), svaki se može upotrebiti jednom umesto koda iz aplikacije. Nove kodove generiše u *Moj profil → Dvofaktorska autentifikacija*.

## Oporavak naloga

| Situacija | Rešenje |
|---|---|
| Zaboravljena lozinka | „Zaboravili ste lozinku?“ na `/admin/login` (potreban ispravan SMTP). |
| Izgubljen telefon (2FA) | Rezervni kod; ili drugi administrator: *Korisnici → Resetuj 2FA*; ili SSH: `php artisan exyu:reset-2fa email@primer.com` |
| Nema pristupa uopšte (SSH) | `php artisan exyu:reset-password email@primer.com` i po potrebi `exyu:reset-2fa` |
| Blokirana IP adresa | Drugi administrator: *Bezbednost → Blokirane IP adrese → Ukloni*; ili SQL: `DELETE FROM blocked_ips WHERE ip='x.x.x.x';` |

Svaka prijava, neuspela prijava, 2FA greška, reset i blokada beleže se u **Admin → Bezbednost**.

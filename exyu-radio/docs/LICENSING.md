# Licenciranje ExYu Radio CMS-a

CMS ima sopstveni sistem licenci. Svaka instalacija radi uz važeći licencni ključ, a vlasnik sistema izdaje i kontroliše licence u modulu **Upravljanje licencama** (Licensing Manager).

## Kako radi

```
Instalacija kupca                                  Vlasnikova instalacija (licencni server)
───────────────────                                ─────────────────────────────────────────
Admin → Licenca → ključ  ── HTTPS POST /api/license/activate ──▶  provera ključa, domena, instalacije
                         ◀── odgovor potpisan Ed25519 ───────────  (privatni ključ izdavača)
provera potpisa javnim ključem ugrađenim u paket
cron jednom dnevno: /api/license/check
```

- **Ključ** ima oblik `EXYU-2027-XXXX-XXXX-XXXX`: 11 slučajnih znakova iz azbuke bez dvosmislenih znakova (0/O, 1/I/L) i kontrolni znak. Pogrešno prepisan ključ se odbija odmah. Svaki ključ je jedinstven.
- **Potpisani odgovori**: licencni server potpisuje svaki odgovor (Ed25519). Instalacija prihvata samo odgovore potpisane ključem čiji je javni deo ugrađen u njen instalacioni paket (`config/licensing.php`). Adresa servera i javni ključ se namerno **ne čitaju iz `.env`**, jer bi instalacija tada sama birala kome veruje.
- **Provera je na serveru**: ključ se nikad ne šalje u pregledač, osim vlasniku u Licensing Manageru. Na instalaciji se čuva šifrovano (APP_KEY). Na licencnom serveru se čuva šifrovan ključem izdavača, uz heš za pretragu.
- **HTTPS**: instalacija odbija licencni server koji nije `https://`. Licencni API odbija zahteve koji ne stižu preko HTTPS-a.
- **Offline period**: svaki odgovor važi 14 dana (`grace_days` u `config/licensing.php`). Ako server nije dostupan, sistem radi normalno. Posle 2 dana bez veze pojavljuje se upozorenje sa brojem preostalih dana, a posle 14 dana admin se ograničava.
- **Bez važeće licence** javni sajt i emitovanje rade normalno. Administracija je ograničena na ekran *Licenca*, profil i 2FA, backup i pomoć. Administratori dobijaju kritično obaveštenje „Licenca“.
- **Zaštita od pogađanja**: najviše 20 zahteva u minutu po IP adresi. Posle 10 pogrešnih ključeva IP adresa se blokira na sat vremena. Svaki pokušaj se beleži (*Istorija i pokušaji*), sa hešom IP adrese.

## Vezivanje licence

| Podešavanje | Značenje |
|---|---|
| Domen (opciono) | Licenca važi samo na tom domenu i njegovim poddomenima (`www`, staging kopija `test.domen`). |
| Instalacija | Određuje se pri prvoj aktivaciji (ID instalacije). Aktivacija sa druge instalacije se odbija, osim ako vlasnik odobri prenos. |
| Važi od / do | Datum početka i isteka; „neograničeno“ je bez isteka. |

## Upravljanje licencama (samo vlasnik)

*Sistem → Licenca → Upravljanje licencama*

- **Pokreni Licensing Manager**: jednom, na vlasnikovoj instalaciji. Pravi par ključeva izdavača u `storage/app/licensing/issuer.key`. Ova instalacija postaje licencni server i njoj samoj licenca ne treba.
- **Nova licenca**: kupac, email, domen, datum početka, trajanje (1–36 meseci, neograničeno ili do datuma), napomena. Ključ se prikazuje jednom; kasnije ga prikazuje dugme *Prikaži ključ* uz potvrdu lozinke (i to se beleži).
- **Liste**: aktivne, istekle, deaktivirane i opozvane; pretraga po kupcu, domenu ili poslednja 4 znaka ključa.
- **Radnje**:
  - *deaktiviraj* i *ponovo aktiviraj* (privremeno);
  - *opozovi* (trajno, uz lozinku);
  - *odobri prenos* (sledeća aktivacija sa nove instalacije preuzima licencu, a stara prestaje da važi);
  - *oslobodi instalaciju*;
  - izmena domena i datuma.

  Instalacija vidi promenu pri sledećoj proveri, najkasnije za 24 h. Kupac može odmah da je preuzme dugmetom *Proveri sada*.
- **Istorija i pokušaji**: izdavanja, aktivacije, provere, odbijanja, prenosi, opozivi, prikazi ključa, pogađanja i blokade.

## Paketi za kupce

Paket mora imati ugrađenu adresu licencnog servera i javni ključ izdavača. Oba su prikazana u Licensing Manageru.

```bash
EXYU_LICENSE_SERVER=https://vas-domen.rs \
EXYU_LICENSE_PUBLIC_KEY='…javni ključ…' \
build/release.sh 2.0.0
```

- Paket napravljen bez ovih vrednosti je **vlasnička verzija**. Ona ne traži licencu, ali omogućava pokretanje Licensing Managera. Ne dajte je kupcima.
- Ažuriranje kroz admin odbija paket koji ima drugi (ili nikakav) licencni server od onog kome instalacija veruje.
- Paketi sa ugrađenim ključem rade i na vlasnikovoj instalaciji: ona prepoznaje svoj ključ i ostaje izdavač. Zato je dobro da i za svoj sajt, posle pokretanja Licensing Managera, koristite pakete sa ugrađenim ključem.

## Aktivacija kod kupca

1. Instalacija paketa (čarobnjak).
2. Prijava → *Licenca* → unos ključa → *Aktiviraj*.
3. Seljenje na drugi server: *Licenca → Ukloni licencu sa ove instalacije* (uz lozinku), pa aktivacija na novom serveru. Ako stari server više ne postoji, vlasnik u Licensing Manageru klikne *Oslobodi instalaciju* ili *Odobri prenos*.
4. Vraćanje backup-a na novi domen: ako je licenca vezana za domen, vlasnik menja domen u licenci.

## Oporavak licencnog servera (kvar ili seljenje)

Potrebno je dvoje: **backup baze** (licence, aktivacije, istorija) i **ključ izdavača**.

1. Odmah po pokretanju Licensing Managera preuzmite ključ izdavača (*Preuzmi ključ izdavača*, uz lozinku) ili ga sačuvajte komandom `php artisan exyu:license-issuer-export /putanja/fajl.txt`. Čuvajte ga van servera, npr. u menadžeru lozinki. **Ko ima ovaj fajl može izdavati licence.**
2. Na novom serveru: instalacija → vraćanje backup-a → `php artisan exyu:license-issuer-import /putanja/fajl.txt`.
3. Adresa licencnog servera mora ostati ista (DNS na novi server), jer je ugrađena u pakete kupaca.

Bez ključa izdavača postojeće instalacije ne mogu da potvrde licencu (odgovori bi bili potpisani drugim ključem). Kupci bi posle isteka offline perioda morali da dobiju nove pakete.

## Komande

| Komanda | Namena |
|---|---|
| `php artisan exyu:license-check` | Provera licence (cron jednom dnevno, 04:47) |
| `php artisan exyu:license-issuer-export fajl` | Rezervna kopija ključa izdavača |
| `php artisan exyu:license-issuer-import fajl [--force]` | Vraćanje ključa izdavača |
| `php artisan exyu:owner email` | Postavljanje vlasnika sistema |

## Ograničenja (iskreno)

- CMS je PHP aplikacija čiji se izvorni kod predaje. Ko ima pristup kodu i namerno ga menja može ukloniti proveru licence. Licenciranje sprečava korišćenje bez izmene koda, daje evidenciju i kontrolu i služi kao osnova ugovora; tehnički ne može sprečiti namernu izmenu koda. Jaču zaštitu daje samo enkodovanje koda (npr. ionCube), koje nije uključeno.
- Licencni server je vlasnikova instalacija. Ako je ona nedostupna duže od offline perioda, instalacije kupaca prelaze u ograničen rad admina (sajt i dalje radi).
- Odgovori su vezani za vreme servera instalacije. Pomeranje sata unazad produžava offline period, ali ne i rok licence koji se proverava pri svakoj vezi sa serverom.

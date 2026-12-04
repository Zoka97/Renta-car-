# Teme (Izgled i teme)

Tema menja **samo izgled javnog sajta**: boje, fontove, logo, pozadine, izgled plejera i stil sekcija. Sav sadržaj (stranice, članci, sekcije početne, meniji, podešavanja) je u bazi i ostaje netaknut kada se tema aktivira, ažurira, deaktivira ili ukloni. Administracija (`/admin`) i instalacija nikada ne koriste temu.

## Ugrađene teme

| Tema | Opis |
|---|---|
| **Classic** (`classic`) | Podrazumevana retro-premium tema (kasetofon). Ne može da se ukloni ni deaktivira; uvek je rezervna. |
| **Retro Pop & Rock** (`retro-pop-rock`) | Originalna tema inspirisana jugoslovenskom pop i rok scenom 70-ih, 80-ih i 90-ih: plakatska tipografija, sunburst, halftone, kasete, walkman, vinil, neon, analogni šum. Ima proširenu retro paletu od 15 boja i 5 gotovih paleta (vidi niže). Sve grafike su originalni SVG-ovi, a fontovi su pod licencom SIL OFL (licence su u `themes/retro-pop-rock/assets/fonts/`). |

## Rad u administraciji (Izgled → Izgled i teme)

- **Pregled**: tema se prikazuje samo vama, u vašoj sesiji. Posetioci i dalje vide aktivnu temu. Na vrhu sajta je traka sa dugmetom za kraj pregleda.
- **Aktiviraj / Deaktiviraj**: deaktiviranjem se vraća tema Classic.
- **Vrati prethodnu temu**: jednim klikom se vraća tema koja je bila aktivna pre trenutne.
- **Podešavanja**: boje, fontovi, logo, logo za veliki hero, pozadine, izgled plejera (kasetofon ili gramofon), efekti (neon, halftone, šum, nakrivljene kartice). Svaka vrednost se proverava pre čuvanja: boje samo u `#hex` formatu, izbori samo sa ponuđene liste, slike samo iz Media Library. Opcija „Sačuvaj i pogledaj“ otvara pregled.
- **Palete boja** (Podešavanja teme → Palete boja): svaka kartica prikazuje minijaturu sajta u toj paleti. „Pregledaj“ otvara sajt sa paletom samo za vas, bez čuvanja (traka na vrhu nudi „Primeni ovu paletu“, „Podesi boje“ i „Završi pregled“). „Primeni“ menja paletu jednim klikom i zadržava ostala podešavanja (fontove, logo, efekte). Posle toga se svaka boja može podesiti pojedinačno, uz izbor iz imenovane retro palete.
- **Provera kontrasta**: ispod podešavanja je tabela WCAG odnosa kontrasta za sve važne parove (tekst/pozadina, dugmad, navigacija, plejer, kartice). Ako sačuvana kombinacija padne ispod minimuma, prikazuje se upozorenje.
- **Sekcije početne strane** (redosled, uključivanje i šta prikazuju) uređuju se u *Početna stranica*. Nove sekcije su: Hero, Muzika koja je obeležila generacije, Najpopularniji izvođači i pesme, Izdvojeno (članci i zanimljivosti) i Pošalji muzičku želju. Sve prikazuju samo stvarne podatke iz baze; kada podataka nema, prikazuje se poruka o tome umesto izmišljenog sadržaja.
- **Instalacija ZIP paketa** i **uklanjanje** dozvoljeni su samo Super Admin-u (dozvola `themes.install`) i traže lozinku. Pre ažuriranja ili uklanjanja pravi se rezervna kopija u `storage/app/theme-backups/`.
- Svaka promena se upisuje u istoriju teme i u audit log.

## Format paketa teme

```
moja-tema/
  theme.json            obavezno
  assets/               CSS, JS, slike, fontovi (objavljuju se u public/themes/<slug>/)
  views/                opciono: Blade prikazi javnog sajta koji zamenjuju podrazumevane
  README.md             opciono
```

`theme.json`:

```json
{
  "slug": "moja-tema",
  "name": "Moja tema",
  "version": "1.0.0",
  "author": "Ime",
  "description": "Kratak opis",
  "requires": { "core": ">=1.1.0" },
  "screenshot": "img/screenshot.png",
  "body_class": "moja",
  "stylesheets": ["theme.css"],
  "settings": {
    "accent":   { "type": "color",  "label": "Akcentna boja", "default": "#F26B1D", "css": "--c-accent" },
    "font_display": { "type": "select", "label": "Naslovi", "options": { "bebas": "Bebas Neue" }, "values": { "bebas": "'Bebas Neue', sans-serif" }, "css": "--f-display", "default": "bebas" },
    "logo":     { "type": "media",  "label": "Logo" },
    "player_style": { "type": "select", "label": "Plejer", "options": { "cassette": "Kasetofon", "vinyl": "Gramofon" }, "body_class_prefix": "player-", "default": "cassette" },
    "neon":     { "type": "bool",   "label": "Neon efekat", "body_class": "moja-neon", "default": true }
  }
}
```

Tipovi podešavanja: `color`, `select`, `bool`, `media`, `text`. Polje `css` mapira vrednost na CSS promenljivu u `:root` (dostupne promenljive: `--c-accent`, `--c-accent2`, `--c-red`, `--c-cream`, `--c-navy`, `--c-bg`, `--c-surface`, `--c-surface-2`, `--c-text`, `--c-silver`, `--c-muted`, `--c-on-accent`, `--c-gold`, `--rt-paper`, `--rt-ink`, `--rt-neon`, `--f-display`, `--f-panel`, `--f-sans`, `--f-neon`, `--site-bg-image`).

### Palete, kontrast i bojenje ilustracija (opciono)

```json
"palette":  { "Burnt Orange": "#D94B32", "Vintage Gold": "#E7B84B" },
"presets":  { "vintage_rock": { "name": "Vintage Rock", "description": "...", "values": { "accent": "#E46A47", "background": "#211F20" } } },
"contrast": [ ["text", "background", 7, "Tekst na pozadini"], ["on_accent", "accent", 4.5, "Tekst na dugmetu"] ],
"recolor":  { "map": { "#F26B1D": "accent" }, "images": { "cassette": "img/cassette.svg" } }
```

- `palette`: imenovane boje koje se nude pri ručnom podešavanju.
- `presets`: ključevi moraju biti podešavanja tipa `color`, vrednosti `#rrggbb`. Paleta je „u upotrebi“ kada se sve njene vrednosti poklapaju sa sačuvanim.
- `contrast`: pravila `[prednja, pozadina, minimum, opis]` za izveštaj kontrasta.
- `recolor`: SVG ilustracije u kojima se navedene boje zamenjuju bojama iz podešavanja; dostupne su kao CSS promenljive `--rt-img-<ime>`.
- Polje `group` u podešavanju (`colors`, `fonts`, `images`, `player`, `effects`) grupiše polja u administraciji.

### Gotove palete teme Retro Pop & Rock

| Paleta | Karakter |
|---|---|
| Vintage Rock (podrazumevana) | tamna, narandžasta, krem, zlatna |
| Disco 80s | ljubičasta, roze, električno plava, tirkizna |
| Yugo Pop | krem, bordo, senf žuta, terakota (tamna bordo pozadina) |
| Classic Vinyl | crna, srebrna, maslinasta, vintage zlatna |
| Retro Summer | tirkizna, koral, žuta, krem (duboka teal pozadina) |
| ExYu Retro (2.2) | mat crna, metalik srebrna, narandžasta, krem/bež, retro braon, suptilna tirkizna, prigušena bordo, maslinasto zelena – osnovna paleta stanice |

Boje iz osnovne palete su na pojedinim mestima malo posvetljene ili potamnjene da bi tekst i dugmad prošli WCAG kontrast (npr. Burnt Orange #D94B32 je na tamnoj pozadini kao dugme #E46A47). Električno plava (#5EA8EE) i koral (#E8826A) su izvedene nijanse jer ih nema u osnovnoj paleti. Sve palete prolaze sve provere kontrasta (pokriveno testovima). Iste boje stanice (mat crna, srebrna, narandžasta, krem, braon, tirkizna, bordo, maslinasta) koristi i tema administracije.

### Bezbednosna pravila (proveravaju se pre nego što se išta upiše)

- Dozvoljeni tipovi fajlova van `views/`: json, css, js, svg, png, jpg, jpeg, webp, gif, avif, woff, woff2, ttf, otf, txt, md. Nikakvi `.php` fajlovi.
- `views/` sme da sadrži samo `.blade.php` prikaze **javnog sajta**. Zabranjeni su `admin`, `components/admin`, `livewire/admin`, `install`, `emails`, `vendor`.
- Blade fajlovi ne smeju da sadrže PHP kod (`<?php`, `@php`, `eval`, `exec`, `system`, `DB::`, `Artisan::`, upis fajlova…). Tema je samo prikaz.
- Nema putanja sa `..`, apsolutnih putanja, skrivenih fajlova; maksimalno 2000 fajlova i 30 MB raspakovano.
- Paket ne može sebe da proglasi ugrađenom temom niti da zameni ugrađenu temu.
- `requires.core` mora da odgovara instaliranoj verziji sistema.

Posle ažuriranja sistema pokreće se `php artisan exyu:themes-publish` (radi automatski pri ažuriranju iz admin panela), koji registruje teme i osvežava `public/themes/`.

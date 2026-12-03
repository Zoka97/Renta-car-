# Teme (Izgled i teme)

Tema menja **samo izgled javnog sajta**: boje, fontove, logo, pozadine, izgled plejera i stil sekcija. Sav sadržaj (stranice, članci, sekcije početne, meniji, podešavanja) je u bazi i ostaje netaknut kada se tema aktivira, ažurira, deaktivira ili ukloni. Administracija (`/admin`) i instalacija nikada ne koriste temu.

## Ugrađene teme

| Tema | Opis |
|---|---|
| **Classic** (`classic`) | Podrazumevana retro-premium tema (kasetofon). Ne može da se ukloni ni deaktivira; uvek je rezervna. |
| **Retro Pop & Rock** (`retro-pop-rock`) | Originalna tema inspirisana jugoslovenskom pop i rok scenom 70-ih, 80-ih i 90-ih: plakatska tipografija, sunburst, halftone, kasete, walkman, vinil, neon, analogni šum. Boje: narandžasta, crvena, žuta, krem, tamnoplava, crna. Sve grafike su originalni SVG-ovi, a fontovi su pod licencom SIL OFL (licence su u `themes/retro-pop-rock/assets/fonts/`). |

## Rad u administraciji (Izgled → Izgled i teme)

- **Pregled**: tema se prikazuje samo vama, u vašoj sesiji. Posetioci i dalje vide aktivnu temu. Na vrhu sajta je traka sa dugmetom za kraj pregleda.
- **Aktiviraj / Deaktiviraj**: deaktiviranjem se vraća tema Classic.
- **Vrati prethodnu temu**: jednim klikom se vraća tema koja je bila aktivna pre trenutne.
- **Podešavanja**: boje, fontovi, logo, logo za veliki hero, pozadine, izgled plejera (kasetofon ili gramofon), efekti (neon, halftone, šum, nakrivljene kartice). Svaka vrednost se proverava pre čuvanja: boje samo u `#hex` formatu, izbori samo sa ponuđene liste, slike samo iz Media Library. Opcija „Sačuvaj i pogledaj“ otvara pregled.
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

Tipovi podešavanja: `color`, `select`, `bool`, `media`, `text`. Polje `css` mapira vrednost na CSS promenljivu u `:root` (dostupne promenljive: `--c-accent`, `--c-accent2`, `--c-red`, `--c-cream`, `--c-navy`, `--c-bg`, `--c-surface`, `--f-display`, `--f-panel`, `--f-sans`, `--f-neon`, `--site-bg-image`).

### Bezbednosna pravila (proveravaju se pre nego što se išta upiše)

- Dozvoljeni tipovi fajlova van `views/`: json, css, js, svg, png, jpg, jpeg, webp, gif, avif, woff, woff2, ttf, otf, txt, md. Nikakvi `.php` fajlovi.
- `views/` sme da sadrži samo `.blade.php` prikaze **javnog sajta**. Zabranjeni su `admin`, `components/admin`, `livewire/admin`, `install`, `emails`, `vendor`.
- Blade fajlovi ne smeju da sadrže PHP kod (`<?php`, `@php`, `eval`, `exec`, `system`, `DB::`, `Artisan::`, upis fajlova…). Tema je samo prikaz.
- Nema putanja sa `..`, apsolutnih putanja, skrivenih fajlova; maksimalno 2000 fajlova i 30 MB raspakovano.
- Paket ne može sebe da proglasi ugrađenom temom niti da zameni ugrađenu temu.
- `requires.core` mora da odgovara instaliranoj verziji sistema.

Posle ažuriranja sistema pokreće se `php artisan exyu:themes-publish` (radi automatski pri ažuriranju iz admin panela), koji registruje teme i osvežava `public/themes/`.

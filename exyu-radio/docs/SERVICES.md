# Spoljni servisi i zavisnosti

Spisak svih servisa van samog sajta sa kojima sistem može da radi. **Obavezni** su samo hosting (PHP + MySQL/MariaDB) i cron. Sve ostalo je opciono: bez podešavanja funkcija je označena kao „Nije povezan“ / Not Connected i ne prikazuje izmišljene podatke.

## Obavezno

| Servis | Za šta | Gde se podešava |
|---|---|---|
| Hosting sa PHP 8.3+ i MySQL 8 / MariaDB 10.6+ | Sajt i admin | [INSTALL-cPanel.md](INSTALL-cPanel.md) |
| Cron (svakog minuta) | Backup, zakazane objave, monitoring, AI zadaci, red želja… | [INSTALL-cPanel.md](INSTALL-cPanel.md#6-cron-obavezno) |
| SSL sertifikat | HTTPS (Let's Encrypt / AutoSSL je dovoljan) | cPanel |

## Emitovanje

| Servis | Za šta | Napomena |
|---|---|---|
| Icecast ili SHOUTcast server | Zvuk koji player pušta, „Trenutno svira“, broj slušalaca | Sajt sam ne emituje zvuk. Bez servera player prikazuje OFF AIR. [STREAMING.md](STREAMING.md), [VPS-STREAMING.md](VPS-STREAMING.md) |
| AzuraCast (opciono) | Želje, sinhronizacija biblioteke i plejlista, AutoDJ | Provider Manager. Testirano simulacijom API-ja. |
| Liquidsoap (opciono) | Pušta želje i raspored sa sajta uz SHOUTcast/Icecast | Automation token, [STREAMING.md](STREAMING.md) |
| RadioBOSS, mAirList i sl. (opciono) | Playout | Preko pull API-ja; potreban mali dodatak na strani playout softvera |

## Email

| Servis | Za šta | Napomena |
|---|---|---|
| SMTP (hosting, Mailgun, Brevo, Gmail…) | Reset lozinke, obaveštenja, newsletter, kontakt forma | Bez SMTP-a obaveštenja ostaju samo u adminu, reset lozinke ne radi. Lozinka se čuva šifrovano. |

## Backup

| Servis | Za šta | Napomena |
|---|---|---|
| FTP / FTPS / SFTP server | Kopija backupa van hostinga | Preporuka: drugi provajder (storage box). Stare kopije se tamo ne brišu automatski. |

## AI

| Servis | Za šta | Napomena |
|---|---|---|
| Anthropic API (plaćeni nalog, API ključ) | AI istoričar, AI moderator, AI SEO menadžer, AI novinar, ALT tekstovi | Troškovi po upotrebi; mesečni budžet i dnevni limit po agentu. Web pretraga se naplaćuje posebno. Bez ključa agenti su Not Connected. [AI-AGENTS.md](AI-AGENTS.md) |

## Google

Svi Google servisi su opcioni i koriste nalog vlasnika sajta.

| Servis | Za šta | Napomena |
|---|---|---|
| Google Cloud OAuth klijent | Veza za Search Console i GA4 izveštaje | Vlasnik pravi klijent; dozvole samo za čitanje |
| Google Search Console API | Upiti, klikovi, pozicije | Podaci kasne 2–3 dana |
| Google Analytics 4 (gtag) | Merenje posete | Measurement ID u podešavanjima; uz pristanak za kolačiće |
| GA4 Data API + Admin API | Izveštaji GA4 u adminu | Samo čitanje, keš 3 h |
| Google AdSense | Reklame | Odobrenje naloga i `ads.txt` su obaveza vlasnika; zarada se vidi samo u AdSense nalogu |

## Zaštita formi (CAPTCHA)

| Servis | Napomena |
|---|---|
| Ugrađena CAPTCHA | Podrazumevana, bez spoljnog servisa |
| Google prijava (OAuth 2.0, opciono) | Prijava i registracija slušalaca Google nalogom | Podešavanja › Zajednica; redirect URI: adresa sajta + `/auth/google/callback` |
| Cloudflare Turnstile | Site key + secret |
| hCaptcha | Site key + secret |

## Sadržaj i prikaz

| Servis | Za šta | Napomena |
|---|---|---|
| YouTube (nocookie), Vimeo, Spotify, SoundCloud, Mixcloud | Embed blok u člancima i stranicama | Učitava se kod posetioca tek kad je blok na stranici |
| OpenStreetMap podloge | Muzička mapa | Podrazumevani server `tile.openstreetmap.org` ima pravila korišćenja za veći saobraćaj; može se zameniti (podešavanje „Server za podloge muzičke mape“) |
| MaxMind GeoLite2 City (fajl) | Države i gradovi slušalaca | Besplatna baza uz nalog na maxmind.com; fajl se postavlja na server, ne šalju se podaci MaxMind-u |
| Deljenje na mreže (Facebook, X…) | Linkovi za deljenje | Obični linkovi, bez skripti mreža |

## Infrastruktura (opciono)

| Servis | Za šta | Napomena |
|---|---|---|
| Cloudflare (ili drugi proxy) | DNS, zaštita, keš | Pravi IP posetioca se prihvata samo sa Cloudflare opsega |
| Pull CDN (npr. BunnyCDN, Cloudflare) | Statički fajlovi (CSS, JS) | [MONITORING.md](MONITORING.md); posle ažuriranja purge |
| Spoljni uptime monitor (UptimeRobot i sl.) | Obaveštenje kad ceo sajt padne | Adresa `/up` |

## Licenciranje

| Servis | Za šta | Napomena |
|---|---|---|
| Licencni server (vlasnikova instalacija) | Aktivacija i periodična provera licence kupaca | Ugrađen u pakete kupaca; ako je nedostupan, instalacija radi do isteka offline perioda. [LICENSING.md](LICENSING.md) |

## Biblioteke u kodu

PHP (Composer) i JavaScript (npm) biblioteke su u `composer.lock` i `package-lock.json`. Glavne: Laravel 12, Livewire (sa Alpine.js), Tailwind CSS, Quill (editor), Symfony HtmlSanitizer, Flysystem SFTP, MaxMind DB Reader. Provera ranjivosti: `composer audit` i `npm audit` ([MAINTENANCE.md](MAINTENANCE.md)).

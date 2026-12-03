# Ograničenja i nedovršene funkcije

Ovaj dokument navodi šta **nije** implementirano ili radi uz ograničenja. Sve ostalo opisano u dokumentaciji je funkcionalno, povezano sa bazom i pokriveno testovima (`php artisan test`).

## Nije implementirano

Svi moduli plana CMS 2.0 su implementirani (2.0.0). Van plana ostaje:

| Funkcija | Status |
|---|---|
| **Mobilna aplikacija** | Nije razvijena. Postoji API (v1) sa tokenima i PWA koja se instalira na Android/iOS. |
| **Online prodavnica** | Nije razvijena (nema korpe, plaćanja ni proizvoda). |
| **Posebne muzičke liste za javnost** | Plejliste postoje kao interni automation modul; javni prikaz tematskih lista nije razvijen. |
| **Automatsko preuzimanje ažuriranja** | Ažuriranje radi otpremanjem paketa (bez provere novih verzija preko interneta). |
| **Automatski prevod sadržaja** | Prevodi se unose ručno; CMS prati status prevoda. (AI istoričar piše svoje nacrte na oba jezika, ali postojeći sadržaj ne prevodi.) |
| **Automatsko objavljivanje na društvenim mrežama** | AI istoričar priprema tekst objave, ali se objava **ne šalje** na mreže – tekst se kopira ručno. |
| **Keširanje celih HTML stranica** | Namerno nije uključeno: stranice imaju forme (CSRF), Livewire i podatke uživo. Keširaju se statički fajlovi i podaci – [MONITORING.md](MONITORING.md). |

## Ograničenja

| Oblast | Ograničenje |
|---|---|
| Streaming | Sajt ne emituje zvuk – potreban je spoljni Icecast/SHOUTcast server. Bez njega player prikazuje OFF AIR. |
| Sledeća pesma | Prikazuje se samo uz aktivnu plejlistu (kada trenutna pesma postoji u arhivi i plejlisti) ili uz Automation API. |
| Omot albuma | Prikazuje se kada se pesma iz metapodataka poklopi sa pesmom u arhivi (ili ako streaming server šalje sliku). |
| Equalizer / VU metar | Na računaru, kada stream server šalje CORS zaglavlja, animacija prati stvarni zvuk. Na mobilnim uređajima i bez CORS-a to je vizuelna animacija dok zvuk svira (ne predstavlja stvarni spektar). |
| Pozadinska reprodukcija | Zavisi od OS-a i pregledača (iOS Safari je ograničava). |
| Aktivni slušaoci | Samo kada streaming server objavljuje broj slušalaca u metapodacima. |
| Interna analitika | Broji preglede stranica (bez kolačića, heš IP); ne zamenjuje GA4. Botovi su filtrirani po User-Agent-u. |
| Google AdSense | Reklama tipa „AdSense“ + publisher ID (podešavanja) + slot po poziciji. Odobrenje naloga, `ads.txt` i poštovanje uslova korišćenja su obaveza vlasnika sajta. Interni izveštaji broje prikaze AdSense pozicije, ali klikovi i zarada vide se samo u AdSense nalogu. |
| Backup van hostinga | FTP/FTPS i SFTP (bez Amazon S3 / Google Drive); stare kopije na udaljenom serveru se ne brišu automatski. |
| Vraćanje medija iz backupa | Vraćaju se samo slike i PDF (iz bezbednosnih razloga). |
| Upload | Slike (JPG, PNG, WebP, GIF) i PDF; video i audio fajlovi se ne otpremaju u media library (koristite embed blok – YouTube, Vimeo, Spotify, SoundCloud, Mixcloud). |
| Email | Zahteva SMTP podešavanje; bez njega obaveštenja ostaju samo u admin panelu (zvono), a reset lozinke ne radi. |
| AI agenti | Rade samo uz Anthropic API ključ i plaćeni API nalog; bez ključa su označeni kao **Not Connected**. Kvalitet članaka zavisi od izvora koje web pretraga pronađe – urednik mora da pregleda svaki članak. |
| Google Search Console | Zahteva OAuth klijent koji vlasnik napravi u Google Cloud-u i potvrđeno svojstvo. Google objavljuje podatke sa 2–3 dana zakašnjenja. Integracija je pokrivena automatskim testovima sa simuliranim Google serverom, ali nije proverena sa pravim nalogom – proverite je sa svojim. |
| AI ALT tekstovi | Slika se šalje AI servisu (umanjena). Slanje slike je pokriveno testovima sa simuliranim AI servisom; na pravom API-ju proverite prvi predlog. Model ne prepoznaje osobe – imena dolaze samo iz konteksta sa sajta. |
| Provera linkova | Sajtovi koji blokiraju automatske provere (401/403/429) prikazuju se kao „Nije moguće proveriti“, ne kao neispravni. Do 150 linkova dnevno (cron). |
| Slanje želja streaming serveru | Bez podešene veze (**Not Connected**) želje čekaju u redu i puštaju se ručno. AzuraCast integracija je testirana samo simulacijom API-ja, ne na živom serveru. Za druge sisteme (RadioBOSS, mAirList…) potreban je mali dodatak koji koristi pull API. |
| Monitoring | Sistem ne može sam da javi da je ceo hosting pao – za to je potreban spoljni uptime monitor na adresi `/up`. Provera SSL-a čita sertifikat domena iz `APP_URL`; provera grešaka čita poslednjih 2 MB loga. |
| CDN | Samo „pull“ CDN (provajder sam preuzima fajlove sa sajta); upload na CDN (push) i CDN za medijske fajlove iz `uploads/` nisu podržani. Posle ažuriranja sajt koristi lokalne fajlove dok se na CDN-u ne uradi purge. Provera je pokrivena testovima sa simuliranim CDN-om – sa pravim provajderom proverite je dugmetom „Proveri“. |
| Staging | Kopija se pravi ručno (subdomen, baza, instalacija, vraćanje backup-a, `exyu:staging-prepare`); nema automatskog kloniranja ni prebacivanja nazad na pravi sajt. |
| Prepoznavanje pesama | Radi nad internom arhivom; pesme bez unetog statusa prava („Nepoznato“) se nikada ne stavljaju u red – prava treba podesiti u Radio → Pesme (ili CSV uvozom). |
| Jezici | Srpski (latinica) i engleski. Dodavanje trećeg jezika zahteva izmenu `config/exyu.php` i prevod interfejsa. |

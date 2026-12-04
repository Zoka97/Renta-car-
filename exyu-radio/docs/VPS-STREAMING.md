# Streaming VPS: postavljanje servera za emitovanje

Sajt (cPanel hosting) **ne emituje zvuk**. Za emitovanje je potreban poseban server (VPS) ili komercijalni stream provajder. Ovaj vodič opisuje dve proverene postavke. Kada server radi, povezuje se sa sajtom kroz *Admin → Streaming* i *Provider Manager* ([STREAMING.md](STREAMING.md)).

> Ova uputstva nisu izvršena na pravom VPS-u u okviru razvoja CMS-a (nema ga u razvojnom okruženju). Komande su standardne za navedene programe; pratite i zvaničnu dokumentaciju jer se verzije menjaju.

## Izbor

| | AzuraCast | Icecast + Liquidsoap |
|---|---|---|
| Za koga | Najlakše; web panel za muziku, plejliste, AutoDJ | Više kontrole, manje resursa |
| Integracija sa sajtom | Želje preko API-ja, sinhronizacija biblioteke i plejlista | Liquidsoap pita sajt za sledeću pesmu (želje i raspored) |
| Minimalni VPS | 2 vCPU, 2–4 GB RAM, 40 GB+ diska (zavisi od veličine biblioteke) | 1 vCPU, 1 GB RAM |
| OS | Ubuntu 22.04/24.04 ili Debian 12 (64-bit) | Ubuntu / Debian |

Za 100–300 istovremenih slušalaca na 128 kbps potrebno je oko 13–40 Mbit/s izlaznog protoka; proverite saobraćaj uključen u VPS paket.

## Zajednički koraci

1. VPS sa javnom IP adresom; poddomen, npr. `stream.vasradio.com`, sa A zapisom na IP VPS-a. Ako je domen na Cloudflare-u, **isključite proxy (siva ikonica oblaka, „DNS only“)** za ovaj poddomen – Cloudflare proxy nije namenjen beskonačnim audio strimovima.
2. Ažuriranje sistema i firewall:
   ```bash
   apt update && apt upgrade -y
   ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443/tcp
   ufw enable
   ```
3. Prijava SSH ključem; isključite prijavu lozinkom za root (`PermitRootLogin prohibit-password` u `/etc/ssh/sshd_config`).
4. **HTTPS je obavezan**: sajt je na HTTPS-u i pregledači blokiraju HTTP stream (mešani sadržaj).

## Varijanta A: AzuraCast

1. Instalacija (Docker, zvanični skript):
   ```bash
   mkdir -p /var/azuracast && cd /var/azuracast
   curl -fsSL https://raw.githubusercontent.com/AzuraCast/AzuraCast/main/docker.sh > docker.sh
   chmod a+x docker.sh
   ./docker.sh install
   ```
2. Otvorite `http://IP-VPS-a`, napravite administratorski nalog i stanicu.
3. *Administration → System Settings*: unesite domen `stream.vasradio.com` i uključite Let's Encrypt.
4. Otpremite muziku (Media) i napravite plejliste; uključite AutoDJ.
5. *My Account → API Keys*: napravite API ključ.
6. Na sajtu:
   - *Admin → Streaming*: tip Icecast 2, Stream URL npr. `https://stream.vasradio.com/listen/ime_stanice/radio.mp3` (tačna adresa je u AzuraCast-u na stranici stanice);
   - *Provider Manager → AzuraCast*: URL servera, ID stanice, API ključ → **Testiraj** → **Sinhronizuj medije i plejliste**;
   - u AzuraCast-u uključite „Allow Song Requests“ za stanicu ako želje treba da idu automatski.
7. Ažuriranje AzuraCast-a: `cd /var/azuracast && ./docker.sh update-self && ./docker.sh update`.

## Varijanta B: Icecast + Liquidsoap

1. Instalacija:
   ```bash
   apt install -y icecast2 liquidsoap certbot
   ```
   Pri instalaciji Icecast pita za lozinke – zapišite *source* i *admin* lozinku.
2. U `/etc/icecast2/icecast.xml` postavite `<hostname>stream.vasradio.com</hostname>`, lozinke i `<port>8000</port>`. Restart: `systemctl restart icecast2`.
3. HTTPS: najjednostavnije je Nginx kao reverse proxy ispred Icecast-a sa Let's Encrypt sertifikatom (`apt install nginx python3-certbot-nginx`, `certbot --nginx -d stream.vasradio.com`), a u Nginx-u `location / { proxy_pass http://127.0.0.1:8000; proxy_buffering off; }`.
4. Muzika u `/var/music` (putanje u biblioteci sajta moraju odgovarati fajlovima na serveru; relativne putanje dobijaju „Folder sa muzikom“ ispred).
5. Liquidsoap skript `/etc/liquidsoap/radio.liq` (Liquidsoap 2.x):
   ```liquidsoap
   settings.log.stdout.set(true)

   def exyu_next() =
     uri = string.trim(http.get(headers=[("Authorization", "Bearer AUTOMATION_TOKEN")],
       "https://vasradio.com/api/v1/automation/liquidsoap/next"))
     if uri == "" then null() else request.create(uri) end
   end

   exyu   = request.dynamic(exyu_next)
   backup = playlist(mode="randomize", "/var/music")
   radio  = fallback(track_sensitive=true, [exyu, backup, blank()])

   output.icecast(%mp3(bitrate=128), host="127.0.0.1", port=8000,
     password="SOURCE_LOZINKA", mount="/live", name="ExYu Radio", radio)
   ```
   Automation token se pravi u *Provider Manager → SHOUTcast / Icecast + playout*. Tačan oblik `http.get` zavisi od verzije Liquidsoap-a (`liquidsoap --version`); kod starijih verzija rezultat je par (zaglavlja, telo).
6. Pokretanje kao servis (`/etc/systemd/system/radio.service`):
   ```ini
   [Unit]
   Description=ExYu Radio Liquidsoap
   After=network-online.target icecast2.service

   [Service]
   User=liquidsoap
   ExecStart=/usr/bin/liquidsoap /etc/liquidsoap/radio.liq
   Restart=always
   RestartSec=5

   [Install]
   WantedBy=multi-user.target
   ```
   `systemctl daemon-reload && systemctl enable --now radio`.
7. Na sajtu: *Admin → Streaming*: tip Icecast 2, Stream URL `https://stream.vasradio.com/live`, Metadata URL prazno (automatski `status-json.xsl`) → **Testiraj sada**.
8. Države i gradovi slušalaca (opciono): *Analitika slušanosti* → adresa Icecast-a, admin korisnik i lozinka, mount `/live`.

## SHOUTcast

SHOUTcast DNAS v2 radi isto kao Icecast u koracima 5–7 (Liquidsoap: `output.shoutcast(...)`; tip na sajtu SHOUTcast v2). Proverite licencne uslove SHOUTcast-a za vaš način korišćenja.

## Posle postavljanja

- Spoljni uptime monitor i na stream adresu (ne samo na sajt).
- Rezervni stream u *Admin → Streaming* ako imate drugi server.
- Prava za emitovanje (SOKOJ / OFPS ili organizacije u vašoj zemlji) su obaveza vlasnika radija.
- Sedmodnevni test pre puštanja u rad: [TEST-7-DANA.md](TEST-7-DANA.md).

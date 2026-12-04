# Instalacija na VPS (Ubuntu 24.04, Nginx, PHP 8.3-FPM, MariaDB)

Uputstvo je za sopstveni server (VPS) na kojem imate root pristup. Ako sajt držite na deljenom hostingu, pratite [INSTALL-cPanel.md](INSTALL-cPanel.md). Server za emitovanje zvuka (AzuraCast ili Icecast) opisan je posebno u [VPS-STREAMING.md](VPS-STREAMING.md). Isti VPS može da nosi i sajt i stream ako ima dovoljno resursa, ali se preporučuju odvojeni serveri.

Šabloni konfiguracije nalaze se u folderu `deploy/vps/`:

| Fajl | Odredište na serveru | Namena |
|---|---|---|
| `nginx-exyu.conf` | `/etc/nginx/sites-available/exyu` | Virtual host: rutiranje, kompresija, keš za `/build/`, zabrana `.env`, `.git` i PHP-a u `uploads/` |
| `php-fpm-exyu.conf` | `/etc/php/8.3/fpm/pool.d/exyu.conf` | Poseban PHP-FPM pool pod korisnikom `exyu`; upload do 256 MB; vreme izvršavanja 300 s |
| `exyu-cron` | `/etc/cron.d/exyu` | Raspoređivač svakog minuta (obavezno) |
| `exyu-queue.service` | `/etc/systemd/system/exyu-queue.service` | Radnik reda, samo uz `QUEUE_CONNECTION=database` |

> **Provereno (2.5.4):** šabloni su probani u testnom okruženju na Ubuntu 24.04 sa Nginx-om i PHP 8.3-FPM. Rezultati:
> - `nginx -t` i `php-fpm8.3 -t` prolaze;
> - javne i admin stranice, RSS i API vraćaju 200;
> - `.env` i `.git` vraćaju 403, a `uploads/*.php` i `vendor/` vraćaju 404;
> - JS se šalje kompresovan (gzip) sa trajnim kešom;
> - u pregledaču rade Livewire komponente, SPA navigacija, forma za želje i moderacija;
> - `schedule:run` radi pod korisnikom `exyu`.
>
> Proba nije rađena na pravom javnom VPS-u sa domenom, pa certbot i firewall nisu izvršeni.

## 1. Server

Minimum za sajt (bez streama): 1 vCPU, 2 GB RAM, 20 GB SSD. Za veliku muzičku arhivu, mnogo medija ili AI agente: 2 vCPU, 4 GB RAM.

```bash
apt update && apt upgrade -y
apt install -y nginx mariadb-server unzip rsync curl certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-gd php8.3-zip php8.3-intl php8.3-bcmath php8.3-opcache
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
```

Prijava preko SSH ključa. U `/etc/ssh/sshd_config` postavite `PasswordAuthentication no` i `PermitRootLogin prohibit-password`, pa pokrenite `systemctl reload ssh`.

## 2. Korisnik i fajlovi

Aplikacija radi pod posebnim korisnikom `exyu`, a ne pod `www-data` ili root-om:

```bash
useradd -r -m -d /home/exyu -s /usr/sbin/nologin exyu
mkdir -p /var/www/exyu
cd /var/www/exyu
unzip /root/exyu-radio-X.Y.Z-install.zip      # paket iz izdanja; proverite SHA256
chown -R exyu:exyu /var/www/exyu
find /var/www/exyu -type d -exec chmod 755 {} \;
find /var/www/exyu -type f -exec chmod 644 {} \;
```

Paket za instalaciju već sadrži `vendor/` i izgrađene CSS i JS fajlove, pa Composer i Node na serveru nisu potrebni.

## 3. Baza

```bash
mysql_secure_installation
mysql -e "CREATE DATABASE exyu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER 'exyu'@'localhost' IDENTIFIED BY 'JAKA-LOZINKA';"
mysql -e "GRANT ALL PRIVILEGES ON exyu.* TO 'exyu'@'localhost'; FLUSH PRIVILEGES;"
```

Lozinku baze ne čuvajte u istoriji shell-a: `history -c` posle unosa, ili koristite `mysql` interaktivno.

## 4. PHP-FPM i Nginx

```bash
cp /var/www/exyu/deploy/vps/php-fpm-exyu.conf /etc/php/8.3/fpm/pool.d/exyu.conf
cp /var/www/exyu/deploy/vps/nginx-exyu.conf /etc/nginx/sites-available/exyu
sed -i 's/VAS-DOMEN/vasradio.com/g' /etc/nginx/sites-available/exyu
ln -s /etc/nginx/sites-available/exyu /etc/nginx/sites-enabled/exyu
rm -f /etc/nginx/sites-enabled/default
php-fpm8.3 -t && nginx -t
systemctl restart php8.3-fpm && systemctl reload nginx
```

Na serveru bez IPv6 obrišite red `listen [::]:80;` iz konfiguracije.

## 5. HTTPS

```bash
certbot --nginx -d vasradio.com -d www.vasradio.com --redirect
```

Certbot dodaje HTTPS deo u Nginx konfiguraciju i sam obnavlja sertifikat (`systemctl list-timers | grep certbot`). Čarobnjak pokrenut preko HTTPS-a automatski upisuje `SESSION_SECURE_COOKIE=true` u `.env`.

## 6. Čarobnjak

Otvorite `https://vasradio.com/install`. Koraci su isti kao u [INSTALL-cPanel.md](INSTALL-cPanel.md#5-čarobnjak); baza je `localhost`, a naziv, korisnik i lozinka su iz koraka 3. Administrator iz čarobnjaka je **vlasnik sistema**.

Posle instalacije:

```bash
chmod 640 /var/www/exyu/.env
cd /var/www/exyu && sudo -u exyu php artisan optimize
```

## 7. Cron i red

```bash
cp /var/www/exyu/deploy/vps/exyu-cron /etc/cron.d/exyu
chmod 644 /etc/cron.d/exyu
```

Posle nekoliko minuta *Admin → Monitoring → Cron* mora biti „U redu“.

Podrazumevano je `QUEUE_CONNECTION=sync` i poseban radnik nije potreban. Ako u `.env` postavite `QUEUE_CONNECTION=database`:

```bash
cp /var/www/exyu/deploy/vps/exyu-queue.service /etc/systemd/system/
systemctl daemon-reload && systemctl enable --now exyu-queue
```

## 8. Ažuriranje

- **Preko admin panela:** *Sistem i ažuriranja → Ažuriranje CMS-a*, otpremite `exyu-radio-update-X.Y.Z.zip`. Pre toga sistem sam pravi backup.
- **Ili preko SSH-a**, sa *instalacionim* ZIP-om nove verzije. Paket za ažuriranje je namenjen samo admin panelu.

  ```bash
  cd /var/www/exyu
  sudo -u exyu php artisan down
  rm -rf /tmp/exyu-new && mkdir /tmp/exyu-new
  unzip -q /root/exyu-radio-X.Y.Z-install.zip -d /tmp/exyu-new
  # vendor/ se menja u celosti (stari fajlovi paketa se brišu), ostalo se prepisuje
  rsync -a --delete /tmp/exyu-new/vendor/ /var/www/exyu/vendor/
  rsync -a --exclude='.env' --exclude='storage/' --exclude='public/uploads/' --exclude='vendor/' /tmp/exyu-new/ /var/www/exyu/
  rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
  chown -R exyu:exyu /var/www/exyu
  sudo -u exyu php artisan migrate --force
  sudo -u exyu php artisan optimize
  sudo -u exyu php artisan up
  systemctl reload php8.3-fpm      # osvežava OPcache
  ```

Detalji: [UPDATE.md](UPDATE.md). Pre većih ažuriranja probajte na staging kopiji ([STAGING.md](STAGING.md)).

## 9. Backup

Ugrađeni backup (*Sistem → Backup*) čuva bazu i fajlove u `storage/app/backups` i može da šalje kopije van servera (SFTP ili FTP). Na VPS-u preporučujemo i snimak celog diska (snapshot) kod provajdera, jednom nedeljno. Detalji: [BACKUP-RESTORE.md](BACKUP-RESTORE.md).

## 10. Kontrolna lista

- [ ] `https://` radi, a HTTP preusmerava na HTTPS
- [ ] `https://vasradio.com/.env` vraća 403
- [ ] *Monitoring → Cron* je „U redu“
- [ ] *Performanse* ne prikazuje upozorenje za `APP_DEBUG`
- [ ] Test email stiže
- [ ] `sudo -u exyu php artisan exyu:integrations --mail-to=vi@domen` nema nijednu `GREŠKA` ([MONITORING.md](MONITORING.md#provera-spoljnih-integracija-komandna-linija))
- [ ] Prvi backup je napravljen, a backup van servera podešen
- [ ] 2FA je uključena za sve administratore
- [ ] Spoljni uptime monitor prati `https://vasradio.com/up`
- [ ] `ufw status` dozvoljava samo SSH, 80 i 443

## Česti problemi

| Problem | Rešenje |
|---|---|
| 502 Bad Gateway | PHP-FPM ne radi ili je pogrešan socket: `systemctl status php8.3-fpm`, `ls /run/php/` |
| 413 Request Entity Too Large | Povećajte `client_max_body_size` u Nginx-u i `upload_max_filesize` u pool-u |
| Greška 500 posle ažuriranja | `sudo -u exyu php artisan optimize:clear`, pa pogledajte `storage/logs/` |
| „Permission denied“ u logu | `chown -R exyu:exyu /var/www/exyu` |
| Izmena PHP koda nema efekta | `systemctl reload php8.3-fpm` (OPcache) |

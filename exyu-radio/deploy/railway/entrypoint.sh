#!/bin/sh
# EXYU RADIO – pokretanje kontejnera (Railway / Docker).
# 1. priprema trajni volumen (/data): .env, storage, uploads, teme
# 2. posle instalacije: migracije, teme, keš
# 3. raspoređivač (cron) u pozadini, zatim Apache
set -e

APP=/var/www/html
DATA=/data
export PORT="${PORT:-8080}"

if [ -n "$RAILWAY_VOLUME_MOUNT_PATH" ] && [ "$RAILWAY_VOLUME_MOUNT_PATH" != "$DATA" ]; then
  echo "! Volumen je montiran na $RAILWAY_VOLUME_MOUNT_PATH – mora biti /data (Settings → Volumes)." >&2
fi
if ! mountpoint -q "$DATA" 2>/dev/null; then
  echo "! /data nije trajni volumen: podešavanja, mediji i backup biće izgubljeni pri sledećem postavljanju. Dodajte volumen sa putanjom /data." >&2
fi

mkdir -p "$DATA"
# Volumen je pun (ENOSPC) => HTTP 500. Obriši sve što se samo ponovo generiše (keš, kompajlirani prikazi, stari logovi)
# i ispiši zauzeće, da se vidi šta troši prostor.
# Keš i kompajlirani prikazi se brišu samo kada je volumen skoro pun (>= 85 %); inače ostaju, pa prvi zahtev posle restarta nije spor.
if [ -d "$DATA/storage" ]; then
  USED=$(df "$DATA" | awk 'NR==2{gsub("%","",$5); print $5}')
  if [ "${USED:-0}" -ge 85 ]; then
    echo "› Volumen je ${USED}% pun – brišem keš i prikaze"
    rm -rf "$DATA/storage/framework/cache/data" "$DATA/storage/framework/views" 2>/dev/null || true
  fi
  find "$DATA/storage/logs" -type f -name '*.log' -mtime +3 -delete 2>/dev/null || true
  find "$DATA/storage/framework/sessions" -type f -mtime +2 -delete 2>/dev/null || true
fi
echo "› Volumen /data: $(df -h "$DATA" | awk 'NR==2{print $3" od "$2" ("$5")"}')"
du -sh "$DATA"/* "$DATA"/storage/* "$DATA"/storage/app/* 2>/dev/null | sort -rh | head -12 | sed 's/^/› du: /'
[ -d "$DATA/storage" ] || cp -a /opt/exyu-storage.dist "$DATA/storage"
mkdir -p "$DATA/storage/app/public" "$DATA/storage/app/private" "$DATA/storage/framework/cache/data" \
         "$DATA/storage/framework/sessions" "$DATA/storage/framework/views" "$DATA/storage/logs" \
         "$DATA/uploads" "$DATA/themes"
cp -an /opt/exyu-uploads.dist/. "$DATA/uploads/" 2>/dev/null || true
# Teme koje dolaze sa verzijom se osvežavaju pri svakom postavljanju; teme koje je vlasnik instalirao ostaju.
cp -a /opt/exyu-themes.dist/. "$DATA/themes/"

# Prvo pokretanje: .env sa novim APP_KEY, adresom sajta i poverenjem u Railway proxy (HTTPS).
if [ ! -f "$DATA/.env" ]; then
  KEY="base64:$(head -c 32 /dev/urandom | base64)"
  URL="https://${RAILWAY_PUBLIC_DOMAIN:-localhost}"
  sed -e "s#^APP_KEY=.*#APP_KEY=${KEY}#" \
      -e "s#^APP_URL=.*#APP_URL=${URL}#" \
      -e "s#^TRUSTED_PROXIES=.*#TRUSTED_PROXIES=*#" \
      "$APP/.env.example" > "$DATA/.env"
  grep -q '^TRUSTED_PROXIES=' "$DATA/.env" || echo 'TRUSTED_PROXIES=*' >> "$DATA/.env"
  chmod 640 "$DATA/.env"
  echo "› Napravljen /data/.env (APP_URL=${URL}). Otvorite ${URL}/install."
fi

find "$DATA" \! -user www-data -exec chown -h www-data:www-data {} +

artisan() { su -s /bin/sh www-data -c "cd $APP && php artisan $*"; }

artisan optimize:clear >/dev/null 2>&1 || true
if [ -f "$DATA/storage/app/installed.json" ]; then
  echo "› Migracije baze"
  artisan migrate --force --no-interaction || echo "! Migracije nisu uspele – proverite vezu sa bazom (Admin → Sistem)." >&2
  artisan exyu:themes-publish >/dev/null 2>&1 || true
  artisan optimize >/dev/null 2>&1 || true
fi

# Raspoređivač: svakog minuta, tek kada je instalacija završena.
(
  while true; do
    if [ -f "$DATA/storage/app/installed.json" ]; then
      su -s /bin/sh www-data -c "cd $APP && php artisan schedule:run --no-interaction" >/dev/null 2>&1 || true
    fi
    sleep 60
  done
) &

# Apache dozvoljava samo jedan MPM modul: ostavi isključivo prefork (mod_php) i ispiši stanje radi dijagnostike.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod -q mpm_prefork >/dev/null 2>&1 || true
echo "› Apache MPM moduli: $(ls /etc/apache2/mods-enabled | grep -i mpm | tr '\n' ' ')"
apache2ctl configtest 2>&1 | sed 's/^/› apache: /' >&2 || true

# Zagrevanje: posle starta Apache-a pozovi glavne stranice, da prvi posetilac ne čeka hladan keš.
(
  if [ -f "$DATA/storage/app/installed.json" ]; then
    for i in 1 2 3 4 5 6 7 8 9 10; do
      curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/up" 2>/dev/null && break
      sleep 2
    done
    # Zahtevi moraju nositi pravi domen i HTTPS: sitemap i drugi keširani odgovori pamte adrese iz zahteva
    # (bez toga je sitemap sat vremena sadržao https://127.0.0.1:8080/...).
    SITE_URL="${APP_URL:-$(grep -m1 '^APP_URL=' "$DATA/.env" 2>/dev/null | cut -d= -f2- | tr -d '"')}"
    SITE_HOST="${SITE_URL#*://}"; SITE_HOST="${SITE_HOST%%/*}"
    if [ -n "$SITE_HOST" ] && [ "$SITE_HOST" != "localhost" ]; then
      for path in /sr /en /sitemap.xml /manifest.webmanifest; do
        curl -fsS -o /dev/null -m 60 -H "Host: ${SITE_HOST}" -H "X-Forwarded-Proto: https" -H "X-Forwarded-Host: ${SITE_HOST}" -H "X-Forwarded-Port: 443" \
          "http://127.0.0.1:${PORT}${path}" 2>/dev/null || true
      done
    fi
    echo "› Zagrevanje završeno"
  fi
) &

exec docker-php-entrypoint "$@"

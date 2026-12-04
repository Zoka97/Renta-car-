# EXYU RADIO – Docker slika (Railway ili bilo koji Docker hosting).
# Kontekst izgradnje je KOREN repozitorijuma (vidi /railway.json i /.dockerignore):
#   docker build -f exyu-radio/Dockerfile .
# Trajni podaci (.env, storage, uploads, instalirane teme) žive na volumenu montiranom na /data.

FROM composer:2 AS vendor
WORKDIR /app
COPY exyu-radio/composer.json exyu-radio/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress --ignore-platform-reqs
COPY exyu-radio/ ./
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libicu-dev unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd intl bcmath exif opcache \
 && rm -rf /var/lib/apt/lists/*

COPY exyu-radio/deploy/railway/php.ini /usr/local/etc/php/conf.d/exyu.ini
COPY exyu-radio/deploy/railway/apache-exyu.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers expires deflate \
 && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf \
 && sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html

# Folderi koji moraju da prežive novo postavljanje premeštaju se na volumen (/data) preko simboličkih linkova.
RUN mv storage /opt/exyu-storage.dist \
 && mkdir -p /opt/exyu-uploads.dist && cp -a public/uploads/. /opt/exyu-uploads.dist/ 2>/dev/null || true
RUN rm -rf public/uploads && mv themes /opt/exyu-themes.dist \
 && ln -s /data/storage storage \
 && ln -s /data/uploads public/uploads \
 && ln -s /data/themes themes \
 && ln -s /data/.env .env \
 && rm -f bootstrap/cache/*.php \
 && chown -R www-data:www-data bootstrap/cache public \
 && chown -h www-data:www-data storage themes .env \
 && install -m 0755 deploy/railway/entrypoint.sh /usr/local/bin/exyu-entrypoint

ENV PORT=8080 \
    EXYU_MANAGED_DEPLOY=1
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s CMD curl -fsS "http://127.0.0.1:${PORT}/up" >/dev/null || exit 1
ENTRYPOINT ["exyu-entrypoint"]
CMD ["apache2-foreground"]

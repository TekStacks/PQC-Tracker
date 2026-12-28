# syntax=docker/dockerfile:1
# The production images. The app target runs php-fpm, the queue and the scheduler; the web target is Caddy with the
# public files. The images hold code only: the database, uploads, logs and keys live on volumes.

# PHP with the extensions the app needs beyond the image's own: intl for Filament, zip for spreadsheets, gd for redrawing
# uploaded logos.
FROM php:8.5-fpm-trixie AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl zip gd \
    && apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends libfcgi-bin tzdata \
    && rm -rf /var/lib/apt/lists/* /usr/local/bin/install-php-extensions
WORKDIR /var/www/html

# A known advisory in a shipped package fails the build. This stage reads only composer.json and composer.lock from the
# context.
FROM base AS audit
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer audit --locked --no-dev --abandoned=report --no-interaction

# The packages, without the dev ones, the optimized autoloader, and the package and service manifests, written now so
# nothing writes to bootstrap/cache at run time.
FROM audit AS vendor
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan list >/dev/null \
    && rm -rf deploy /root/.composer /root/.cache

# The assets, built in Node, which stays in this stage.
FROM node:24-trixie-slim AS assets
WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /var/www/html ./
RUN npm run build

FROM base AS app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY deploy/php.ini $PHP_INI_DIR/conf.d/zz-tracker.ini
COPY deploy/php-fpm.conf /usr/local/etc/php-fpm.d/zz-tracker.conf
COPY deploy/tracker /usr/local/bin/tracker
COPY --from=vendor /var/www/html ./
COPY --from=assets /var/www/html/public/build ./public/build
# Storage and the database folder are the only places PHP keeps data; a new volume starts as a copy of them.
RUN rm -rf storage \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs /data \
    && chown -R www-data:www-data storage /data
USER www-data
EXPOSE 9000
ENTRYPOINT ["tracker"]
CMD ["app"]

# Caddy, pinned: 2.10 offers the hybrid X25519MLKEM768 key exchange. It serves the public files itself and passes
# PHP to the app over FastCGI, so it carries the same public folder at the same path.
FROM caddy:2.10.2-alpine AS web
COPY deploy/Caddyfile deploy/Caddyfile.proxy /etc/caddy/
COPY --from=app /var/www/html/public /var/www/html/public

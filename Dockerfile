# =========================================================
# LHQC - Docker image
#   target "app" : PHP-FPM (Laravel)
#   target "web" : Nginx + asset hasil build Vite
# =========================================================

# ---------- PHP base ----------
FROM php:8.4-fpm-bookworm AS php-base
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        default-mysql-client libicu-dev libzip-dev libonig-dev unzip \
    && docker-php-ext-install -j4 pdo_mysql intl zip bcmath mbstring opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini
WORKDIR /var/www/html

# ---------- Composer dependencies (tanpa dev) ----------
FROM php-base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

# ---------- Build frontend (butuh PHP untuk Wayfinder) ----------
FROM vendor AS assets
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && php artisan package:discover \
    && npm run build

# ---------- App (PHP-FPM) ----------
FROM php-base AS app
COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .
COPY --from=assets /var/www/html/public/build ./public/build
RUN rm -f public/hot \
    && mkdir -p storage/framework/sessions storage/framework/views \
        storage/framework/cache/data storage/app/private storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize \
    && php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm"]

# ---------- Web (Nginx) ----------
FROM nginx:1.28-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

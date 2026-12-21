# Image untuk deploy ke Vercel (dirujuk oleh vercel.json).

# 1. Build tampilan (CSS & JavaScript)
FROM node:24-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# 2. PHP + web server, dengan ekstensi PostgreSQL
FROM dunglas/frankenphp:1-php8.5-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql zip
WORKDIR /app

# 3. Kode aplikasi dan package Composer (tanpa package untuk development)
FROM base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize \
    && php artisan view:cache

# 4. Image akhir
FROM base AS runtime
COPY --from=dependencies --chown=www-data:www-data /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

# Pengaturan yang tidak rahasia. APP_KEY diisi di Vercel, DATABASE_URL_UNPOOLED diisi otomatis oleh Neon.
ENV PORT=80 \
    APP_NAME=TokoFlow \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=id \
    DB_CONNECTION=pgsql \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync

USER www-data
# Buat/perbarui tabel dan akun demo dulu, lalu jalankan web server
CMD ["sh", "-c", "php artisan migrate --force; php artisan db:seed --class=DemoSeeder --force; exec frankenphp run --config /etc/frankenphp/Caddyfile"]

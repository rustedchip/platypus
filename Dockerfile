# syntax=docker/dockerfile:1

# ---------- PHP dependencies ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction \
 && php artisan package:discover --ansi

# ---------- Frontend assets ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---------- Runtime base (FrankenPHP serves Laravel on $PORT) ----------
FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions pdo_sqlite pdo_mysql opcache pcntl bcmath intl zip \
 && mkdir -p /app
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
WORKDIR /app
ENV PORT=8080 \
    PHP_INI_SCAN_DIR=":$PHP_INI_DIR/conf.d" \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/database.sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    XDG_CONFIG_HOME=/tmp/config \
    XDG_DATA_HOME=/tmp/data
EXPOSE 8080
ENTRYPOINT ["entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# ---------- Development (used by docker-compose.yml, code is bind-mounted) ----------
FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV APP_ENV=local APP_DEBUG=true
COPY . /app
COPY --from=assets /app/public/build /app/public/build
RUN composer install --no-interaction --no-progress \
 && chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/database

# ---------- Production image ----------
FROM base AS production
ENV APP_ENV=production APP_DEBUG=false
COPY --chown=www-data:www-data . /app
COPY --from=vendor --chown=www-data:www-data /app/vendor /app/vendor
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
RUN rm -f /app/.env \
 && mkdir -p /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views /app/storage/logs /app/database \
 && chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/database
USER www-data

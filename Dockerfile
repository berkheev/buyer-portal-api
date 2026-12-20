# syntax=docker/dockerfile:1

# --- Зависимости PHP без dev-пакетов ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Расширения проверяются в рабочем образе, а не в сборочном
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# --- Рабочий образ ---
FROM php:8.3-cli-alpine

# pdo_sqlite уже есть в базовом образе; pdo_pgsql — для PostgreSQL в compose.yaml
RUN apk add --no-cache postgresql-libs \
    && apk add --no-cache --virtual .build-deps postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app
COPY --from=vendor /app /app
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

RUN chmod +x /usr/local/bin/entrypoint \
    && rm -f .env \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache database

USER www-data

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    CACHE_STORE=file \
    PORT=8080 \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=3s --start-period=20s \
    CMD wget -qO- "http://127.0.0.1:${PORT}/up" > /dev/null || exit 1

ENTRYPOINT ["entrypoint"]

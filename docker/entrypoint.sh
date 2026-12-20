#!/bin/sh
# Запуск API в контейнере: ключ, база, демо-данные, сервер.
set -e

cd /app

if [ -z "$APP_KEY" ]; then
    # Для демо допустимо, но ключ меняется при каждом перезапуске
    # и ссылки на счета, выданные до перезапуска, перестают работать.
    echo "APP_KEY не задан — генерирую временный. Для постоянной работы задайте APP_KEY." >&2
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_DATABASE="${DB_DATABASE:-/app/database/database.sqlite}"
    export DB_DATABASE
    touch "$DB_DATABASE"
fi

php artisan config:cache --no-ansi
php artisan migrate --force --no-ansi
# Сидер идемпотентный: если демо-заявка уже есть, ничего не делает.
php artisan db:seed --force --no-ansi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload

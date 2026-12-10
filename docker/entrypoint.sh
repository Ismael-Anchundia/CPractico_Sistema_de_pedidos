#!/bin/sh
set -eu

cd /var/www/html
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ -z "${APP_KEY:-}" ]; then
    key_file=storage/app/docker-app-key

    if [ -s "$key_file" ]; then
        APP_KEY="$(cat "$key_file")"
    else
        APP_KEY="$(php artisan key:generate --show)"
        printf '%s' "$APP_KEY" > "$key_file"
    fi

    export APP_KEY
fi

php artisan migrate --force

if [ "${RUN_SEED:-true}" = "true" ] && [ ! -f storage/app/.demo-seeded ]; then
    php artisan db:seed --force
    touch storage/app/.demo-seeded
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"

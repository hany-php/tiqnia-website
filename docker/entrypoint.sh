#!/usr/bin/env bash
set -euo pipefail

mkdir -p /data/database /data/storage/app/public /data/logs

DB_PATH="${DB_DATABASE:-/data/database/database.sqlite}"
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ "$DB_PATH" != ":memory:" ]; then
    mkdir -p "$(dirname "$DB_PATH")"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
fi

if [ -d /app ]; then
    mkdir -p \
        /app/storage/app/public \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/testing \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache
    chmod -R ug+rwX /app/storage /app/bootstrap/cache /data 2>/dev/null || true
    [ -L /app/public/storage ] || php artisan storage:link --no-interaction >/dev/null 2>&1 || true
    if [ "${APP_ENV:-local}" = "production" ] && [ ! -f /app/bootstrap/cache/config.php ]; then
        php artisan optimize --no-interaction >/dev/null 2>&1 || true
    fi
fi

exec frankenphp run --config /etc/caddy/Caddyfile

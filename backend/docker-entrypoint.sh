#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

LISTEN_PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/*.conf

# Production container defaults so minimal env vars are needed on Vercel.
export APP_ENV="${APP_ENV:-production}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export SESSION_DRIVER="${SESSION_DRIVER:-cookie}"
export CACHE_STORE="${CACHE_STORE:-array}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export DB_QUEUE_TABLE="${DB_QUEUE_TABLE:-queue_jobs}"
mkdir -p /tmp/laravel/views
chmod -R 777 /tmp/laravel
export VIEW_COMPILED_PATH="${VIEW_COMPILED_PATH:-/tmp/laravel/views}"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction || true
    php artisan db:seed --class=CategorySeeder --force --no-interaction || true
    php artisan db:seed --class=JobSourceSeeder --force --no-interaction || true
    chown -R www-data:www-data storage bootstrap/cache || true
fi

exec apache2-foreground

#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

LISTEN_PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/*.conf

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction || true
    php artisan db:seed --class=CategorySeeder --force --no-interaction || true
    php artisan db:seed --class=JobSourceSeeder --force --no-interaction || true
fi

exec apache2-foreground

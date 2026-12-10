#!/bin/sh
set -eu

port="${PORT:-10000}"
sed -i "s/10000/${port}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

export APP_KEY="base64:${APP_KEY_BASE64:?Render must generate APP_KEY_BASE64}"

php artisan config:cache
php artisan migrate --force

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec apache2-foreground

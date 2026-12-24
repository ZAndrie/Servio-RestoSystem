#!/bin/sh
set -eu

cd /var/www/html

# Support Azure App Service (WEBSITES_PORT / PORT) or default port 80
LISTEN_PORT="${PORT:-${WEBSITES_PORT:-80}}"
case "${LISTEN_PORT}" in
    ''|*[!0-9]*)
        echo "Warning: invalid port '${LISTEN_PORT}', falling back to 80." >&2
        LISTEN_PORT="80"
        ;;
esac

if [ "${LISTEN_PORT}" != "80" ]; then
    sed -ri "s/^Listen [0-9]+/Listen ${LISTEN_PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

PUBLIC_STORAGE_DIR="${PUBLIC_STORAGE_PATH:-/var/www/html/storage/app/public}"

# Ensure writable runtime directories exist (including Azure Storage /home or SMB mounts)
mkdir -p \
    storage/app/private \
    "${PUBLIC_STORAGE_DIR}" \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Link /var/www/html/public/storage to PUBLIC_STORAGE_DIR
rm -rf /var/www/html/public/storage
ln -sfn "${PUBLIC_STORAGE_DIR}" /var/www/html/public/storage

# Clear only compiled bootstrap/view PHP files (never query the DB cache table before migrations)
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php
rm -f storage/framework/views/*.php 2>/dev/null || true

if [ -z "${APP_KEY:-}" ]; then
    echo "Warning: APP_KEY is empty. Set APP_KEY in container environment variables before serving production traffic." >&2
else
    php artisan config:cache || rm -f bootstrap/cache/config.php

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        if ! php artisan migrate --force; then
            echo "Initial migrate attempt failed (database may be waking from idle); retrying in 3s..." >&2
            sleep 3
            php artisan migrate --force || echo "Warning: migrations failed during boot; starting Apache anyway." >&2
        fi
    fi

    if [ "${RUN_SEEDERS:-false}" = "true" ]; then
        php artisan db:seed --force || echo "Warning: db:seed failed during boot." >&2
    elif [ "${RUN_SEEDERS:-false}" = "if_empty" ]; then
        php artisan servio:seed-if-empty || echo "Warning: servio:seed-if-empty failed during boot." >&2
    fi

    php artisan route:cache || rm -f bootstrap/cache/routes-*.php
    php artisan view:cache || true
fi

# Ensure Apache worker user (www-data) owns all writable directories and boot-generated files
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chown -R www-data:www-data "${PUBLIC_STORAGE_DIR}" 2>/dev/null || true

exec apache2-foreground

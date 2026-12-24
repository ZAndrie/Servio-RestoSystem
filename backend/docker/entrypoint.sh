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

# External SMB/Azure Files mounts may reject chown; ignore non-fatal chown errors there
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chown -R www-data:www-data "${PUBLIC_STORAGE_DIR}" 2>/dev/null || true

# Link /var/www/html/public/storage to PUBLIC_STORAGE_DIR (public/ is root-owned in the image)
rm -rf /var/www/html/public/storage
ln -sfn "${PUBLIC_STORAGE_DIR}" /var/www/html/public/storage

if [ -z "${APP_KEY:-}" ]; then
    echo "Warning: APP_KEY is empty. Set APP_KEY in container environment variables before serving production traffic." >&2
else
    runuser -u www-data -- php artisan optimize:clear >/dev/null
    runuser -u www-data -- php artisan config:cache
    runuser -u www-data -- php artisan route:cache
    runuser -u www-data -- php artisan view:cache

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        runuser -u www-data -- php artisan migrate --force
    fi

    if [ "${RUN_SEEDERS:-false}" = "true" ]; then
        runuser -u www-data -- php artisan db:seed --force
    elif [ "${RUN_SEEDERS:-false}" = "if_empty" ]; then
        runuser -u www-data -- php artisan servio:seed-if-empty
    fi
fi

exec apache2-foreground

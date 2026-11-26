#!/usr/bin/env bash
set -euo pipefail

# Sesuaikan port Apache apabila platform menyediakan $PORT selain 80
PORT_NUM="${PORT:-80}"
if [ "$PORT_NUM" != "80" ]; then
    sed -ri "s/Listen 80/Listen ${PORT_NUM}/g" /etc/apache2/ports.conf
    sed -ri "s/:80>/:${PORT_NUM}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Pastikan direktori storage dapat ditulis
mkdir -p /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Jika memakai SQLite (mis. /tmp/database.sqlite), pastikan file ada
if [ "${DB_CONNECTION:-}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
    chown www-data:www-data "${DB_DATABASE}"
fi

php artisan storage:link 2>/dev/null || true

if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction || true

    if [ "${AUTO_SEED:-false}" = "true" ]; then
        USER_COUNT="$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -dc '0-9' || echo '1')"
        if [ "${USER_COUNT}" = "0" ]; then
            php artisan db:seed --force --no-interaction || true
        fi
    fi
fi

exec "$@"

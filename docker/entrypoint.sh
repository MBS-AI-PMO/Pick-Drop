#!/bin/sh
set -e

cd /var/www/html

# Writable folders (the storage volume starts out as whatever the image had).
if [ "$(id -u)" = "0" ]; then
    mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
    chown -R www-data:www-data storage bootstrap/cache
fi

# Only the main app container runs migrations (RUN_MIGRATIONS=true in docker-compose.yml).
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "Waiting for database ${DB_HOST}:${DB_PORT:-3306} ..."
    i=0
    until php -r '
        try {
            new PDO("mysql:host=" . getenv("DB_HOST") . ";port=" . (getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
        } catch (Throwable $e) { exit(1); }
    '; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then
            echo "Database is not reachable, giving up." >&2
            exit 1
        fi
        sleep 2
    done

    php artisan migrate --force
fi

php artisan config:cache
php artisan view:cache

exec "$@"

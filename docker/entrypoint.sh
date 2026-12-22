#!/bin/sh
set -e
cd /app

case "$1" in
    web)
        php artisan migrate --force
        php artisan app:seed-if-empty
        php artisan optimize
        exec frankenphp run --config /etc/frankenphp/Caddyfile
        ;;
    scheduler)
        # Cut-off at 10:00 pm and settlement at 2:00 pm depend on this container.
        php artisan config:cache
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac

#!/bin/sh
# Uma imagem, vários papéis: web, worker, scheduler ou tudo junto (plano gratuito).
set -e
php artisan config:cache
php artisan route:cache
php artisan view:cache

web() { exec frankenphp php-server --root public --listen ":${PORT:-8080}"; }

case "$1" in
    web) php artisan migrate --force; web ;;
    worker) exec php artisan queue:work --tries=3 --max-time=3600 ;;
    scheduler) exec php artisan schedule:work ;;
    all)
        php artisan migrate --force
        (while true; do php artisan queue:work --tries=3 --max-time=3600; sleep 1; done) &
        php artisan schedule:work &
        web ;;
    *) exec "$@" ;;
esac

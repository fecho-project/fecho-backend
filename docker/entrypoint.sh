#!/bin/sh
set -e

cd /var/www/html

mkdir -p storage/app/private/audio storage/app/private/images \
         storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

as_www() {
    exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
}

php artisan config:cache
php artisan route:cache
chown -R www-data:www-data bootstrap/cache

case "${CONTAINER_ROLE:-app}" in
    app)
        if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
            php artisan migrate --force
        fi
        exec supervisord -c /etc/supervisor/conf.d/fecho.conf
        ;;
    queue)
        as_www php artisan queue:work --queue=default,imports --sleep=1
        ;;
    reverb)
        as_www php artisan reverb:start --host=0.0.0.0 --port=8080
        ;;
    scheduler)
        as_www php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac

#!/bin/sh
set -eu

mkdir -p var/cache var/log
if [ -z "${APP_SECRET:-}" ]; then
    if [ ! -s var/.app-secret ]; then
        (umask 077; php -r 'echo bin2hex(random_bytes(32));' > var/.app-secret)
    fi
    APP_SECRET=$(cat var/.app-secret)
    export APP_SECRET
fi

php bin/console cache:clear --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:demo:charger --no-interaction
php bin/console assets:install public --no-interaction
chown -R www-data:www-data var/cache var/log

exec "$@"
